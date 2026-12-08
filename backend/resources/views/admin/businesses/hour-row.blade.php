<div data-row class="grid gap-3 rounded-xl border border-slate-200 p-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
    <label class="grid gap-1 text-sm font-semibold">
        Jour
        <select name="opening_hours[{{ $index }}][day]" class="{{ $inputClass }}">
            @foreach (['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'] as $day)
                <option value="{{ $loop->iteration }}" @selected((int) ($row['day'] ?? 1) === $loop->iteration)>{{ $day }}</option>
            @endforeach
        </select>
    </label>
    @foreach (['opens_at' => 'Ouverture', 'closes_at' => 'Fermeture'] as $field => $label)
        <label class="grid gap-1 text-sm font-semibold">
            {{ $label }}
            <input name="opening_hours[{{ $index }}][{{ $field }}]" type="time" required value="{{ $row[$field] ?? '' }}" class="{{ $inputClass }}">
        </label>
    @endforeach
    <button type="button" data-remove class="justify-self-start p-2 text-sm font-semibold text-red-700">Retirer la plage</button>
</div>
