<?php

namespace Tests\Feature;

use Tests\TestCase;

class DbaReportTest extends TestCase
{
    public function test_export_requires_a_verified_measurement(): void
    {
        $this->withSession(['dba.comparison_history' => []])
            ->get(route('reports.export'))
            ->assertNotFound();
    }

    public function test_csv_uses_the_saved_measurement(): void
    {
        $entry = [
            'date' => '2026-12-28 12:00:00', 'database' => ['name' => 'FREEPDB1', 'schema' => 'SYSTEM', 'service' => 'freepdb1'],
            'scenario' => 'Jour', 'phase' => 'avant', 'filters' => ['jour' => '2026-12-31'], 'count' => 12,
            'standard_ms' => 20.0, 'optimise_ms' => 10.0, 'gain' => 50.0,
            'sql' => ['SELECT 1 FROM dual', 'SELECT 1 FROM dual'],
            'oracle' => [['sql_id' => 'abc', 'cpu_ms' => 5, 'buffer_gets' => 10, 'disk_reads' => 0, 'rows_processed' => 12, 'executions' => 4],
                ['sql_id' => 'def', 'cpu_ms' => 3, 'buffer_gets' => 8, 'disk_reads' => 0, 'rows_processed' => 12, 'executions' => 4]],
            'plans' => [['TABLE ACCESS FULL'], ['INDEX RANGE SCAN']],
        ];

        $response = $this->withSession(['dba.comparison_history' => [$entry]])->get(route('reports.export'));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('FREEPDB1', $csv);
        $this->assertStringContainsString('INDEX RANGE SCAN', $csv);
        $this->assertStringContainsString('50', $csv);
    }
}
