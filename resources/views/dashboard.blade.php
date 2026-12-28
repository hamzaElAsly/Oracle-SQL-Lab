@extends('layout')
@section('title', 'Performance Overview')
@section('subtitle', 'Oracle SQL workload, measured cursor activity, and workshop data.')
@section('content')
    <div class="toolbar"><span class="{{ $database['connected'] ? 'success' : 'alert' }}" role="status">{{ $database['connected'] ? '● Oracle connected' : '● Oracle unavailable' }}</span><a class="action" href="{{ route('dashboard') }}">Refresh data</a></div>
    <p class="muted">SQL KPIs use cached SELECT cursors parsed by the connected schema in V$SQL. They are cumulative since each cursor entered the shared pool, not database lifetime totals. Slow means average elapsed time ≥ 1 second per cursor.</p>
    <div class="stats three">
        <div class="stat card"><span>◉ CONNECTION</span><strong>{{ $database['connected'] ? 'Online' : 'N/A' }}</strong><small>Oracle service reachability</small></div>
        <div class="stat card"><span>▤ SQL EXECUTIONS</span><strong>{{ $sqlMetrics ? number_format((int)$sqlMetrics->executions, 0, '.', ' ') : 'N/A' }}</strong><small>SELECT cursor executions</small></div>
        <div class="stat card"><span>◷ AVG EXECUTION</span><strong>{{ $sqlMetrics && (int)$sqlMetrics->executions ? number_format((float)$sqlMetrics->elapsed_us / (float)$sqlMetrics->executions / 1000, 2).' ms' : 'N/A' }}</strong><small>Elapsed time ÷ executions</small></div>
        <div class="stat card"><span>▦ BUFFER GETS</span><strong>{{ $sqlMetrics ? number_format((int)$sqlMetrics->buffer_gets, 0, '.', ' ') : 'N/A' }}</strong><small>Logical reads, cumulative</small></div>
        <div class="stat card"><span>◫ PHYSICAL READS</span><strong>{{ $sqlMetrics ? number_format((int)$sqlMetrics->disk_reads, 0, '.', ' ') : 'N/A' }}</strong><small>Disk reads, cumulative</small></div>
        <div class="stat card"><span>△ SLOW SQL CURSORS</span><strong>{{ $sqlMetrics ? number_format((int)$sqlMetrics->slow_cursors, 0, '.', ' ') : 'N/A' }}</strong><small>Average elapsed ≥ 1 s</small></div>
    </div>
    @if (!empty($metricErrors['sql_metrics'])) <p class="alert" role="alert">{{ $metricErrors['sql_metrics'] }} Required: SELECT on V_$SQL.</p> @endif
    <div class="grid-two">
        <section class="card panel"><h2>Execution time trend</h2><p class="muted">Real benchmark median durations in this browser session; run a comparison to populate the trend.</p>
            @php $trendMax = max([1, ...array_column($history, 'optimise_ms')]); @endphp
            @forelse(array_reverse(array_slice($history, 0, 8)) as $sample)
                <div class="trend-row"><span>{{ $sample['date'] }}</span><div class="bar-track"><div class="bar" style="width:{{ min(100, max(2, (float)$sample['optimise_ms'] / $trendMax * 100)) }}%"></div></div><strong>{{ $sample['optimise_ms'] }} ms</strong></div>
            @empty <p class="empty">No measured history yet.</p> @endforelse
        </section>
        <section class="card panel"><h2>Logical vs physical reads</h2><p class="muted">Cumulative V$SQL counters for the connected schema.</p>
            @if($sqlMetrics)
                <div class="read-row"><span>Buffer Gets</span><strong>{{ number_format((int)$sqlMetrics->buffer_gets, 0, '.', ' ') }}</strong></div>
                <div class="bar-track"><div class="bar" style="width:100%"></div></div>
                <div class="read-row"><span>Disk Reads</span><strong>{{ number_format((int)$sqlMetrics->disk_reads, 0, '.', ' ') }}</strong></div>
                <div class="bar-track"><div class="bar secondary" style="width:{{ min(100, (int)$sqlMetrics->buffer_gets ? (float)$sqlMetrics->disk_reads / (float)$sqlMetrics->buffer_gets * 100 : 0) }}%"></div></div>
            @else <p class="empty">N/A — V$SQL unavailable.</p> @endif
        </section>
    </div>
    <section class="card panel"><h2>Top SQL by elapsed time</h2><p class="muted">Current shared-pool cursors parsed by this schema. Elapsed time is cumulative.</p>
        @if($topSql !== null && count($topSql))
            <div class="table-wrap"><table><thead><tr><th>SQL ID</th><th>Statement</th><th>Executions</th><th>Elapsed</th><th>Buffer Gets</th><th>Disk Reads</th></tr></thead><tbody>
            @foreach($topSql as $row)<tr><td class="mono">{{ $row->sql_id }}</td><td class="sql-snippet">{{ $row->statement }}</td><td>{{ $row->executions }}</td><td>{{ $row->elapsed_s }} s</td><td>{{ $row->buffer_gets }}</td><td>{{ $row->disk_reads }}</td></tr>@endforeach
            </tbody></table></div>
        @else <p class="empty">{{ $topSql === null ? 'N/A — SELECT on V_$SQL is required.' : 'No executed SELECT cursors found.' }}</p> @endif
    </section>
    <div class="grid-two">
        <section class="card panel"><h2>Database connection</h2><dl class="facts"><dt>Database</dt><dd>{{ $database['name'] ?? 'N/A' }}</dd><dt>Version</dt><dd>{{ $database['version'] ?? 'N/A' }}</dd><dt>Schema</dt><dd>{{ $database['schema'] ?? 'N/A' }}</dd><dt>Service</dt><dd>{{ $database['service'] ?? 'N/A' }}</dd><dt>Last refresh</dt><dd>{{ $database['refreshed'] }}</dd></dl></section>
        <section class="card panel"><h2>Workshop workload distribution</h2><p class="muted">Real COMMANDES rows by status, separate from V$SQL cursor metrics.</p>
            @forelse($data['statuts'] as $status)<div class="status-row"><span>{{ $status['statut'] ?? 'Unspecified' }}</span><strong>{{ number_format($status['n'] ?? 0, 0, '.', ' ') }}</strong></div>@empty <p class="empty">No order status data.</p> @endforelse
        </section>
    </div>
    <section class="card panel"><h2>Recent workshop orders</h2><p class="muted">{{ number_format($data['commandes'], 0, '.', ' ') }} total orders. Oracle-side pagination.</p>@if($error)<p class="alert">{{ $error }}</p>@endif @include('partials.orders-table', ['rows' => $recent])<div class="pager">{{ $recent->links() }}</div></section>
@endsection
