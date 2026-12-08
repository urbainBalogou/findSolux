<div data-row class="grid gap-3 rounded-xl border border-slate-200 p-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
    <label class="grid gap-1 text-sm font-semibold">
        Service
        <select name="services[{{ $index }}][service_id]" required class="{{ $inputClass }}">
            <option value="">Choisir un service</option>
            @foreach ($services as $service)
                <option value="{{ $service->id }}" @selected((int) ($row['service_id'] ?? 0) === $service->id)>{{ $service->name }}</option>
            @endforeach
        </select>
    </label>
    <label class="grid gap-1 text-sm font-semibold">
        Véhicule
        <select name="services[{{ $index }}][vehicle_type_id]" class="{{ $inputClass }}">
            <option value="">Tous les véhicules</option>
            @foreach ($business->vehicleTypes as $vehicle)
                <option value="{{ $vehicle->id }}" @selected((int) ($row['vehicle_type_id'] ?? 0) === $vehicle->id)>{{ $vehicle->name }}</option>
            @endforeach
        </select>
    </label>
    @foreach (['price_min' => 'Prix minimum en FCFA', 'price_max' => 'Prix maximum en FCFA'] as $field => $label)
        <label class="grid gap-1 text-sm font-semibold">
            {{ $label }}
            <input name="services[{{ $index }}][{{ $field }}]" type="number" min="0" max="10000000" step="1" value="{{ $row[$field] ?? '' }}" class="{{ $inputClass }}">
        </label>
    @endforeach
    <label class="grid gap-1 text-sm font-semibold sm:col-span-2 lg:col-span-3">
        Précision
        <input name="services[{{ $index }}][description]" maxlength="255" value="{{ $row['description'] ?? '' }}" class="{{ $inputClass }}">
    </label>
    <button type="button" data-remove class="justify-self-start p-2 text-sm font-semibold text-red-700">Retirer le service</button>
</div>
