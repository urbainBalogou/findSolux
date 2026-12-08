<?php

namespace App\Services\Wallets;

use App\Enums\WalletEntryDirection;
use App\Enums\WalletEntryType;
use App\Models\Admin;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WalletService
{
    public function walletFor(User $user): Wallet
    {
        return $user->wallet()->firstOrCreate([], ['balance_xof' => 0]);
    }

    /** L'appelant conserve le verrou jusqu'à la fin de sa transaction. */
    public function lockFor(User $user): Wallet
    {
        User::query()->lockForUpdate()->findOrFail($user->id);

        return Wallet::query()->lockForUpdate()->findOrFail($this->walletFor($user)->id);
    }

    /**
     * Débite le portefeuille, sans découvert. La ligne du portefeuille est
     * verrouillée jusqu'à la fin de la transaction en cours : l'appelant
     * enregistre ce que le débit paie dans la même transaction.
     *
     * @return WalletEntry|null Null pour un montant nul (rien n'est débité).
     *
     * @throws InsufficientBalanceException
     */
    public function debit(
        User $user,
        int $amountXof,
        WalletEntryType $type,
        string $reference,
        string $description,
    ): ?WalletEntry {
        if ($amountXof <= 0) {
            return null;
        }

        return DB::transaction(function () use ($user, $amountXof, $type, $reference, $description): WalletEntry {
            $wallet = $this->lockFor($user);

            if ($wallet->balance_xof < $amountXof) {
                throw new InsufficientBalanceException($amountXof, $wallet->balance_xof);
            }

            $wallet->balance_xof -= $amountXof;
            $wallet->save();

            return $wallet->entries()->create([
                'type' => $type,
                'direction' => WalletEntryDirection::Debit,
                'amount_xof' => $amountXof,
                'balance_after_xof' => $wallet->balance_xof,
                'reference' => $reference,
                'description' => $description,
            ]);
        });
    }

    public function adjust(
        Wallet $wallet,
        Admin $admin,
        int $expectedBalance,
        int $targetBalance,
        string $reason,
        string $requestId,
    ): void {
        DB::transaction(function () use ($wallet, $admin, $expectedBalance, $targetBalance, $reason, $requestId): void {
            $locked = Wallet::query()->lockForUpdate()->findOrFail($wallet->id);
            $reference = "admin-adjustment:{$locked->id}:{$requestId}";

            if ($locked->entries()->where('reference', $reference)->exists()) {
                return;
            }
            if ($locked->balance_xof !== $expectedBalance) {
                throw ValidationException::withMessages([
                    'balance_xof' => 'Le solde a changé. Vérifiez le solde actuel avant de refaire l’ajustement.',
                ]);
            }
            if ($targetBalance === $expectedBalance) {
                return;
            }

            $difference = $targetBalance - $expectedBalance;
            $locked->update(['balance_xof' => $targetBalance]);
            $locked->entries()->create([
                'type' => WalletEntryType::Adjustment,
                'direction' => $difference > 0 ? WalletEntryDirection::Credit : WalletEntryDirection::Debit,
                'amount_xof' => abs($difference),
                'balance_after_xof' => $targetBalance,
                'reference' => $reference,
                'description' => $reason,
                'adjusted_by_admin_id' => $admin->id,
            ]);
        }, 3);
    }

    public function discardUnused(Wallet $wallet): void
    {
        DB::transaction(function () use ($wallet): void {
            User::query()->lockForUpdate()->findOrFail($wallet->user_id);
            $locked = Wallet::query()->lockForUpdate()->findOrFail($wallet->id);
            if ($locked->balance_xof !== 0 || $locked->entries()->exists() || $locked->topUps()->exists()) {
                throw ValidationException::withMessages([
                    'wallet' => 'Seul un portefeuille vide qui n’a jamais été utilisé peut être supprimé.',
                ]);
            }

            $locked->delete();
        }, 3);
    }

    /**
     * Solde actuel, sans créer de portefeuille.
     */
    public function balanceOf(User $user): int
    {
        return (int) ($user->wallet()->value('balance_xof') ?? 0);
    }
}
