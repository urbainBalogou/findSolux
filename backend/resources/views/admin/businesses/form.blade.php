@extends('admin.layouts.app')

@section('title', $business->exists ? 'Gérer la fiche du garage' : 'Ajouter un garage')

@section('content')
    @php
        $vehicleIds = old('vehicle_type_ids', $business->exists ? $business->vehicleTypes->modelKeys() : []);
        $inputClass = 'min-w-0 rounded-lg border border-slate-300 bg-white p-2.5 font-normal';
    @endphp

    <a href="{{ route('admin.businesses.index') }}" class="text-sm font-semibold underline">Tous les garages</a>
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black">{{ $business->exists ? $business->name : 'Ajouter un garage' }}</h1>
            @if ($business->exists)
                <div class="mt-2 flex flex-wrap gap-4 text-sm text-slate-600">
                    <a class="underline" href="{{ route('admin.users.edit', $business->owner) }}">Propriétaire · {{ $business->owner->name ?? $business->owner->email ?? '#' . $business->owner_user_id }}</a>
                    @if ($business->owner->wallet)
                        <a class="underline" href="{{ route('admin.wallets.edit', $business->owner->wallet) }}">Portefeuille</a>
                    @endif
                    @if ($business->isVisible())
                        <a class="underline" href="{{ route('garages.show', $business->slug) }}">Voir la fiche publique</a>
                    @endif
                </div>
            @endif
        </div>
        @if ($business->exists)
            <nav aria-label="Sections de la fiche" class="flex flex-wrap gap-4 text-sm font-semibold">
                <a class="underline" href="#horaires">Horaires</a>
                <a class="underline" href="#services">Services</a>
                <a class="underline" href="#photos">Photos</a>
            </nav>
        @endif
    </header>

    <form method="POST" action="{{ $business->exists ? route('admin.businesses.update', $business) : route('admin.businesses.store') }}" class="mt-6 grid gap-5 rounded-2xl border border-slate-200 bg-white p-5 sm:grid-cols-2">
        @csrf
        @if ($business->exists)
            @method('PUT')
        @else
            <label class="grid gap-1.5 text-sm font-semibold">
                Identifiant du propriétaire
                <input name="owner_user_id" type="number" min="1" required value="{{ old('owner_user_id', $owner?->id) }}" class="{{ $inputClass }}">
                <span class="font-normal text-slate-600"><a class="underline" href="{{ route('admin.users.index') }}">Retrouver l’identifiant dans les utilisateurs</a>@if ($owner) · {{ $owner->name ?? $owner->email }} @endif</span>
            </label>
        @endif

        <label class="grid content-start gap-1.5 text-sm font-semibold">
            Métier
            @if ($business->exists)
                <span class="rounded-lg bg-slate-100 p-2.5 font-normal">{{ $business->trade->name }}</span>
            @else
                <select name="trade_id" required class="{{ $inputClass }}">
                    <option value="">Choisir un métier</option>
                    @foreach ($trades as $trade)
                        <option value="{{ $trade->id }}" @selected((int) old('trade_id') === $trade->id)>{{ $trade->name }}</option>
                    @endforeach
                </select>
            @endif
        </label>
        @foreach ([
            'name' => ['Nom du garage', 'text', 120, true],
            'phone' => ['Téléphone', 'tel', 30, true],
            'whatsapp_phone' => ['WhatsApp', 'tel', 30, false],
            'landmark' => ['Point de repère', 'text', 255, false],
        ] as $field => [$label, $type, $limit, $required])
            <label class="grid gap-1.5 text-sm font-semibold">
                {{ $label }}
                <input name="{{ $field }}" type="{{ $type }}" maxlength="{{ $limit }}" @required($required) value="{{ old($field, $business->{$field}) }}" class="{{ $inputClass }}">
            </label>
        @endforeach

        <label class="grid gap-1.5 text-sm font-semibold">
            Quartier
            <select name="district_id" required class="{{ $inputClass }}">
                <option value="">Choisir un quartier</option>
                @foreach ($districts as $district)
                    <option value="{{ $district->id }}" @selected((int) old('district_id', $business->district_id) === $district->id)>{{ $district->name }} · {{ $district->city->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="grid gap-1.5 text-sm font-semibold">
            Publication
            <select name="status" class="{{ $inputClass }}">
                <option value="published" @selected(old('status', $business->status?->value ?? 'published') === 'published')>Publié, selon l’adhésion</option>
                <option value="suspended" @selected(old('status', $business->status?->value) === 'suspended')>Retiré de l’annuaire</option>
            </select>
        </label>
        @foreach (['latitude' => 'Latitude', 'longitude' => 'Longitude'] as $field => $label)
            <label class="grid gap-1.5 text-sm font-semibold">
                {{ $label }}
                <input name="{{ $field }}" type="number" step="any" required value="{{ old($field, $business->{$field}) }}" class="{{ $inputClass }}">
            </label>
        @endforeach
        <label class="grid gap-1.5 text-sm font-semibold sm:col-span-2">
            Description
            <textarea name="description" rows="3" maxlength="1000" class="{{ $inputClass }}">{{ old('description', $business->description) }}</textarea>
        </label>

        <fieldset class="flex flex-wrap gap-3 sm:col-span-2">
            <legend class="mb-2 text-sm font-semibold">Véhicules pris en charge</legend>
            @foreach ($vehicleTypes as $vehicle)
                <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm">
                    <input name="vehicle_type_ids[]" type="checkbox" value="{{ $vehicle->id }}" @checked(in_array($vehicle->id, (array) $vehicleIds))>
                    {{ $vehicle->name }}
                </label>
            @endforeach
        </fieldset>
        @unless ($business->exists)
            <label class="grid gap-1.5 text-sm font-semibold sm:col-span-2">
                Services du métier
                <select name="service_ids[]" multiple required size="6" class="{{ $inputClass }}">
                    @foreach ($services->groupBy('trade_id') as $tradeServices)
                        <optgroup label="{{ $tradeServices->first()->trade->name }}">
                            @foreach ($tradeServices as $service)
                                <option value="{{ $service->id }}" @selected(in_array($service->id, (array) old('service_ids', [])))>{{ $service->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </label>
        @endunless
        <div class="flex flex-wrap items-center gap-4">
            @foreach (['is_mobile' => 'Intervient sur place', 'is_24_7' => 'Disponible 24 h/24'] as $field => $label)
                <label class="inline-flex items-center gap-2 text-sm font-semibold">
                    <input type="hidden" name="{{ $field }}" value="0">
                    <input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $business->{$field}))>
                    {{ $label }}
                </label>
            @endforeach
        </div>
        <label class="grid gap-1.5 text-sm font-semibold">
            Rayon d’intervention en km
            <input name="service_radius_km" type="number" min="1" max="50" value="{{ old('service_radius_km', $business->service_radius_km) }}" class="{{ $inputClass }}">
        </label>
        <button class="justify-self-start rounded-xl bg-amber-400 px-4 py-2.5 text-sm font-bold">{{ $business->exists ? 'Enregistrer la fiche' : 'Créer le garage' }}</button>
    </form>

    @if ($business->exists)
        @include('admin.businesses.profile')

        @if ($business->status === \App\Enums\BusinessStatus::Published)
            <form method="POST" action="{{ route('admin.businesses.destroy', $business) }}" class="mt-6" onsubmit="return confirm('Retirer ce garage de l’annuaire ?')">
                @csrf
                @method('DELETE')
                <button class="rounded-xl border border-red-200 px-4 py-2 text-sm font-bold text-red-700">Retirer de l’annuaire</button>
            </form>
        @endif
    @endif
@endsection
