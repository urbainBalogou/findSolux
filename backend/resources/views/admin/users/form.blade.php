@extends('admin.layouts.app')

@section('title', $user->exists ? 'Modifier un utilisateur' : 'Ajouter un utilisateur')

@section('content')
    <a href="{{ route('admin.users.index') }}" class="text-sm font-semibold underline">Tous les utilisateurs</a>
    <h1 class="mt-3 text-3xl font-black">{{ $user->exists ? ($user->name ?? 'Utilisateur #' . $user->id) : 'Ajouter un utilisateur' }}</h1>

    @if ($user->exists)
        <p class="mt-2 text-sm text-slate-600">#{{ $user->id }} · {{ $user->email ?? $user->username ?? '—' }} @if ($user->disabled_at) · Compte désactivé @endif</p>
    @endif

    <div class="mt-6 grid max-w-4xl gap-5 lg:grid-cols-2">
        <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5">
            @csrf
            @if ($user->exists)
                @method('PUT')
            @endif
            <label class="grid gap-1.5 text-sm font-semibold">
                Nom
                <input name="name" required maxlength="100" value="{{ old('name', $user->name) }}" class="rounded-lg border border-slate-300 p-2.5 font-normal">
            </label>
            @unless ($user->exists)
                <label class="grid gap-1.5 text-sm font-semibold">
                    Adresse Gmail ou Google Workspace
                    <input name="email" type="email" required maxlength="255" value="{{ old('email') }}" class="rounded-lg border border-slate-300 p-2.5 font-normal">
                    <span class="font-normal text-slate-600">Le compte sera associé lors de sa première connexion Google avec cette adresse.</span>
                </label>
            @endunless
            <label class="grid gap-1.5 text-sm font-semibold">
                Téléphone mobile
                <input name="phone" type="tel" maxlength="30" value="{{ old('phone', $user->phone) }}" class="rounded-lg border border-slate-300 p-2.5 font-normal">
            </label>
            <button class="justify-self-start rounded-xl bg-amber-400 px-4 py-2.5 text-sm font-bold">{{ $user->exists ? 'Enregistrer' : 'Préparer le compte' }}</button>
        </form>

        @if ($user->exists)
            <section class="flex flex-col items-start gap-4 rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-bold">Compte et accès</h2>
                @if ($garage = $user->business ?? $user->teamBusiness)
                    <a href="{{ route('admin.businesses.edit', $garage) }}" class="text-sm font-semibold underline">{{ $garage->name }}</a>
                @elseif (!$user->disabled_at)
                    <a href="{{ route('admin.businesses.create', ['owner' => $user->id]) }}" class="text-sm font-semibold underline">Créer un garage pour ce compte</a>
                @endif
                @unless ($user->isTeamMember())
                    @if ($user->wallet)
                        <a href="{{ route('admin.wallets.edit', $user->wallet) }}" class="text-sm font-semibold underline">Gérer le portefeuille</a>
                    @else
                        <form method="POST" action="{{ route('admin.wallets.store') }}">
                            @csrf
                            <input type="hidden" name="user_id" value="{{ $user->id }}">
                            <button class="text-sm font-semibold underline">Créer un portefeuille</button>
                        </form>
                    @endif
                @endunless
                <form method="POST" action="{{ route($user->disabled_at ? 'admin.users.restore' : 'admin.users.destroy', $user) }}" @unless ($user->disabled_at) onsubmit="return confirm('Désactiver ce compte et fermer ses sessions ?')" @endunless>
                    @csrf
                    @method($user->disabled_at ? 'PATCH' : 'DELETE')
                    <button class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-bold">{{ $user->disabled_at ? 'Réactiver le compte' : 'Désactiver le compte' }}</button>
                </form>
            </section>
        @endif
    </div>
@endsection
