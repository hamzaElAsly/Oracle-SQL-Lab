<?php

namespace App\Http\Controllers;

use App\Services\OracleMetrics;
use Illuminate\Http\Request;

class DbaController extends Controller
{
    public function monitoring(OracleMetrics $metrics)
    {
        $database = $metrics->database();
        $health = $database['connected'] ? $metrics->monitoring() : [];

        return view('monitoring', ['database' => $database, 'health' => $health, 'errors' => $metrics->unavailable()]);
    }

    public function reports(Request $request, OracleMetrics $metrics)
    {
        return view('reports', [
            'database' => $metrics->database(),
            'history' => $request->session()->get('dba.comparison_history', []),
        ]);
    }

    public function export(Request $request)
    {
        $history = $request->session()->get('dba.comparison_history', []);
        abort_if($history === [], 404, 'Aucune mesure vérifiée à exporter.');

        return response()->streamDownload(function () use ($history) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Database', 'Schema', 'Service', 'Scenario', 'Phase', 'Filtres', 'Lignes', 'Variante', 'SQL ID', 'SQL', 'Temps median ms', 'CPU total ms', 'Buffer Gets total', 'Disk Reads total', 'Rows Processed total', 'Executions curseur', 'Gain temps %', 'Plan execute'], ';');
            foreach ($history as $entry) {
                foreach ([0 => 'Avant', 1 => 'Après'] as $variant => $label) {
                    $stats = $entry['oracle'][$variant] ?? [];
                    fputcsv($out, [
                        $entry['date'], $entry['database']['name'] ?? 'N/A', $entry['database']['schema'] ?? 'N/A', $entry['database']['service'] ?? 'N/A', $entry['scenario'], $entry['phase'], json_encode($entry['filters'], JSON_UNESCAPED_UNICODE),
                        $entry['count'], $label, $stats['sql_id'] ?? 'N/A', $entry['sql'][$variant],
                        $variant ? $entry['optimise_ms'] : $entry['standard_ms'], $stats['cpu_ms'] ?? 'N/A',
                        $stats['buffer_gets'] ?? 'N/A', $stats['disk_reads'] ?? 'N/A', $stats['rows_processed'] ?? 'N/A',
                        $stats['executions'] ?? 'N/A', $entry['gain'] ?? 'N/A', implode("\n", $entry['plans'][$variant] ?? []),
                    ], ';');
                }
            }
            fclose($out);
        }, 'dba-performance-report.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
