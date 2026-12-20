<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Inti logika keuangan aplikasi.
 *
 * Prinsip:
 * - Setiap mutasi saldo dijalankan DALAM SATU transaksi database (rollback otomatis
 *   bila gagal di tengah jalan).
 * - Setiap baris transaksi punya efek saldo yang dapat "diterapkan" (+1) atau
 *   "dibalik" (-1). Soft delete = balik efek; restore = terapkan kembali.
 * - Biaya admin (admin_fee > 0) otomatis membuat baris expense terpisah di kategori
 *   "Biaya Admin" dengan parent_id = transaksi induk.
 */
class TransactionService
{
    /**
     * Buat transaksi baru (income / expense / transfer / adjustment) + baris fee.
     */
    public function store(array $data): Transaction
    {
        return DB::transaction(function () use ($data) {
            $tx = Transaction::create($this->normalize($data));
            $this->applyEffect($tx, +1);
            $this->createFeeRowIfNeeded($tx);

            return $tx;
        });
    }

    /**
     * Update transaksi: balik efek lama, lalu terapkan efek baru (atomik).
     */
    public function update(Transaction $tx, array $data): Transaction
    {
        return DB::transaction(function () use ($tx, $data) {
            $tx = Transaction::whereKey($tx->id)->lockForUpdate()->firstOrFail();

            // 1) Balik efek baris induk + seluruh baris fee lama
            $this->revertEffects($tx);

            // 2) Hapus permanen baris fee lama
            $tx->feeChildren()->forceDelete();

            // 3) Simpan data baru, terapkan efek, buat fee baru bila perlu
            $tx->fill($this->normalize($data))->save();
            $this->applyEffect($tx, +1);
            $this->createFeeRowIfNeeded($tx);

            return $tx->fresh();
        });
    }

    /**
     * Soft delete: revert saldo otomatis (induk + baris fee) lalu tandai deleted_at.
     */
    public function softDelete(Transaction $tx): void
    {
        DB::transaction(function () use ($tx) {
            $tx = Transaction::whereKey($tx->id)->lockForUpdate()->firstOrFail();
            $this->revertEffects($tx);

            $tx->feeChildren()->get()->each->delete(); // soft delete baris fee
            $tx->delete();                             // soft delete induk
        });
    }

    /**
     * Restore: pulihkan baris (induk + fee) lalu terapkan ulang efek saldo.
     */
    public function restore(Transaction $tx): void
    {
        DB::transaction(function () use ($tx) {
            $tx = Transaction::withTrashed()->whereKey($tx->id)->lockForUpdate()->firstOrFail();

            $tx->feeChildren()->withTrashed()->get()->each->restore();
            $tx->restore();
            $this->applyEffects($tx);
        });
    }

    /**
     * Rekonsiliasi saldo (Balance Adjustment).
     * Membuat transaksi adjustment sebesar SELISIH agar saldo aplikasi
     * sinkron dengan saldo aktual yang diinput user (mis. dari m-banking).
     *
     * @return Transaction|null null bila tidak ada selisih
     */
    public function reconcile(Wallet $wallet, float|int|string $actualBalance): ?Transaction
    {
        return DB::transaction(function () use ($wallet, $actualBalance) {
            $wallet = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();

            $diffCents = Money::toCents($actualBalance) - Money::toCents($wallet->balance);
            if ($diffCents === 0) {
                return null;
            }

            $tx = Transaction::create([
                'user_id' => $wallet->user_id,
                'type' => 'adjustment',
                'wallet_id' => $wallet->id,
                'amount' => Money::fromCents($diffCents), // bertanda (+/-)
                'admin_fee' => '0.00',
                'transaction_date' => now()->toDateString(),
                'note' => 'Penyesuaian saldo (rekonsiliasi)',
            ]);

            $this->applyEffect($tx, +1);

            return $tx;
        });
    }

