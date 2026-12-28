<?php

namespace App\Http\Controllers;

use App\Services\OracleMetrics;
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
        foreach (['client' => 'id_client', 'produit' => 'id_produit', 'statut' => 'statut'] as $key => $column) {
            if (isset($f[$key]) && $f[$key] !== '') { $parts[] = "$column = :$key"; $bindings[$key] = $f[$key]; }
        }
        return ['SELECT id_commande, id_client, id_produit, date_commande, statut, montant_total FROM commandes'.($parts ? ' WHERE '.implode(' AND ', $parts) : ''), $bindings];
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
            [$rows, $elapsed] = $this->timed('SELECT * FROM (SELECT q.*, ROW_NUMBER() OVER (ORDER BY date_commande DESC, id_commande DESC) rn FROM ('.$sql.') q) WHERE rn BETWEEN :first_row AND :last_row ORDER BY rn', $bindings + ['first_row' => ($page - 1) * 15 + 1, 'last_row' => $page * 15]);
            $orders = new LengthAwarePaginator($rows, $count, 15, $page, ['path' => $request->url(), 'query' => $request->query()]);
        } catch (Throwable $e) { report($e); $error = 'Connexion Oracle indisponible ou schéma métier incompatible.'; }
        return view('orders', compact('orders', 'filters', 'fast', 'elapsed', 'error', 'sql', 'bindings'));
    }

    public function standard(Request $request) { return $this->orders($request, false); }
    public function optimise(Request $request) { return $this->orders($request, true); }

    public function dashboard(Request $request, OracleMetrics $metrics)
    {
        $database = $metrics->database();
        $sqlMetrics = $database['connected'] ? $metrics->sqlSummary() : null;
        $topSql = $database['connected'] ? $metrics->topSql() : null;
        $metricErrors = $metrics->unavailable();
        $history = $request->session()->get('dba.comparison_history', []);
        $data = ['clients' => 0, 'produits' => 0, 'commandes' => 0, 'montant' => 0, 'statuts' => [], 'mois' => []];
        $recent = new LengthAwarePaginator([], 0, 10);
        $error = null;
        try {
            $data = Cache::remember('lab.dashboard.v2', 60, function () {
                $db = DB::connection('oracle');
                return ['clients' => (int) $db->selectOne('SELECT COUNT(*) n FROM clients')->n,
                    'produits' => (int) $db->selectOne('SELECT COUNT(*) n FROM produits')->n,
                    'commandes' => (int) $db->selectOne('SELECT COUNT(*) n FROM commandes')->n,
                    'montant' => (float) $db->selectOne('SELECT NVL(SUM(montant_total),0) n FROM commandes')->n,
                    'statuts' => array_map(fn ($row) => ['statut' => $row->statut, 'n' => (int) $row->n], $db->select('SELECT statut, COUNT(*) n FROM commandes GROUP BY statut ORDER BY n DESC')),
                    'mois' => array_map(fn ($row) => ['mois' => $row->mois, 'n' => (int) $row->n], $db->select("SELECT TO_CHAR(date_commande,'YYYY-MM') mois, COUNT(*) n FROM commandes GROUP BY TO_CHAR(date_commande,'YYYY-MM') ORDER BY mois DESC FETCH FIRST 12 ROWS ONLY"))];
            });
            $page = max(1, (int) $request->query('page', 1));
            $rows = DB::connection('oracle')->select('SELECT * FROM (SELECT id_commande, id_client, id_produit, date_commande, statut, montant_total, ROW_NUMBER() OVER (ORDER BY date_commande DESC, id_commande DESC) rn FROM commandes) WHERE rn BETWEEN :first_row AND :last_row ORDER BY rn', ['first_row' => ($page - 1) * 10 + 1, 'last_row' => $page * 10]);
            $recent = new LengthAwarePaginator($rows, $data['commandes'], 10, $page, ['path' => $request->url()]);
        } catch (Throwable $e) { report($e); $error = 'Connexion Oracle indisponible ou schéma métier incompatible.'; }
        return view('dashboard', compact('data', 'recent', 'error', 'database', 'sqlMetrics', 'topSql', 'metricErrors', 'history'));
    }

    public function diagnostic(Request $request)
    {
        $filters = $this->filters($request);
        $queryKey = 'orders';
        $fast = $request->query('variante') === 'optimise';
        [$baseSql, $bindings] = $this->sql($filters, $fast);
        $sql = 'SELECT * FROM (SELECT q.*, ROW_NUMBER() OVER (ORDER BY date_commande DESC, id_commande DESC) rn FROM ('.$baseSql.') q) WHERE rn BETWEEN :first_row AND :last_row ORDER BY rn';
        $bindings += ['first_row' => 1, 'last_row' => 15];
        $plan = []; $actualPlan = []; $error = null; $actualError = null;
        $executionStats = null; $analysis = null;
        if (array_intersect_key($filters, array_flip(['jour', 'client', 'produit', 'statut']))) {
            try {
                $db = DB::connection('oracle');
                $explainSql = $sql;
                foreach ($bindings as $name => $value) {
                    $explainSql = str_replace(':'.$name, $db->getPdo()->quote((string) $value), $explainSql);
                }
                $db->statement('EXPLAIN PLAN FOR '.$explainSql);
                $plan = $db->select("SELECT plan_table_output line FROM TABLE(DBMS_XPLAN.DISPLAY(NULL,NULL,'BASIC +PREDICATE'))");
            } catch (Throwable $e) { report($e); $error = 'Plan estimé indisponible : vérifier les droits EXPLAIN PLAN et DBMS_XPLAN.'; }
            try {
                $db = DB::connection('oracle');
                $tag = 'lab_diag_'.bin2hex(random_bytes(8));
                $executedSql = preg_replace('/^SELECT /i', 'SELECT /*+ GATHER_PLAN_STATISTICS */ /* '.$tag.' */ ', $sql, 1);
                $db->select($executedSql, $bindings);
                $cursor = $db->selectOne("SELECT sql_id, child_number, executions, elapsed_time, cpu_time, buffer_gets, disk_reads, rows_processed FROM v\$sql WHERE sql_text LIKE :tag ORDER BY last_active_time DESC FETCH FIRST 1 ROW ONLY", ['tag' => '%'.$tag.'%']);
                if (!$cursor) {
                    throw new \RuntimeException('Curseur SQL introuvable dans V$SQL.');
                }
                $actualPlan = $db->select("SELECT plan_table_output line FROM TABLE(DBMS_XPLAN.DISPLAY_CURSOR(:sql_id, :child_number, 'ALLSTATS LAST +PREDICATE'))", ['sql_id' => $cursor->sql_id, 'child_number' => $cursor->child_number]);
                $executionStats = ['sql_id' => $cursor->sql_id, 'executions' => (int)$cursor->executions, 'elapsed_ms' => round((float)$cursor->elapsed_time / 1000, 3), 'cpu_ms' => round((float)$cursor->cpu_time / 1000, 3), 'buffer_gets' => (int)$cursor->buffer_gets, 'disk_reads' => (int)$cursor->disk_reads, 'rows_processed' => (int)$cursor->rows_processed];
                $fullScan = collect($actualPlan)->contains(fn ($line) => str_contains($line->line, 'TABLE ACCESS FULL'));
                $analysis = $fullScan && (isset($filters['client']) || isset($filters['produit']))
                        ? 'A selective client/product lookup still scans COMMANDES. Compare the measured reads with a manually created, suitable index in a separate DBA phase.'
                        : ($fullScan ? 'Oracle chose a full table scan. For broad status values this can be appropriate; compare actual rows and buffers before adding an index.' : 'The executed plan uses a more selective access path. Confirm the measured rows and buffer gets before recommending changes.');
            } catch (Throwable $e) {
                report($e);
                $actualError = 'Runtime metrics unavailable. Required: SELECT on V_$SQL, V_$SQL_PLAN and V_$SQL_PLAN_STATISTICS_ALL; EXECUTE on DBMS_XPLAN.';
            }
        }
        return view('diagnostic', compact('filters', 'fast', 'sql', 'bindings', 'plan', 'actualPlan', 'error', 'actualError', 'queryKey', 'executionStats', 'analysis'));
    }

    public function benchmark(Request $request)
    {
        $filters = $this->filters($request);
        $scenarios = [
            'jour' => ['Date de commande', ['jour']],
            'client' => ['ID client', ['client']],
            'produit' => ['ID produit', ['produit']],
            'statut' => ['Statut', ['statut']],
            'client_jour' => ['Client + date', ['client', 'jour']],
            'produit_jour' => ['Produit + date', ['produit', 'jour']],
        ];
        $request->validate(['scenario' => 'nullable|in:'.implode(',', array_keys($scenarios)), 'phase' => 'nullable|in:avant,apres']);
        $scenario = $request->query('scenario', 'jour');
        $phase = $request->query('phase', 'avant');
        $required = $scenarios[$scenario][1];
        $activeFilters = array_intersect_key($filters, array_flip($required));
        $missing = array_filter($required, fn ($field) => !isset($activeFilters[$field]) || $activeFilters[$field] === '');
        $result = null;
        $error = null;

        if ($request->hasAny(['scenario', 'jour', 'client', 'produit', 'statut'])) {
            if ($missing) {
                $error = 'Renseignez les filtres requis pour ce scénario : '.implode(', ', $missing).'.';
            } else {
                try {
                    $db = DB::connection('oracle');
                    $runs = [0 => [], 1 => []];
                    $orderedIds = [];
                    $queries = [];
                    $tags = [];
                    foreach ([0, 1] as $variant) {
                        [$baseSql, $bindings] = $this->sql($activeFilters, (bool) $variant);
                        $tags[$variant] = 'lab_bench_'.bin2hex(random_bytes(8));
                        $taggedSql = preg_replace('/^SELECT /i', 'SELECT /*+ GATHER_PLAN_STATISTICS */ /* '.$tags[$variant].' */ ', $baseSql, 1);
                        $queries[$variant] = [
                            'SELECT * FROM (SELECT q.*, ROW_NUMBER() OVER (ORDER BY date_commande DESC, id_commande DESC) rn FROM ('.$taggedSql.') q) WHERE rn BETWEEN :first_row AND :last_row ORDER BY rn',
                            $bindings + ['first_row' => 1, 'last_row' => 15],
                        ];
                    }
                    // Warm both cursors before the alternating measured runs.
                    foreach ([0, 1] as $variant) {
                        $db->select(...$queries[$variant]);
                    }
                    for ($i = 0; $i < 6; $i++) {
                        $variant = $i % 2;
                        [$rows, $ms] = $this->timed(...$queries[$variant]);
                        $runs[$variant][] = $ms;
                        $orderedIds[] = array_map(fn ($row) => (int) $row->id_commande, $rows);
                    }
                    $median = static function (array $values): float { sort($values); return $values[1]; };
                    $standard = $median($runs[0]);
                    $optimise = $median($runs[1]);
                    [$standardSql, $standardBindings] = $this->sql($activeFilters, false);
                    [$optimizedSql, $optimizedBindings] = $this->sql($activeFilters, true);
                    $count = (int) $db->selectOne('SELECT COUNT(*) n FROM ('.$standardSql.')', $standardBindings)->n;
                    $differenceBindings = $standardBindings + $optimizedBindings;
                    $differences = (int) $db->selectOne('SELECT COUNT(*) n FROM ('.$standardSql.' MINUS '.$optimizedSql.')', $differenceBindings)->n
                        + (int) $db->selectOne('SELECT COUNT(*) n FROM ('.$optimizedSql.' MINUS '.$standardSql.')', $differenceBindings)->n;
                    $plans = [0 => [], 1 => []];
                    $bufferGets = [0 => null, 1 => null];
                    $oracleStats = [0 => null, 1 => null];
                    $planErrors = [0 => null, 1 => null];
                    foreach ([0, 1] as $variant) {
                        try {
                            $cursor = $db->selectOne('SELECT sql_id, child_number, buffer_gets, disk_reads, cpu_time, rows_processed, executions FROM v$sql WHERE sql_text LIKE :tag ORDER BY last_active_time DESC FETCH FIRST 1 ROW ONLY', ['tag' => '%'.$tags[$variant].'%']);
                            if (!$cursor) {
                                throw new \RuntimeException('Curseur SQL introuvable dans V$SQL.');
                            }
                            $bufferGets[$variant] = ['total' => (int) $cursor->buffer_gets, 'executions' => (int) $cursor->executions];
                            $oracleStats[$variant] = ['sql_id' => $cursor->sql_id, 'executions' => (int) $cursor->executions, 'buffer_gets' => (int) $cursor->buffer_gets, 'disk_reads' => (int) $cursor->disk_reads, 'cpu_ms' => round((float) $cursor->cpu_time / 1000, 3), 'rows_processed' => (int) $cursor->rows_processed];
                            $plans[$variant] = $db->select("SELECT plan_table_output line FROM TABLE(DBMS_XPLAN.DISPLAY_CURSOR(:sql_id, :child_number, 'ALLSTATS LAST +PREDICATE'))", ['sql_id' => $cursor->sql_id, 'child_number' => $cursor->child_number]);
                        } catch (Throwable $e) {
                            report($e);
                            $planErrors[$variant] = 'Statistiques Oracle indisponibles. Droits requis : SELECT sur V_$SQL, V_$SQL_PLAN et V_$SQL_PLAN_STATISTICS_ALL ; EXECUTE sur DBMS_XPLAN.';
                        }
                    }
                    $result = [
                        'equal' => $differences === 0 && count(array_unique(array_map('json_encode', $orderedIds))) === 1,
                        'standard' => $standard,
                        'optimise' => $optimise,
                        'gain' => $standard > 0 ? round((1 - $optimise / $standard) * 100, 1) : null,
                        'runs' => $runs,
                        'count' => $count,
                        'plans' => $plans,
                        'bufferGets' => $bufferGets,
                        'oracleStats' => $oracleStats,
                        'planErrors' => $planErrors,
                        'activeFilters' => $activeFilters,
                        'sql' => [$standardSql, $optimizedSql],
                    ];
                    if ($result['equal']) {
                        $identity = $db->selectOne("SELECT SYS_CONTEXT('USERENV','DB_NAME') db_name, SYS_CONTEXT('USERENV','CURRENT_SCHEMA') schema_name, SYS_CONTEXT('USERENV','SERVICE_NAME') service_name FROM dual");
                        $snapshot = [
                            'date' => now()->format('Y-m-d H:i:s'), 'scenario' => $scenarios[$scenario][0],
                            'database' => ['name' => $identity->db_name, 'schema' => $identity->schema_name, 'service' => $identity->service_name],
                            'phase' => $phase, 'filters' => $activeFilters, 'count' => $count,
                            'standard_ms' => $standard, 'optimise_ms' => $optimise, 'gain' => $result['gain'],
                            'sql' => $result['sql'], 'oracle' => $oracleStats,
                            'plans' => [array_map(fn ($line) => $line->line, $plans[0]), array_map(fn ($line) => $line->line, $plans[1])],
                        ];
                        $history = $request->session()->get('dba.comparison_history', []);
                        array_unshift($history, $snapshot);
                        $request->session()->put('dba.comparison_history', array_slice($history, 0, 10));
                    }
                } catch (Throwable $e) {
                    report($e);
                    $error = 'Benchmark indisponible : vérifier Oracle et le schéma des commandes.';
                }
            }
        }
        $history = $request->session()->get('dba.comparison_history', []);
        return view('benchmark', compact('filters', 'result', 'error', 'scenarios', 'scenario', 'phase', 'history'));
    }
}
