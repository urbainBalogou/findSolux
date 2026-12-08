@php
    $hours = array_values((array) old('opening_hours', $business->openingHours->map(fn ($range) => [
        'day' => $range->day_of_week,
        'opens_at' => substr($range->opens_at, 0, 5),
        'closes_at' => substr($range->closes_at, 0, 5),
    ])->all()));
    $items = array_values((array) old('services', $business->services->toArray()));
@endphp

<form id="horaires" method="POST" action="{{ route('admin.businesses.hours', $business) }}" data-repeatable data-next="{{ count($hours) }}" class="mt-6 scroll-mt-5 rounded-2xl border border-slate-200 bg-white p-5">
    @csrf
    @method('PUT')
    <h2 class="mb-4 text-xl font-bold">Horaires</h2>
    <div data-rows class="grid gap-3">
        @foreach ($hours as $index => $row)
            @include('admin.businesses.hour-row')
        @endforeach
    </div>
    <template>
        @include('admin.businesses.hour-row', ['index' => '__index__', 'row' => []])
    </template>
    <div class="mt-4 flex flex-wrap gap-3">
        <button type="button" data-add class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold">Ajouter une plage</button>
        <button class="rounded-xl bg-amber-400 px-4 py-2 text-sm font-bold">Enregistrer les horaires</button>
    </div>
</form>

<form id="services" method="POST" action="{{ route('admin.businesses.services', $business) }}" data-repeatable data-next="{{ count($items) }}" class="mt-6 scroll-mt-5 rounded-2xl border border-slate-200 bg-white p-5">
    @csrf
    @method('PUT')
    <h2 class="mb-4 text-xl font-bold">Services et tarifs</h2>
    <div data-rows class="grid gap-3">
        @foreach ($items as $index => $row)
            @include('admin.businesses.service-row')
        @endforeach
    </div>
    <template>
        @include('admin.businesses.service-row', ['index' => '__index__', 'row' => []])
    </template>
    <div class="mt-4 flex flex-wrap gap-3">
        <button type="button" data-add class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold">Ajouter un service</button>
        <button class="rounded-xl bg-amber-400 px-4 py-2 text-sm font-bold">Enregistrer les services</button>
    </div>
</form>

<section id="photos" class="mt-6 scroll-mt-5 rounded-2xl border border-slate-200 bg-white p-5">
    <h2 class="mb-4 text-xl font-bold">Photos</h2>
    <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($business->photos as $photo)
            <li class="overflow-hidden rounded-xl border border-slate-200">
                <img src="{{ $photo->thumbnailUrl() }}" alt="Photo du garage" class="h-36 w-full object-cover" loading="lazy">
                <div class="flex flex-wrap items-center justify-between gap-2 p-3 text-sm">
                    @if ($loop->first)
                        <span class="font-semibold">Photo principale</span>
                    @else
                        <form method="POST" action="{{ route('admin.businesses.photos.primary', [$business, $photo->id]) }}">
                            @csrf
                            @method('PATCH')
                            <button class="underline">Définir comme principale</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.businesses.photos.destroy', [$business, $photo->id]) }}" onsubmit="return confirm('Supprimer cette photo ?')">
                        @csrf
                        @method('DELETE')
                        <button class="font-semibold text-red-700 underline">Supprimer</button>
                    </form>
                </div>
            </li>
        @endforeach
    </ul>
    @if ($business->photos->count() < config('findsolux.photos.max_per_business'))
        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.businesses.photos.store', $business) }}" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <label class="grid gap-1.5 text-sm font-semibold">
                Ajouter une photo
                <input name="photo" type="file" accept="image/jpeg,image/png,image/webp" required class="max-w-full rounded-lg border border-slate-300 p-2 text-sm font-normal">
            </label>
            <button class="rounded-xl bg-amber-400 px-4 py-2 text-sm font-bold">Téléverser</button>
        </form>
    @endif
</section>

<script>
    document.querySelectorAll('[data-repeatable]').forEach(form => {
        const rows = form.querySelector('[data-rows]');
        const template = form.querySelector('template');
        let next = Number(form.dataset.next);

        form.querySelector('[data-add]').addEventListener('click', () => {
            const row = template.content.cloneNode(true);
            row.querySelectorAll('[name]').forEach(field => {
                field.name = field.name.replace('__index__', String(next));
            });
            rows.append(row);
            next += 1;
            rows.lastElementChild.querySelector('input, select').focus();
        });
        rows.addEventListener('click', event => {
            const button = event.target.closest('[data-remove]');
            if (button) {
                button.closest('[data-row]').remove();
                form.querySelector('[data-add]').focus();
            }
        });
    });
</script>
