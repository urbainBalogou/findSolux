<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Wallets\WalletService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $wallets = Wallet::query()->with('user:id,name,email,phone')
            ->when($search !== '', fn (Builder $query) => $query->whereHas(
                'user',
                fn (Builder $user) => $user->whereLike('name', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%")
                    ->orWhereLike('phone', "%{$search}%"),
            ))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.wallets.index', compact('wallets', 'search'));
    }

    public function store(Request $request, WalletService $wallets): RedirectResponse
    {
        $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('team_business_id')],
        ]);
        $wallet = $wallets->walletFor(User::findOrFail($request->integer('user_id')));

        return redirect()->route('admin.wallets.edit', $wallet);
    }

    public function edit(Wallet $wallet): View
    {
        return view('admin.wallets.edit', [
            'wallet' => $wallet->load('user:id,name,email,phone')->loadCount('entries', 'topUps'),
            'entries' => $wallet->entries()->with('adjustedBy:id,name')->latest('id')->paginate(20, pageName: 'mouvements')->withQueryString(),
            'topUps' => $wallet->topUps()->latest('id')->paginate(10, pageName: 'recharges')->withQueryString(),
            'adjustmentId' => Str::uuid()->toString(),
        ]);
    }

    public function update(Request $request, Wallet $wallet): RedirectResponse
    {
        $data = $request->validate(['admin_note' => ['present', 'nullable', 'string', 'max:2000']]);
        $wallet->forceFill($data)->save();

        return back()->with('success', 'Note interne enregistrée.');
    }

    public function adjust(Request $request, Wallet $wallet, WalletService $wallets): RedirectResponse
    {
        $data = $request->validate([
            'balance_xof' => ['required', 'integer', 'min:0'],
            'expected_balance_xof' => ['required', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'max:255'],
            'adjustment_id' => ['required', 'uuid'],
        ]);
        $wallets->adjust($wallet, $request->user('admin'), (int) $data['expected_balance_xof'], (int) $data['balance_xof'], $data['reason'], $data['adjustment_id']);

        return redirect()->route('admin.wallets.edit', $wallet)->with('success', 'Solde enregistré.');
    }

    public function destroy(Wallet $wallet, WalletService $wallets): RedirectResponse
    {
        $wallets->discardUnused($wallet);

        return redirect()->route('admin.wallets.index')->with('success', 'Portefeuille supprimé.');
    }
}
