<form class="filters card" method="get">
    @if(isset($scenarios) && isset($scenario))
        @php($phase = $phase ?? 'avant')
        <label>Scénario
            <select name="scenario">
                @forelse($scenarios as $key => $definition)
                    <option value="{{ $key }}" @selected(($scenario ?? null) === $key)>{{ is_array($definition) ? ($definition['label'] ?? $definition[0] ?? $key) : $definition }}</option>
                @empty
                    <option value="" selected disabled>Aucun scénario disponible</option>
                @endforelse
            </select>
        </label>
        <label>Phase de mesure
            <select name="phase">
                <option value="avant" @selected($phase === 'avant')>Avant index</option>
                <option value="apres" @selected($phase === 'apres')>Après index</option>
            </select>
        </label>
    @endif
    <label>Jour<input type="date" name="jour" value="{{ $filters['jour'] ?? '' }}"></label>
    <label>ID client<input type="number" min="1" name="client" value="{{ $filters['client'] ?? '' }}" placeholder="Tous"></label>
    <label>ID produit<input type="number" min="1" name="produit" value="{{ $filters['produit'] ?? '' }}" placeholder="Tous"></label>
    <label>Statut<input name="statut" value="{{ $filters['statut'] ?? '' }}" placeholder="Tous"></label>
    @if(isset($fast))
        <input type="hidden" name="variante" value="{{ $fast ? 'optimise' : 'standard' }}">
    @endif
    <button type="submit">Analyser</button>
</form>
