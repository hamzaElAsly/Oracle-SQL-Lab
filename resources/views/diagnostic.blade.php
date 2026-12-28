@extends('layout')
@section('title', 'Diagnostic SQL')
@section('subtitle', 'Comparer les plans de la page ordonnée de 15 commandes.')
@section('content')
    <form class="filters card" method="get">
        <label>Requête contrôlée<select name="query"><option value="orders">Commandes — filtres sûrs</option></select></label>
        <button type="submit">Analyser la requête</button>
    </form>
    @if($queryKey === 'orders') @include('partials.filters') @endif

    <section class="card panel">
        @if($queryKey === 'orders')<h2>Variante</h2>
        <p>
            <a href="{{ route('diagnostic', array_merge($filters, ['variante' => 'standard'])) }}">Standard</a> ·
            <a href="{{ route('diagnostic', array_merge($filters, ['variante' => 'optimise'])) }}">Optimisée</a>
        </p>@endif
        <h2>Requête analysée</h2>
        <pre>{{ $sql }}</pre>
        <h2>Paramètres liés</h2>
        <pre>{{ json_encode($bindings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
    </section>

    <section class="card panel"><h2>Measured cursor metrics</h2>
        @if($executionStats)
            <div class="metric-grid"><div><span>SQL ID</span><strong>{{ $executionStats['sql_id'] }}</strong></div><div><span>Executions</span><strong>{{ $executionStats['executions'] }}</strong></div><div><span>Elapsed</span><strong>{{ $executionStats['elapsed_ms'] }} ms</strong></div><div><span>CPU</span><strong>{{ $executionStats['cpu_ms'] }} ms</strong></div><div><span>Buffer Gets</span><strong>{{ $executionStats['buffer_gets'] }}</strong></div><div><span>Disk Reads</span><strong>{{ $executionStats['disk_reads'] }}</strong></div><div><span>Rows Processed</span><strong>{{ $executionStats['rows_processed'] }}</strong></div></div>
            <p class="muted">V$SQL cumulative counters for the identified cursor. The diagnostic query runs once here.</p>
        @else <p class="empty">N/A — select a query and filters, or check the Oracle privileges below.</p> @endif
    </section>

    <section class="card panel">
        <h2>Plan estimé · EXPLAIN PLAN</h2>
        @if ($error)
            <p class="alert" role="alert">{{ $error }}</p>
        @elseif (count($plan))
            <pre>@foreach ($plan as $line){{ $line->line }}
@endforeach</pre>
        @else
            <p class="empty">Renseignez au moins un filtre pour afficher le plan.</p>
        @endif
    </section>

    <section class="card panel">
        <h2>Plan exécuté · DBMS_XPLAN.DISPLAY_CURSOR</h2>
        <p class="muted">Exécution avec GATHER_PLAN_STATISTICS ; statistiques Oracle du curseur SQL identifié.</p>
        @if ($actualError)
            <p class="alert" role="alert">{{ $actualError }}</p>
        @elseif (count($actualPlan))
            <pre>@foreach ($actualPlan as $line){{ $line->line }}
@endforeach</pre>
        @else
            <p class="empty">Renseignez au moins un filtre pour afficher le plan exécuté.</p>
        @endif
    </section>
    <section class="card panel"><h2>DBA analysis</h2><p>{{ $analysis ?? 'Run a controlled query to obtain an access-path recommendation based on its executed plan.' }}</p><p class="muted">Full scans and indexes must be judged against selectivity, table size and measured reads. No index is changed by this page.</p></section>
@endsection