    // =================================================================
    //  INTERNAL
    // =================================================================

    /** Normalisasi nilai sebelum disimpan (konversi ke decimal string). */
    private function normalize(array $data): array
    {
        $data['amount'] = Money::fromCents(Money::toCents($data['amount'] ?? 0));
        $data['admin_fee'] = Money::fromCents(Money::toCents($data['admin_fee'] ?? 0));
        $data['transaction_date'] = $data['transaction_date'] ?? now()->toDateString();

        $fee = Money::toCents($data['admin_fee']);
        if ($fee > 0 && empty($data['fee_wallet_id'])) {
            // Biaya admin default memotong dompet utama transaksi
            $data['fee_wallet_id'] = $data['wallet_id'] ?? null;
        }

        return $data;
    }

    /** Buat baris expense "Biaya Admin" bila admin_fee > 0. */
    private function createFeeRowIfNeeded(Transaction $tx): void
    {
        $feeCents = Money::toCents($tx->admin_fee);
        if ($feeCents <= 0) {
            return;
        }

        $feeWalletId = $tx->fee_wallet_id ?? $tx->wallet_id;
        $category = Category::getSystemCategory($tx->user_id, Category::ADMIN_FEE, 'expense');

        $child = Transaction::create([
            'user_id' => $tx->user_id,
            'parent_id' => $tx->id,
            'type' => 'expense',
            'wallet_id' => $feeWalletId,
            'category_id' => $category?->id,
            'amount' => Money::fromCents($feeCents),
            'admin_fee' => '0.00',
            'transaction_date' => $tx->transaction_date,
            'note' => 'Biaya admin'.($tx->note ? " — {$tx->note}" : ''),
        ]);

        $this->applyEffect($child, +1);
    }

    /** Terapkan efek saldo: induk + seluruh baris fee miliknya. */
    private function applyEffects(Transaction $tx): void
    {
        $this->feeChildrenOf($tx)->each(fn (Transaction $child) => $this->applyEffect($child, +1));
        $this->applyEffect($tx, +1);
    }

    /** Balik efek saldo: induk + seluruh baris fee miliknya. */
    private function revertEffects(Transaction $tx): void
    {
        $this->feeChildrenOf($tx)->each(fn (Transaction $child) => $this->applyEffect($child, -1));
        $this->applyEffect($tx, -1);
    }

    private function feeChildrenOf(Transaction $tx): \Illuminate\Support\Collection
    {
        return $tx->feeChildren()->get();
    }

    /**
     * Terapkan / balik efek saldo SATU baris.
     *
     * @param  int  $dir  +1 = terapkan (aplikasikan), -1 = balik (revert)
     */
    private function applyEffect(Transaction $tx, int $dir): void
    {
        $deltaCents = Money::toCents($tx->amount) * $dir;

        switch ($tx->type) {
            case 'income':
                // Pemasukan: saldo dompet bertambah sebesar amount (+/- pada revert)
                $this->adjustWallet($tx->wallet_id, $deltaCents);
                break;

            case 'expense':
                // Pengeluaran: saldo dompet berkurang sebesar amount
                $this->adjustWallet($tx->wallet_id, -$deltaCents);
                break;

            case 'transfer':
                // Asal berkurang, tujuan bertambah
                $this->adjustWallet($tx->wallet_id, -$deltaCents);
                $this->adjustWallet($tx->to_wallet_id, $deltaCents);
                break;

            case 'adjustment':
                // amount sudah bertanda; revert = membalik tandanya
                $this->adjustWallet($tx->wallet_id, $deltaCents);
                break;
        }
    }

    private function adjustWallet(?int $walletId, int $deltaCents): void
    {
        $wallet = Wallet::whereKey($walletId)->lockForUpdate()->firstOrFail();
        $newBalance = Money::toCents($wallet->balance) + $deltaCents;
        $wallet->update(['balance' => Money::fromCents($newBalance)]);
    }
}