<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Throwable;

class LabController extends Controller
{
    private function filters(Request $request): array
    {
        return $request->validate(['jour' => 'nullable|date_format:Y-m-d', 'client' => 'nullable|integer|min:1', 'produit' => 'nullable|integer|min:1', 'statut' => 'nullable|string|max:40', 'page' => 'nullable|integer|min:1']);
    }

    private function sql(array $f, bool $fast): array
    {
        $parts = []; $bindings = [];
        if (!empty($f['jour'])) {
            if ($fast) {
                $parts[] = "date_commande >= TO_DATE(:debut, 'YYYY-MM-DD') AND date_commande < TO_DATE(:fin, 'YYYY-MM-DD')";
                $bindings['debut'] = $f['jour'];
                $bindings['fin'] = date('Y-m-d', strtotime($f['jour'].' +1 day'));
            } else {
                $parts[] = "TO_CHAR(date_commande, 'YYYY-MM-DD') = :jour";
                $bindings['jour'] = $f['jour'];
            }
        }
        foreach (['client' => 'client_id', 'produit' => 'produit_id', 'statut' => 'statut'] as $key => $column) {
            if (isset($f[$key]) && $f[$key] !== '') { $parts[] = "$column = :$key"; $bindings[$key] = $f[$key]; }
        }
        return ['SELECT id, client_id, produit_id, date_commande, statut, montant_total FROM commandes'.($parts ? ' WHERE '.implode(' AND ', $parts) : ''), $bindings];
    }

    private function timed(string $sql, array $bindings): array
    {
        $start = hrtime(true);
        $rows = DB::connection('oracle')->select($sql, $bindings);
        return [$rows, round((hrtime(true) - $start) / 1e6, 3)];
    }

    private function orders(Request $request, bool $fast)
    {
        $filters = $this->filters($request);
        [$sql, $bindings] = $this->sql($filters, $fast);
        $page = min(100000, (int) ($filters['page'] ?? 1));
        $orders = new LengthAwarePaginator([], 0, 15, $page, ['path' => $request->url(), 'query' => $request->query()]);
        $error = null; $elapsed = null;
        try {
            $db = DB::connection('oracle');
            $count = (int) $db->selectOne('SELECT COUNT(*) n FROM ('.$sql.')', $bindings)->n;
            [$rows, $elapsed] = $this->timed('SELECT * FROM (SELECT q.*, ROW_NUMBER() OVER (ORDER BY date_commande DESC, id DESC) rn FROM ('.$sql.') q) WHERE rn BETWEEN :first_row AND :last_row ORDER BY rn', $bindings + ['first_row' => ($page - 1) * 15 + 1, 'last_row' => $page * 15]);
            $orders = new LengthAwarePaginator($rows, $count, 15, $page, ['path' => $request->url(), 'query' => $request->query()]);
        } catch (Throwable $e) { report($e); $error = 'Connexion Oracle indisponible ou schéma métier incompatible.'; }
        return view('orders', compact('orders', 'filters', 'fast', 'elapsed', 'error', 'sql', 'bindings'));
    }

    public function standard(Request $request) { return $this->orders($request, false); }
    public function optimise(Request $request) { return $this->orders($request, true); }

