<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Throwable;

class OracleMetrics
{
    private array $unavailable = [];

    public function unavailable(): array
    {
        return $this->unavailable;
    }

    public function query(string $name, string $sql, array $bindings = []): ?array
    {
        try {
            return DB::connection('oracle')->select($sql, $bindings);
        } catch (Throwable $e) {
            report($e);
            $this->unavailable[$name] = 'N/A — accès Oracle indisponible ou privilège SELECT manquant.';
            return null;
        }
    }

    public function database(): array
    {
        $identity = $this->query('connection', "SELECT SYS_CONTEXT('USERENV','DB_NAME') db_name, SYS_CONTEXT('USERENV','CURRENT_SCHEMA') schema_name, SYS_CONTEXT('USERENV','SERVICE_NAME') service_name FROM dual");
        $version = $this->query('version', 'SELECT banner FROM v$version FETCH FIRST 1 ROW ONLY');

        return [
            'connected' => $identity !== null,
            'name' => $identity[0]->db_name ?? null,
            'schema' => $identity[0]->schema_name ?? null,
            'service' => $identity[0]->service_name ?? null,
            'version' => $version[0]->banner ?? null,
            'refreshed' => now()->format('Y-m-d H:i:s'),
        ];
    }

    public function sqlSummary(): ?object
    {
        return $this->query('sql_metrics', "SELECT NVL(SUM(executions),0) executions, NVL(SUM(elapsed_time),0) elapsed_us, NVL(SUM(cpu_time),0) cpu_us, NVL(SUM(buffer_gets),0) buffer_gets, NVL(SUM(disk_reads),0) disk_reads, NVL(SUM(rows_processed),0) rows_processed, SUM(CASE WHEN executions > 0 AND elapsed_time / executions >= 1000000 THEN 1 ELSE 0 END) slow_cursors FROM v\$sql WHERE parsing_schema_name = USER AND command_type = 3")[0] ?? null;
    }

    public function topSql(): ?array
    {
        return $this->query('top_sql', "SELECT sql_id, SUBSTR(sql_text,1,180) statement, executions, ROUND(elapsed_time/1000000,3) elapsed_s, buffer_gets, disk_reads, rows_processed FROM v\$sql WHERE parsing_schema_name = USER AND command_type = 3 AND executions > 0 ORDER BY elapsed_time DESC FETCH FIRST 8 ROWS ONLY");
    }

    public function monitoring(): array
    {
        return [
            'sessions' => $this->query('sessions', "SELECT COUNT(*) total, SUM(CASE WHEN status='ACTIVE' THEN 1 ELSE 0 END) active FROM v\$session WHERE type='USER'"),
            'database' => $this->query('database_status', 'SELECT open_mode, database_role FROM v$database'),
            'tablespaces' => $this->query('tablespaces', 'SELECT tablespace_name, ROUND(used_percent,2) used_percent FROM dba_tablespace_usage_metrics ORDER BY used_percent DESC FETCH FIRST 10 ROWS ONLY'),
            'storage' => $this->query('storage', 'SELECT ROUND(SUM(bytes)/POWER(1024,3),2) allocated_gb FROM dba_data_files'),
            'cpu' => $this->query('cpu', "SELECT ROUND(value,2) cpu_percent FROM v\$sysmetric WHERE metric_name='Host CPU Utilization (%)' AND group_id=2 FETCH FIRST 1 ROW ONLY"),
        ];
    }
}
