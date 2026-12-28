<?php

namespace Tests\Feature;

use App\Services\OracleMetrics;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class OracleMetricsFallbackTest extends TestCase
{
    public function test_unavailable_oracle_sources_return_null_and_explain_missing_metrics(): void
    {
        DB::shouldReceive('connection')->andThrow(new RuntimeException('Oracle unavailable'));

        $metrics = new OracleMetrics();
        $database = $metrics->database();

        $this->assertFalse($database['connected']);
        $this->assertNull($database['name']);
        $this->assertNull($metrics->sqlSummary());
        $this->assertNull($metrics->topSql());
        $this->assertArrayHasKey('connection', $metrics->unavailable());
        $this->assertArrayHasKey('sql_metrics', $metrics->unavailable());
        $this->assertArrayHasKey('top_sql', $metrics->unavailable());
    }
}
