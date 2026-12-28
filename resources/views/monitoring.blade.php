@extends('layout')
@section('title', 'Database Monitoring')
@section('subtitle', 'Oracle health and capacity, subject to available privileges.')
@section('content')
    <div class="toolbar"><span class="{{ $database['connected'] ? 'success' : 'alert' }}">{{ $database['connected'] ? '● Connected' : '● Unavailable' }}</span><a class="action" href="{{ route('monitoring') }}">Refresh data</a></div>
    <div class="stats three">
        <div class="stat card"><span>ACTIVE SESSIONS</span><strong>{{ $health['sessions'][0]->active ?? 'N/A' }}</strong><small>User sessions active now</small></div>
        <div class="stat card"><span>TOTAL SESSIONS</span><strong>{{ $health['sessions'][0]->total ?? 'N/A' }}</strong><small>User sessions</small></div>
        <div class="stat card"><span>DATABASE STATUS</span><strong>{{ $health['database'][0]->open_mode ?? 'N/A' }}</strong><small>{{ $health['database'][0]->database_role ?? 'Role unavailable' }}</small></div>
        <div class="stat card"><span>ALLOCATED STORAGE</span><strong>{{ isset($health['storage'][0]->allocated_gb) ? $health['storage'][0]->allocated_gb.' GB' : 'N/A' }}</strong><small>DBA_DATA_FILES</small></div>
        <div class="stat card"><span>HOST CPU</span><strong>{{ isset($health['cpu'][0]->cpu_percent) ? $health['cpu'][0]->cpu_percent.' %' : 'N/A' }}</strong><small>V$SYSMETRIC, current sample</small></div>
        <div class="stat card"><span>ORACLE VERSION</span><strong class="small-value">{{ $database['version'] ?? 'N/A' }}</strong><small>V$VERSION</small></div>
    </div>
    <section class="card panel"><h2>Tablespace utilization</h2>
        @if(!empty($health['tablespaces']))<div class="table-wrap"><table><thead><tr><th>Tablespace</th><th>Used</th><th>Capacity bar</th></tr></thead><tbody>@foreach($health['tablespaces'] as $space)<tr><td>{{ $space->tablespace_name }}</td><td>{{ $space->used_percent }} %</td><td><div class="bar-track"><div class="bar" style="width:{{ min(100, (float)$space->used_percent) }}%"></div></div></td></tr>@endforeach</tbody></table></div>
        @else <p class="empty">N/A — no tablespace metrics available.</p> @endif
    </section>
    <section class="card panel"><h2>Connection details</h2><dl class="facts"><dt>Database</dt><dd>{{ $database['name'] ?? 'N/A' }}</dd><dt>Service</dt><dd>{{ $database['service'] ?? 'N/A' }}</dd><dt>Schema</dt><dd>{{ $database['schema'] ?? 'N/A' }}</dd><dt>Refreshed</dt><dd>{{ $database['refreshed'] }}</dd></dl></section>
    @if($errors)<section class="card panel"><h2>Unavailable sources</h2>@foreach($errors as $source => $message)<p class="muted"><strong>{{ $source }}</strong>: {{ $message }}</p>@endforeach<p class="muted">A DBA may grant SELECT on V_$SESSION, V_$DATABASE, V_$VERSION, V_$SYSMETRIC, DBA_TABLESPACE_USAGE_METRICS or DBA_DATA_FILES as needed.</p></section>@endif
@endsection
