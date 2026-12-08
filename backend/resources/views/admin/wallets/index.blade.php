@extends('admin.layouts.app')

@section('title', 'Portefeuilles')

@section('content')
    <header class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl font-black tracking-tight sm:text-4xl">Portefeuilles</h1>
        <a href="{{ route('admin.users.index') }}" class="rounded-xl bg-amber-400 px-4 py-2.5 text-sm font-bold">Choisir un utilisateur</a>
    </header>
    <form method="GET" action="{{ route('admin.wallets.index') }}" class="mt-6 flex max-w-xl gap-2">
        <input name="q" type="search" value="{{ $search }}" aria-label="Rechercher un portefeuille" placeholder="Nom, e-mail ou téléphone du titulaire" class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
        <button class="rounded-xl bg-slate-950 px-4 text-sm font-bold text-white">Chercher</button>
    </form>

    <div class="mt-6 divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white">
        @forelse ($wallets as $wallet)
            <article class="flex flex-wrap items-center justify-between gap-3 p-4">
                <div>
                    <a href="{{ route('admin.wallets.edit', $wallet) }}" class="font-bold underline">{{ $wallet->user->name ?? 'Utilisateur #' . $wallet->user_id }}</a>
                    <p class="text-sm text-slate-600">Portefeuille #{{ $wallet->id }} @if ($wallet->user->email) · {{ $wallet->user->email }} @endif</p>
                </div>
                <span class="rounded-full bg-amber-100 px-3 py-1 text-sm font-bold text-amber-900">{{ \App\Support\Price::format($wallet->balance_xof) }}</span>
            </article>
        @empty
            <p class="p-6 text-sm text-slate-600">Aucun portefeuille trouvé.</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $wallets->links() }}</div>
@endsection
