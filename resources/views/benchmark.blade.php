@extends('layout')
@section('title', 'Optimisation SQL · Index Oracle')
@section('subtitle', 'Mesurez une référence, intervenez manuellement, puis comparez le même SQL.')
@section('content')
    @include('partials.filters')

    <section class="card panel">
        <h2>Progression de l’expérience</h2>
        <ol class="workflow-steps">
            <li class="{{ $reference ? 'success' : 'active' }}">Référence</li>
            <li class="{{ ($indexState['state'] ?? '') === 'present' ? 'success' : '' }}">Intervention DBA manuelle</li>
            <li class="{{ $comparison ? 'success' : '' }}">Vérification et mesure après index</li>
            <li class="{{ $comparison && $comparison['equal'] ? 'success' : '' }}">Comparaison</li>
        </ol>
        <p>{{ $scenario['description'] }}</p>
        @if($error)<p class="alert" role="alert">{{ $error }}</p>@endif
        @if(($indexState['state'] ?? '') === 'present' && !$reference)
            <p class="alert">Référence avant index indisponible. L’index candidat existait avant cette session.</p>
        @elseif(($indexState['state'] ?? '') === 'present')
            <p class="success">Index candidat présent et valide : {{ implode(', ', array_column($indexState['matching'], 'name')) }}</p>
        @elseif(($indexState['state'] ?? '') === 'absent')
            <p class="alert">Index candidat absent. Vous pouvez mesurer la référence avant intervention.</p>
        @else
            <p class="muted">Aucun index simple STATUT recommandé sans preuve de sélectivité.</p>
        @endif
        <p class="muted">Chaque mesure effectue un échauffement puis 7 exécutions identiques. La médiane est calculée sur la durée applicative. Le plan et les compteurs Oracle sont affichés séparément. Aucun DDL n’est exécuté par HTTP.</p>
    </section>

    @if($scenario['candidate'])
        <section class="card panel">
            <h2>Proposition DBA</h2>
            <p>Index candidat : {{ $scenario['candidate']['name'] }} ({{ implode(', ', $scenario['candidate']['columns']) }}). Les index composés dont le préfixe correspond sont aussi reconnus.</p>
            <pre>CREATE INDEX {{ $scenario['candidate']['name'] }} ON COMMANDES ({{ implode(', ', $scenario['candidate']['columns']) }});</pre>
            <p class="muted">Vérifiez d’abord USER_INDEXES et USER_IND_COLUMNS. Exécutez ce DDL manuellement dans SQL Developer uniquement si l’index est absent et après décision DBA. Un index existant ne sera jamais supprimé.</p>
        </section>
    @endif

    <section class="card panel">
        <h2>Actions guidées</h2>
        <div class="workflow-actions">
            <a class="action" href="{{ route('benchmark', array_merge(request()->query(), ['action'=>'analyze'])) }}">Analyser la requête</a>
            <a class="action" href="{{ route('benchmark', array_merge(request()->query(), ['action'=>'reference'])) }}">Mesurer la référence</a>
            <a class="action" href="{{ route('benchmark', array_merge(request()->query(), ['action'=>'verify'])) }}">Vérifier l’index</a>
            <a class="action" href="{{ route('benchmark', array_merge(request()->query(), ['action'=>'after'])) }}">Mesurer après index</a>
            <a class="action secondary-action" href="{{ route('benchmark', array_merge(request()->query(), ['action'=>'restart'])) }}">Recommencer sans modifier Oracle</a>
        </div>
    </section>

    @if(($result['verification'] ?? false))
        @if(!$scenario['candidate'])
            <p>Aucun index candidat défini pour ce scénario.</p>
        @elseif(($indexState['state'] ?? null) === 'present')
            <p>Index candidat présent et valide.</p>
        @else
            <p>Index candidat absent ou non valide.</p>
        @endif
    @endif

    @if($reference)
        <section class="card panel">
            <h2>Référence enregistrée · {{ $reference['measured_at'] ?? 'session actuelle' }}</h2>
            <p>{{ $reference['median_ms'] }} ms médiane · {{ $reference['count'] }} lignes au total · {{ count($reference['ids']) }} lignes comparées dans la même page</p>
            @if($reference['oracle'])<p>SQL ID {{ $reference['oracle']['sql_id'] }} · Buffer Gets {{ $reference['oracle']['buffer_gets'] }} · A-Rows {{ $reference['oracle']['rows_processed'] }}</p>@else<p class="muted">N/A · privilèges V$SQL ou DBMS_XPLAN insuffisants</p>@endif
            <details><summary>Plan réellement exécuté avant intervention</summary><pre>{{ implode("\n", $reference['plan']) ?: 'N/A — plan runtime indisponible' }}</pre></details>
        </section>
    @endif

    @if($comparison)
        <section class="card panel">
            <h2>Comparaison avant / après</h2>
            <p class="{{ $comparison['equal'] ? 'success' : 'alert' }}">{{ $comparison['equal'] ? 'Résultats identiques : nombre total et ordre des lignes paginées vérifiés.' : 'Résultats différents : mesure non comparable.' }}</p>
            <div class="table-wrap"><table><thead><tr><th>Mesure</th><th>Référence</th><th>Après index</th></tr></thead><tbody>
                <tr><td>Temps médian applicatif (ms)</td><td>{{ $comparison['before']['median_ms'] }}</td><td>{{ $comparison['after']['median_ms'] }}</td></tr>
                <tr><td>Buffer Gets (7 exécutions + échauffement)</td><td>{{ $comparison['before']['oracle']['buffer_gets'] ?? 'N/A' }}</td><td>{{ $comparison['after']['oracle']['buffer_gets'] ?? 'N/A' }}</td></tr>
                <tr><td>CPU Oracle (ms cumulé)</td><td>{{ $comparison['before']['oracle']['cpu_ms'] ?? 'N/A' }}</td><td>{{ $comparison['after']['oracle']['cpu_ms'] ?? 'N/A' }}</td></tr>
                <tr><td>Gain mesuré</td><td colspan="2">{{ $comparison['gain'] === null ? 'N/A · temps de référence trop proche de zéro' : $comparison['gain'].' %' }}</td></tr>
            </tbody></table></div>
            <p>{{ !$comparison['equal'] ? 'Conclusion suspendue : les résultats ne sont pas égaux.' : ($comparison['gain'] > 0 ? 'Amélioration mesurée pour cette expérience.' : ($comparison['gain'] < 0 ? 'Régression mesurée pour cette expérience.' : 'Aucun gain mesuré.')) }}</p>
            <details><summary>Plan réel avant index</summary><pre>{{ implode("\n", $comparison['before']['plan']) }}</pre></details>
            <details><summary>Plan réel après index</summary><pre>{{ implode("\n", $comparison['after']['plan']) }}</pre></details>
        </section>
    @endif

    <section class="card panel">
        <h2>Index COMMANDES observés dans Oracle</h2>
        @if(!empty($indexState['catalog']))
            <div class="table-wrap"><table><thead><tr><th>Index</th><th>Type</th><th>Statut</th><th>Position</th><th>Colonne</th></tr></thead><tbody>
                @foreach($indexState['catalog'] as $index)
                    <tr><td>{{ $index->index_name }}</td><td>{{ $index->index_type }}</td><td>{{ $index->status }}</td><td>{{ $index->column_position ?? '—' }}</td><td>{{ $index->column_name ?? '—' }}</td></tr>
                @endforeach
            </tbody></table></div>
        @else
            <p class="empty">N/A — aucun index lisible ou aucun index trouvé.</p>
        @endif
    </section>
@endsection
