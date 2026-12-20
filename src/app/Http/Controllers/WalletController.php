<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Services\TransactionService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactions,
    ) {
    }

    /** Daftar dompet + form rekonsiliasi. */
    public function index(Request $request): View
    {
        $wallets = $request->user()->wallets()
            ->orderBy('is_archived')
            ->orderBy('name')
            ->get();

        return view('wallets.index', [
            'wallets' => $wallets,
        ]);
    }

    /** Simpan dompet baru (saldo awal langsung menjadi saldo berjalan). */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:cash,bank,ewallet,credit_card'],
            'initial_balance' => ['nullable', 'numeric', 'min:0'],
            'color' => ['nullable', 'string', 'max:10'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $initialCents = Money::toCents($data['initial_balance'] ?? 0);

        $request->user()->wallets()->create([
            'name' => $data['name'],
            'type' => $data['type'],
            'initial_balance' => Money::fromCents($initialCents),
            'balance' => Money::fromCents($initialCents), // saldo awal = saldo berjalan
            'color' => $data['color'] ?? null,
            'note' => $data['note'] ?? null,
        ]);

        return back()->with('status', 'Dompet berhasil ditambahkan.');
    }

    /** Update data dompet (saldo hanya diubah lewat transaksi/penyesuaian). */
    public function update(Request $request, Wallet $wallet): RedirectResponse
    {
        $this->authorizeWallet($request, $wallet);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:cash,bank,ewallet,credit_card'],
            'color' => ['nullable', 'string', 'max:10'],
            'note' => ['nullable', 'string', 'max:255'],
            'is_archived' => ['nullable', 'boolean'],
        ]);

        $wallet->update([
            'name' => $data['name'],
            'type' => $data['type'],
            'color' => $data['color'] ?? null,
            'note' => $data['note'] ?? null,
            'is_archived' => $request->boolean('is_archived'),
        ]);

        return back()->with('status', 'Dompet berhasil diperbarui.');
    }

    /**
     * Hapus dompet (soft delete).
     * Bila sudah punya riwayat transaksi → arsipkan (tidak dihapus) demi integritas.
     */
    public function destroy(Request $request, Wallet $wallet): RedirectResponse
    {
        $this->authorizeWallet($request, $wallet);

        if ($wallet->hasAnyTransactions()) {
            $wallet->update(['is_archived' => true]);

            return back()->with(
                'status',
                'Dompet punya riwayat transaksi sehingga diarsipkan (tidak dihapus).'
            );
        }

        $wallet->delete();

        return back()->with('status', 'Dompet berhasil dihapus.');
    }

    /** Rekonsiliasi: sinkronkan saldo aplikasi dengan saldo aktual. */
    public function reconcile(Request $request, Wallet $wallet): RedirectResponse
    {
        $this->authorizeWallet($request, $wallet);

        $data = $request->validate([
            'actual_balance' => ['required', 'numeric'],
        ]);

        $tx = $this->transactions->reconcile($wallet, $data['actual_balance']);

        if ($tx === null) {
            return back()->with('status', 'Saldo sudah sinkron, tidak ada selisih.');
        }

        $sign = Money::toCents($tx->amount) >= 0 ? '+' : '-';

        return back()->with(
            'status',
            "Penyesuaian {$sign} ".Money::format(abs(Money::toCents($tx->amount)))
            .' berhasil dicatat dan saldo diperbarui.'
        );
    }

    private function authorizeWallet(Request $request, Wallet $wallet): void
    {
        abort_unless($wallet->user_id === $request->user()->id, 403);
    }
}