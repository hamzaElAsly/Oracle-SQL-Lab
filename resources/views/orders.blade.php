@extends('layout')
@section('title', $fast ? 'Commandes optimisées' : 'Commandes standard')
@section('subtitle', $fast ? 'Filtre par intervalle de dates, compatible avec un index sur DATE_COMMANDE.' : 'Filtre
    TO_CHAR sur la date pour illustrer un prédicat non sargable.')
@section('content')
    @include('partials.filters')
    @if ($error)
        <div class="alert" role="alert">{{ $error }}</div>
    @endif
    <section class="card panel">
        <div class="section-heading">
            <div>
                <h2>Résultats</h2>
                <p class="muted">{{ number_format($orders->total(), 0, ',', ' ') }} commandes trouvées</p>
            </div><span
                class="metric">{{ $elapsed === null ? '—' : number_format($elapsed, 3, ',', ' ') . ' ms' }}<small>durée
                    applicative de la page</small></span>
        </div>@include('partials.orders-table', ['rows' => $orders])<div class="pager">{{ $orders->links() }}</div>
    </section>
    <section class="card panel">
        <h2>Prédicat de date</h2>
        <code>{{ $fast ? "date_commande >= TO_DATE(:debut, 'YYYY-MM-DD') AND date_commande < TO_DATE(:fin, 'YYYY-MM-DD')" : "TO_CHAR(date_commande, 'YYYY-MM-DD') = :jour" }}</code>
        <p class="muted">Les autres filtres utilisent des paramètres liés. La durée affichée couvre la requête paginée, hors
            comptage.</p>
    </section>
@endsection
