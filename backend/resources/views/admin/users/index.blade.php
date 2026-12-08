@extends('admin.layouts.app')

@section('title', 'Utilisateurs')

@section('content')
    <header class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl font-black tracking-tight sm:text-4xl">Utilisateurs</h1>
        <a href="{{ route('admin.users.create') }}" class="rounded-xl bg-amber-400 px-4 py-2.5 text-sm font-bold">Ajouter un utilisateur</a>
    </header>

    <form method="GET" action="{{ route('admin.users.index') }}" class="mt-6 flex max-w-xl gap-2">
        <input name="q" type="search" value="{{ $search }}" aria-label="Rechercher un utilisateur" placeholder="Nom, e-mail, téléphone ou identifiant" class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
        <button class="rounded-xl bg-slate-950 px-4 text-sm font-bold text-white">Chercher</button>
    </form>

    <div class="mt-6 divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white">
        @forelse ($users as $user)
            <article class="flex flex-wrap items-center justify-between gap-3 p-4">
                <div class="min-w-0">
                    <a href="{{ route('admin.users.edit', $user) }}" class="font-bold underline">{{ $user->name ?? 'Sans nom' }}</a>
                    <p class="break-words text-sm text-slate-600">#{{ $user->id }} · {{ $user->email ?? $user->username ?? '—' }} @if ($user->phone) · {{ $user->phone }} @endif</p>
                    @if ($garage = $user->business ?? $user->teamBusiness)
                        <a href="{{ route('admin.businesses.edit', $garage) }}" class="text-sm text-slate-600 underline">{{ $garage->name }}</a>
                    @endif
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold">
                    {{ $user->disabled_at ? 'Désactivé' : ($user->invited_google_email ? 'En attente de connexion' : ($user->isTeamMember() ? 'Compte d’équipe' : 'Compte personnel')) }}
                </span>
            </article>
        @empty
            <p class="p-6 text-sm text-slate-600">Aucun utilisateur trouvé.</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $users->links() }}</div>
@endsection
