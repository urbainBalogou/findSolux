@extends('admin.layouts.app')

@section('title', 'Portefeuille #' . $wallet->id)

@section('content')
    <a href="{{ route('admin.wallets.index') }}" class="text-sm font-semibold underline">Tous les portefeuilles</a>
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black">Portefeuille #{{ $wallet->id }}</h1>
            <a href="{{ route('admin.users.edit', $wallet->user) }}" class="mt-2 inline-block text-sm font-semibold underline">{{ $wallet->user->name ?? $wallet->user->email ?? 'Utilisateur #' . $wallet->user_id }}</a>
        </div>
        <p class="rounded-xl bg-amber-100 px-4 py-3 text-lg font-bold text-amber-900">{{ \App\Support\Price::format($wallet->balance_xof) }}</p>
    </header>

    <div class="mt-6 grid gap-5 lg:grid-cols-2">
        <form method="POST" action="{{ route('admin.wallets.adjust', $wallet) }}" class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5" onsubmit="return confirm('Enregistrer cet ajustement de solde ?')">
            @csrf
            <input type="hidden" name="expected_balance_xof" value="{{ $wallet->balance_xof }}">
            <input type="hidden" name="adjustment_id" value="{{ $adjustmentId }}">
            <h2 class="font-bold">Ajuster le solde</h2>
            <label class="grid gap-1.5 text-sm font-semibold">
                Nouveau solde en FCFA
                <input name="balance_xof" type="number" min="0" step="1" required value="{{ old('balance_xof', $wallet->balance_xof) }}" class="rounded-lg border border-slate-300 p-2.5 font-normal">
            </label>
            <label class="grid gap-1.5 text-sm font-semibold">
                Motif affiché dans l’historique du titulaire
                <input name="reason" maxlength="255" required value="{{ old('reason') }}" class="rounded-lg border border-slate-300 p-2.5 font-normal">
            </label>
            <button class="justify-self-start rounded-xl bg-amber-400 px-4 py-2.5 text-sm font-bold">Enregistrer l’ajustement</button>
        </form>

        <form method="POST" action="{{ route('admin.wallets.update', $wallet) }}" class="grid content-start gap-4 rounded-2xl border border-slate-200 bg-white p-5">
            @csrf
            @method('PUT')
            <label class="grid gap-1.5 text-sm font-semibold">
                Note interne
                <textarea name="admin_note" rows="5" maxlength="2000" class="rounded-lg border border-slate-300 p-2.5 font-normal">{{ old('admin_note', $wallet->admin_note) }}</textarea>
            </label>
            <button class="justify-self-start rounded-xl border border-slate-300 px-4 py-2 text-sm font-bold">Enregistrer la note</button>
        </form>
    </div>

    <section class="mt-7">
        <h2 class="mb-3 text-xl font-bold">Mouvements</h2>
        <div class="divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white">
            @forelse ($entries as $entry)
                <article class="flex flex-wrap justify-between gap-3 p-4">
                    <div>
                        <p class="font-semibold">{{ $entry->description }}</p>
                        <p class="break-all text-sm text-slate-600">{{ $entry->created_at->format('d/m/Y H:i') }} · {{ $entry->reference }} @if ($entry->adjustedBy) · {{ $entry->adjustedBy->name }} @endif</p>
                    </div>
                    <div class="text-right text-sm">
                        <p @class(['font-bold', 'text-emerald-700' => $entry->direction->value === 'credit'])>{{ $entry->direction->value === 'credit' ? '+' : '−' }}{{ \App\Support\Price::format($entry->amount_xof) }}</p>
                        <p class="text-slate-600">Solde après mouvement {{ \App\Support\Price::format($entry->balance_after_xof) }}</p>
                    </div>
                </article>
            @empty
                <p class="p-4 text-sm text-slate-600">Aucun mouvement.</p>
            @endforelse
        </div>
        <div class="mt-3">{{ $entries->links() }}</div>
    </section>

    <section class="mt-7">
        <h2 class="mb-3 text-xl font-bold">Recharges</h2>
        <div class="divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white">
            @forelse ($topUps as $topUp)
                <article class="flex flex-wrap justify-between gap-3 p-4 text-sm">
                    <div>
                        <p class="font-bold">{{ \App\Support\Price::format($topUp->amount_xof) }} · {{ match ($topUp->status->value) {
                            'pending' => 'En attente', 'succeeded' => 'Réussie', 'failed' => 'Échouée', 'cancelled' => 'Annulée', 'refunded' => 'Remboursée',
                        } }}</p>
                        <p class="text-slate-600">{{ $topUp->created_at->format('d/m/Y H:i') }} · {{ $topUp->payment_method->value }}</p>
                    </div>
                    <p class="text-slate-600">{{ $topUp->provider }} @if ($topUp->provider_transaction_id) · {{ $topUp->provider_transaction_id }} @endif</p>
                </article>
            @empty
                <p class="p-4 text-sm text-slate-600">Aucune recharge.</p>
            @endforelse
        </div>
        <div class="mt-3">{{ $topUps->links() }}</div>
    </section>

    @if ($wallet->balance_xof === 0 && $wallet->entries_count === 0 && $wallet->top_ups_count === 0)
        <form method="POST" action="{{ route('admin.wallets.destroy', $wallet) }}" class="mt-7" onsubmit="return confirm('Supprimer ce portefeuille vide ?')">
            @csrf
            @method('DELETE')
            <button class="rounded-xl border border-red-200 px-4 py-2 text-sm font-bold text-red-700">Supprimer le portefeuille vide</button>
        </form>
    @endif
@endsection
