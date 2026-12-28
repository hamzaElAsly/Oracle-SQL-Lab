<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class IndexExperiment
{
    public function catalog(): array
    {
        return DB::connection('oracle')->select("SELECT i.index_name,i.index_type,i.uniqueness,i.status,c.column_name,c.column_position FROM user_indexes i LEFT JOIN user_ind_columns c ON c.index_name=i.index_name AND c.table_name=i.table_name WHERE i.table_name='COMMANDES' ORDER BY i.index_name,c.column_position");
    }

    public function candidate(array $scenario): ?array
    {
        return $scenario['candidate'] ?? null;
    }

    public function indexState(array $scenario): array
    {
        $catalog = $this->catalog();
        $candidate = $this->candidate($scenario);
        if (!$candidate) return ['state' => 'not-recommended', 'catalog' => $catalog, 'matching' => []];
        $byName = [];
        foreach ($catalog as $row) $byName[$row->index_name][] = $row;
        $matching = [];
        foreach ($byName as $name => $columns) {
            $actual = array_map(fn ($column) => $column->column_name, $columns);
            if (array_slice($actual, 0, count($candidate['columns'])) === $candidate['columns']) {
                $matching[] = ['name' => $name, 'type' => $columns[0]->index_type, 'status' => $columns[0]->status, 'columns' => $actual];
            }
        }
        return ['state' => collect($matching)->contains(fn ($index) => $index['status'] === 'VALID' && $index['type'] === 'NORMAL') ? 'present' : 'absent', 'catalog' => $catalog, 'matching' => $matching];
    }

    public function measure(array $scenario, array $filters): array
    {
        $db = DB::connection('oracle');
        [$predicate, $bindings] = $this->predicate($scenario['key'], $filters);
        $tag = 'idxexp_'.bin2hex(random_bytes(8));
        $base = 'SELECT id_commande,id_client,id_produit,date_commande,statut,montant_total FROM commandes WHERE '.$predicate;
        $sql = 'SELECT /*+ GATHER_PLAN_STATISTICS */ /* '.$tag.' */ * FROM (SELECT q.*,ROW_NUMBER() OVER (ORDER BY date_commande DESC,id_commande DESC) rn FROM ('.$base.') q) WHERE rn BETWEEN :first_row AND :last_row ORDER BY rn';
        $bound = $bindings + ['first_row' => 1, 'last_row' => 15];
        $count = (int) $db->selectOne('SELECT COUNT(*) n FROM ('.$base.')', $bindings)->n;
        $db->select($sql, $bound);
        $times = [];
        $ids = [];
        for ($i = 0; $i < 7; $i++) {
            $start = hrtime(true);
            $rows = $db->select($sql, $bound);
            $times[] = round((hrtime(true) - $start) / 1e6, 3);
            $ids = array_map(fn ($row) => (int) $row->id_commande, $rows);
        }
        sort($times);
        $cursor = null;
        $plan = [];
        try {
            $cursor = $db->selectOne('SELECT sql_id,child_number,executions,elapsed_time,cpu_time,buffer_gets,disk_reads,rows_processed FROM v$sql WHERE sql_text LIKE :tag ORDER BY last_active_time DESC FETCH FIRST 1 ROW ONLY', ['tag' => '%'.$tag.'%']);
            if (!$cursor) throw new RuntimeException('SQL cursor not present in V$SQL.');
            $plan = $db->select("SELECT plan_table_output line FROM TABLE(DBMS_XPLAN.DISPLAY_CURSOR(:sql_id,:child,'ALLSTATS LAST +PREDICATE'))", ['sql_id' => $cursor->sql_id, 'child' => $cursor->child_number]);
        } catch (Throwable $exception) {
            report($exception);
        }
        return ['measured_at' => now()->format('Y-m-d H:i:s'), 'median_ms' => $times[3], 'runs_ms' => $times, 'count' => $count, 'ids' => $ids,
            'sql' => $sql, 'bindings' => $bindings, 'tag' => $tag,
            'oracle' => $cursor ? ['sql_id' => $cursor->sql_id, 'child' => (int)$cursor->child_number, 'executions' => (int)$cursor->executions,
                'elapsed_ms' => round((float)$cursor->elapsed_time/1000,3), 'cpu_ms' => round((float)$cursor->cpu_time/1000,3),
                'buffer_gets' => (int)$cursor->buffer_gets, 'disk_reads' => (int)$cursor->disk_reads, 'rows_processed' => (int)$cursor->rows_processed] : null,
            'plan' => array_map(fn ($line) => $line->line, $plan), 'plan_available' => $cursor !== null];
    }

    private function predicate(string $key, array $filters): array
    {
        $conditions = match ($key) {
            'client' => ['id_client = :client', ['client' => $filters['client']]],
            'produit' => ['id_produit = :produit', ['produit' => $filters['produit']]],
            'date' => ["date_commande >= TO_DATE(:day_start,'YYYY-MM-DD') AND date_commande < TO_DATE(:day_end,'YYYY-MM-DD')", ['day_start' => $filters['jour'], 'day_end' => date('Y-m-d', strtotime($filters['jour'].' +1 day'))]],
            'statut' => ['statut = :statut', ['statut' => $filters['statut']]],
            'client_date' => ['id_client = :client AND date_commande >= TO_DATE(:day_start,\'YYYY-MM-DD\') AND date_commande < TO_DATE(:day_end,\'YYYY-MM-DD\')', ['client' => $filters['client'], 'day_start' => $filters['jour'], 'day_end' => date('Y-m-d', strtotime($filters['jour'].' +1 day'))]],
            'produit_date' => ['id_produit = :produit AND date_commande >= TO_DATE(:day_start,\'YYYY-MM-DD\') AND date_commande < TO_DATE(:day_end,\'YYYY-MM-DD\')', ['produit' => $filters['produit'], 'day_start' => $filters['jour'], 'day_end' => date('Y-m-d', strtotime($filters['jour'].' +1 day'))]],
            default => throw new RuntimeException('Unsupported scenario.'),
        };
        return $conditions;
    }
}
