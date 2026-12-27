@extends('layout')
@section('title','Diagnostic SQL')
@section('subtitle','Inspecter le SQL et le plan estimé avant de comparer les variantes.')
@section('content')
@include('partials.filters')
<div class="card panel"><h2>Variante</h2><p><a href="{{ route('diagnostic', array_merge($filters, ['variante'=>'standard'])) }}">Standard</a> · <a href="{{ route('diagnostic', array_merge($filters, ['variante'=>'optimise'])) }}">Optimisée</a></p><h2>Requête exécutée pour le plan</h2><pre>{{ $sql }}</pre><h2>Paramètres liés</h2><pre>{{ json_encode($bindings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></div>
@if($error)<div class="alert" role="alert">{{ $error }}</div>@endif
<div class="card panel"><h2>Plan estimé · EXPLAIN PLAN</h2><pre>@forelse($plan as $line){{ $line->line }}
@emptyChoisissez un jour pour afficher le plan.
@endforelse</pre><p class="muted">Le plan réellement exécuté et ses statistiques ne sont pas disponibles ici. DBMS_XPLAN.DISPLAY_CURSOR nécessite les droits sur V$SQL, V$SQL_PLAN et V$SQL_PLAN_STATISTICS_ALL, ainsi que l’identifiant du curseur correspondant. Aucune statistique Oracle n’est déduite du plan estimé.</p></div>
@endsection
