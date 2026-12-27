@extends('layout')
@section('title','Benchmark')
@section('subtitle','Six exécutions alternées avec les mêmes filtres et une comparaison des résultats.')
@section('content')
@include('partials.filters')
@if($error)<div class="alert" role="alert">{{ $error }}</div>@endif
@if($result)<div class="stats three"><div class="card stat"><span>STANDARD · MÉDIANE</span><strong>{{ $result['standard'] }} ms</strong></div><div class="card stat"><span>OPTIMISÉ · MÉDIANE</span><strong>{{ $result['optimise'] }} ms</strong></div><div class="card stat"><span>GAIN MESURÉ</span><strong>{{ $result['gain'] }} %</strong></div></div><div class="card panel"><h2>Égalité des résultats</h2><p class="{{ $result['equal'] ? 'success' : 'alert' }}">{{ $result['equal'] ? 'Résultats identiques (MINUS dans les deux sens)' : 'Résultats différents : comparaison invalide' }} · {{ $result['count'] }} lignes</p><h2>Mesures individuelles</h2><p>Standard : {{ implode(' · ', $result['runs'][0]) }} ms</p><p>Optimisé : {{ implode(' · ', $result['runs'][1]) }} ms</p><p class="muted">Temps applicatif du comptage filtré, pas statistiques Oracle. Le cache, la charge et la taille des données influencent le résultat ; aucun gain n’est garanti.</p></div>@else<div class="card panel empty">Choisissez un jour et lancez le benchmark.</div>@endif
@endsection