    public function dashboard(Request $request)
    {
        $data = ['clients' => 0, 'produits' => 0, 'commandes' => 0, 'montant' => 0, 'statuts' => [], 'mois' => []];
        $recent = new LengthAwarePaginator([], 0, 10);
        $error = null;
        try {
            $data = Cache::remember('lab.dashboard', 60, function () {
                $db = DB::connection('oracle');
                return ['clients' => (int) $db->selectOne('SELECT COUNT(*) n FROM clients')->n,
                    'produits' => (int) $db->selectOne('SELECT COUNT(*) n FROM produits')->n,
                    'commandes' => (int) $db->selectOne('SELECT COUNT(*) n FROM commandes')->n,
                    'montant' => (float) $db->selectOne('SELECT NVL(SUM(montant_total),0) n FROM commandes')->n,
                    'statuts' => $db->select('SELECT statut, COUNT(*) n FROM commandes GROUP BY statut ORDER BY n DESC'),
                    'mois' => $db->select("SELECT TO_CHAR(date_commande,'YYYY-MM') mois, COUNT(*) n FROM commandes GROUP BY TO_CHAR(date_commande,'YYYY-MM') ORDER BY mois DESC FETCH FIRST 12 ROWS ONLY")];
            });
            $page = max(1, (int) $request->query('page', 1));
            $rows = DB::connection('oracle')->select('SELECT * FROM (SELECT id, client_id, produit_id, date_commande, statut, montant_total, ROW_NUMBER() OVER (ORDER BY date_commande DESC, id DESC) rn FROM commandes) WHERE rn BETWEEN :first_row AND :last_row ORDER BY rn', ['first_row' => ($page - 1) * 10 + 1, 'last_row' => $page * 10]);
            $recent = new LengthAwarePaginator($rows, $data['commandes'], 10, $page, ['path' => $request->url()]);
        } catch (Throwable $e) { report($e); $error = 'Connexion Oracle indisponible ou schéma métier incompatible.'; }
        return view('dashboard', compact('data', 'recent', 'error'));
    }

    public function diagnostic(Request $request)
    {
        $filters = $this->filters($request);
        $fast = $request->query('variante') === 'optimise';
        [$sql, $bindings] = $this->sql($filters, $fast);
        $plan = []; $error = null;
        if (!empty($filters['jour'])) {
            try {
                DB::connection('oracle')->select('EXPLAIN PLAN FOR '.$sql, $bindings);
                $plan = DB::connection('oracle')->select("SELECT plan_table_output line FROM TABLE(DBMS_XPLAN.DISPLAY(NULL,NULL,'BASIC +PREDICATE'))");
            } catch (Throwable $e) { report($e); $error = 'Plan estimé indisponible : vérifier les droits EXPLAIN PLAN et DBMS_XPLAN.'; }
        }
        return view('diagnostic', compact('filters', 'fast', 'sql', 'bindings', 'plan', 'error'));
    }

    public function benchmark(Request $request)
    {
        $filters = $this->filters($request); $result = null; $error = null;
        if (!empty($filters['jour'])) {
            try {
                $runs = [0 => [], 1 => []]; $signatures = [];
                for ($i = 0; $i < 6; $i++) {
                    $fast = $i % 2 === 1;
                    [$sql, $bindings] = $this->sql($filters, $fast);
                    [$rows, $ms] = $this->timed('SELECT COUNT(*) n, NVL(SUM(id),0) checksum FROM ('.$sql.')', $bindings);
                    $runs[(int) $fast][] = $ms;
                    $signatures[] = [(int) $rows[0]->n, (string) $rows[0]->checksum];
                }
                $median = function ($values) { sort($values); return $values[1]; };
                $a = $median($runs[0]); $b = $median($runs[1]);
                [$standardSql, $standardBindings] = $this->sql($filters, false);
                [$optimizedSql, $optimizedBindings] = $this->sql($filters, true);
                $differenceBindings = $standardBindings + $optimizedBindings;
                $db = DB::connection('oracle');
                $differences = (int) $db->selectOne('SELECT COUNT(*) n FROM ('.$standardSql.' MINUS '.$optimizedSql.')', $differenceBindings)->n
                    + (int) $db->selectOne('SELECT COUNT(*) n FROM ('.$optimizedSql.' MINUS '.$standardSql.')', $differenceBindings)->n;
                $result = ['equal' => $differences === 0 && count(array_unique(array_map('json_encode', $signatures))) === 1, 'standard' => $a, 'optimise' => $b, 'gain' => $a > 0 ? round((1 - $b / $a) * 100, 1) : null, 'runs' => $runs, 'count' => $signatures[0][0]];
            } catch (Throwable $e) { report($e); $error = 'Benchmark indisponible : vérifier Oracle et le schéma des commandes.'; }
        }
        return view('benchmark', compact('filters', 'result', 'error'));
    }
}
