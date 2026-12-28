@extends('layout')
@section('title', 'Optimisation SQL · Index Oracle')
@section('subtitle', 'Scénarios COMMANDES mesurés avant et après une intervention DBA manuelle.')
@section('content')
    @include('partials.filters')
    <section class="card panel"><h2>Workflow contrôlé</h2><p><strong>A.</strong> Mesurer la référence sans index candidat. <strong>B.</strong> Exécuter manuellement le script proposé dans SQL Developer. <strong>C.</strong> Vérifier l’index puis reprendre les mêmes valeurs. <strong>D.</strong> Comparer la médiane, les lectures, le plan et l’égalité des résultats.</p><p class="alert">Aucun bouton HTTP n’exécute de DDL. Si l’index existe déjà sans référence enregistrée, le résultat indiquera « Référence avant index indisponible ».</p></section>
    <section class="card panel">
        <h2>Scénario et phase</h2>
        <p>Le scénario <strong>{{ $scenarios[$scenario][0] }}</strong> utilise :
            {{ implode(', ', $scenarios[$scenario][1]) }}. Les autres champs du formulaire sont ignorés pour cette mesure.</p>
        <p class="muted">Phase déclarée : <strong>{{ $phase === 'avant' ? 'avant index' : 'après index' }}</strong>.
            Ce choix étiquette la mesure ; il ne crée aucun index. Exécutez les deux phases séparément et conservez leurs résultats.</p>
    </section>

    @if ($error)
        <p class="alert" role="alert">{{ $error }}</p>
    @endif

    @if ($result)
        <div class="grid-two"><section class="card panel"><h2>Query before optimization</h2><pre>{{ $result['sql'][0] }}</pre></section><section class="card panel"><h2>Query after optimization</h2><pre>{{ $result['sql'][1] }}</pre></section></div>
        <div class="stats three">
            <div class="card stat"><span>STANDARD · MÉDIANE</span><strong>{{ $result['standard'] }} ms</strong></div>
            <div class="card stat"><span>OPTIMISÉ · MÉDIANE</span><strong>{{ $result['optimise'] }} ms</strong></div>
            <div class="card stat"><span>GAIN MESURÉ</span><strong>{{ $result['gain'] === null ? '—' : $result['gain'].' %' }}</strong></div>
        </div>
        <section class="card panel">
            <h2>Égalité des résultats</h2>
            <p class="{{ $result['equal'] ? 'success' : 'alert' }}">
                {{ $result['equal'] ? 'Ensembles complets et ordre des 15 lignes identiques' : 'Résultats différents : comparaison invalide' }}
                · {{ number_format($result['count'], 0, ',', ' ') }} lignes
            </p>
            <p>Filtres actifs : <code>{{ json_encode($result['activeFilters'], JSON_UNESCAPED_UNICODE) }}</code></p>
            <h2>Mesures applicatives individuelles</h2>
            <p>Standard : {{ implode(' · ', $result['runs'][0]) }} ms</p>
            <p>Optimisé : {{ implode(' · ', $result['runs'][1]) }} ms</p>
            <p class="muted">Durée de la requête paginée et ordonnée, hors comptage, comparaison et lecture du plan.
                Un gain négatif indique une régression. Sans filtre de jour, les deux variantes utilisent le même SQL.</p>
        </section>

        <section class="card panel"><h2>Before / after performance metrics</h2><p class="muted">Time is the median of three measured page executions per variant. Oracle counters cover four cursor executions per variant, including warmup.</p>
            <div class="table-wrap"><table><thead><tr><th>Metric</th><th>Before</th><th>After</th><th>Change</th></tr></thead><tbody>
                <tr><td>Elapsed page time</td><td>{{ $result['standard'] }} ms</td><td>{{ $result['optimise'] }} ms</td><td>{{ $result['gain'] === null ? 'N/A' : $result['gain'].' %' }}</td></tr>
                @foreach(['cpu_ms' => 'Oracle CPU time (total ms)', 'buffer_gets' => 'Buffer Gets (total)', 'disk_reads' => 'Physical reads (total)', 'rows_processed' => 'Rows processed (total)'] as $field => $label)
                    @php $before = $result['oracleStats'][0][$field] ?? null; $after = $result['oracleStats'][1][$field] ?? null; @endphp
                    <tr><td>{{ $label }}</td><td>{{ $before ?? 'N/A' }}</td><td>{{ $after ?? 'N/A' }}</td><td>{{ $before && $after !== null ? round((($before - $after) / $before) * 100, 1).' %' : 'N/A' }}</td></tr>
                @endforeach
            </tbody></table></div>
            <p class="muted">Positive change means reduction; negative means regression. Counters are N/A when cursor access is denied. Equal results are required before this comparison is saved.</p>
        </section>

        @foreach ([0 => 'Standard', 1 => 'Optimisé'] as $variant => $label)
            <section class="card panel">
                <h2>Plan exécuté · {{ $label }}</h2>
                @if ($result['planErrors'][$variant])
                    <p class="alert" role="alert">{{ $result['planErrors'][$variant] }}</p>
                @else
                    <p>Buffer Gets : <strong>{{ number_format($result['bufferGets'][$variant]['total'], 0, ',', ' ') }}</strong>
                        sur {{ $result['bufferGets'][$variant]['executions'] }} exécutions du curseur
                        (échauffement inclus).</p>
                    <pre>@foreach ($result['plans'][$variant] as $line){{ $line->line }}
@endforeach</pre>
                    <p class="muted">TABLE ACCESS FULL lit la table ; INDEX RANGE SCAN utilise un index.
                        A-Rows et Buffers proviennent du curseur réellement exécuté via DBMS_XPLAN.DISPLAY_CURSOR.</p>
                @endif
            </section>
        @endforeach
        <section class="card panel"><h2>DBA conclusion</h2><p>{{ !$result['equal'] ? 'Results differ; this comparison is invalid.' : ($result['gain'] !== null && $result['gain'] > 0 ? 'The optimized query was faster in this measured run. Compare access methods and reads above before attributing the cause.' : 'The optimized query did not improve elapsed time in this measured run.') }}</p><p class="muted">Caching, load and cursor state can change measured time. Index creation is a separate DBA action; both variants see the same indexes.</p></section>
    @elseif (!$error)
        <section class="card panel empty">Choisissez un scénario, renseignez ses filtres et lancez le benchmark.</section>
    @endif
    <section class="card panel"><h2>Optimization history</h2><p class="muted">Last ten verified comparisons in this browser session.</p>@forelse($history as $entry)<div class="status-row"><span>{{ $entry['date'] }} · {{ $entry['scenario'] }} · {{ $entry['phase'] }}</span><strong>{{ $entry['gain'] === null ? 'N/A' : $entry['gain'].' %' }}</strong></div>@empty<p class="empty">No verified comparisons yet.</p>@endforelse</section>
@endsection
