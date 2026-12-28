<form class="filters card" method="get">
    @isset($scenarios)
        <label>Scénario
            <select name="scenario">
                @foreach($scenarios as $key => $definition)
                    <option value="{{ $key }}" @selected($scenario === $key)>{{ $definition[0] }}</option>
                @endforeach
            </select>
        </label>
        <label>Phase de mesure
            <select name="phase">
                <option value="avant" @selected($phase === 'avant')>Avant index</option>
                <option value="apres" @selected($phase === 'apres')>Après index</option>
            </select>
        </label>
    @endisset
    <label>Jour<input type="date" name="jour" value="{{ $filters['jour'] ?? '' }}"></label>
    <label>ID client<input type="number" min="1" name="client" value="{{ $filters['client'] ?? '' }}" placeholder="Tous"></label>
    <label>ID produit<input type="number" min="1" name="produit" value="{{ $filters['produit'] ?? '' }}" placeholder="Tous"></label>
    <label>Statut<input name="statut" value="{{ $filters['statut'] ?? '' }}" placeholder="Tous"></label>
    @if(isset($fast))
        <input type="hidden" name="variante" value="{{ $fast ? 'optimise' : 'standard' }}">
    @endif
    <button type="submit">Analyser</button>
</form>
