@extends('layout')
@section('title', 'Reports & Export')
@section('subtitle', 'Verified SQL tuning measurements from this browser session.')
@section('content')
    <section class="card panel"><div class="section-heading"><div><h2>Performance analysis report</h2><p class="muted">Database {{ $database['name'] ?? 'N/A' }} · Schema {{ $database['schema'] ?? 'N/A' }} · Service {{ $database['service'] ?? 'N/A' }}</p></div>@if($history)<a class="action" href="{{ route('reports.export') }}">Export CSV</a>@endif</div>
        <p>Run a verified comparison in SQL Optimization to generate a report. Exports contain only measured results; no sample values are inserted.</p>
    </section>
    @forelse($history as $entry)
        <article class="card panel"><div class="section-heading"><div><h2>{{ $entry['scenario'] }} · {{ $entry['date'] }}</h2><p class="muted">Phase {{ $entry['phase'] }} · {{ number_format($entry['count'], 0, '.', ' ') }} matching rows · {{ json_encode($entry['filters'], JSON_UNESCAPED_UNICODE) }}</p></div><strong>{{ $entry['gain'] === null ? 'N/A' : $entry['gain'].' %' }}</strong></div>
            <p>Database {{ $entry['database']['name'] ?? 'N/A' }} · Schema {{ $entry['database']['schema'] ?? 'N/A' }} · Service {{ $entry['database']['service'] ?? 'N/A' }}</p>
            <div class="table-wrap"><table><thead><tr><th>Metric</th><th>Before</th><th>After</th></tr></thead><tbody>
                <tr><td>Median page time</td><td>{{ $entry['standard_ms'] }} ms</td><td>{{ $entry['optimise_ms'] }} ms</td></tr>
                @foreach(['sql_id' => 'SQL ID', 'cpu_ms' => 'CPU total ms', 'buffer_gets' => 'Buffer Gets total', 'disk_reads' => 'Physical reads total', 'rows_processed' => 'Rows Processed total'] as $field => $label)<tr><td>{{ $label }}</td><td>{{ $entry['oracle'][0][$field] ?? 'N/A' }}</td><td>{{ $entry['oracle'][1][$field] ?? 'N/A' }}</td></tr>@endforeach
            </tbody></table></div>
            <p><strong>Optimization:</strong> date predicate uses an exclusive upper bound in the optimized variant when a day is selected; other predicates are identical.</p>
            <p><strong>DBA conclusion:</strong> {{ $entry['gain'] !== null && $entry['gain'] > 0 ? 'Measured execution time improved for this run.' : 'No measured execution-time improvement for this run.' }} Interpret this with the actual plan and Buffer Gets below.</p>
            <details><summary>SQL statements and plan summaries</summary><h3>Before</h3><pre>{{ $entry['sql'][0] }}</pre><pre>{{ implode("\n", $entry['plans'][0] ?? []) }}</pre><h3>After</h3><pre>{{ $entry['sql'][1] }}</pre><pre>{{ implode("\n", $entry['plans'][1] ?? []) }}</pre></details>
        </article>
    @empty <section class="card panel empty">No verified comparison recorded yet. Open SQL Optimization and run a scenario.</section>
    @endforelse
@endsection
