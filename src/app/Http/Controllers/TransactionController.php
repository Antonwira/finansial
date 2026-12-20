<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactions,
    ) {
    }

    /**
     * Simpan transaksi pemasukan / pengeluaran / transfer.
     * Biaya admin (opsional) diproses otomatis oleh service.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $this->transactions->store($data);

        return redirect($this->backTo($request, $data))
            ->with('status', 'Transaksi berhasil disimpan.');
    }

    /** Form edit transaksi. */
    public function edit(Request $request, Transaction $transaction): View
    {
        $this->authorizeTransaction($request, $transaction);

        $user = $request->user();

        return view('transactions.edit', [
            'transaction' => $transaction,
            'wallets' => $user->wallets()->orderBy('is_archived')->orderBy('name')->get(),
            'expenseCategories' => $user->categories()->where('type', 'expense')->orderBy('name')->get(),
            'incomeCategories' => $user->categories()->where('type', 'income')->orderBy('name')->get(),
        ]);
    }

    /** Update transaksi: revert saldo lama, terapkan efek baru. */
    public function update(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorizeTransaction($request, $transaction);

        $data = $this->validated($request);

        $this->transactions->update($transaction, $data);

        return redirect($this->backTo($request, $data))
            ->with('status', 'Transaksi berhasil diperbarui.');
    }

    /**
     * Soft delete + revert saldo otomatis (induk & biaya admin ikut dikembalikan).
     */
    public function destroy(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorizeTransaction($request, $transaction);

        $this->transactions->softDelete($transaction);

        return back()->with('status', 'Transaksi dihapus dan saldo dikembalikan.');
    }

    /** Pulihkan transaksi yang di-soft-delete. */
    public function restore(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorizeTransaction($request, $transaction);

        $this->transactions->restore($transaction);

        return back()->with('status', 'Transaksi dipulihkan dan saldo diterapkan kembali.');
    }

    // =================================================================
    //  INTERNAL
    // =================================================================

    /**
     * Validasi bersama untuk store & update.
     * amount adjustment boleh negatif (hasil rekonsiliasi), selain itu min 0.
     */
    private function validated(Request $request): array
    {
        $rules = [
            'type' => ['required', 'in:income,expense,transfer'],
            'wallet_id' => ['required', 'integer', 'exists:wallets,id'],
            'to_wallet_id' => ['nullable', 'integer', 'exists:wallets,id', 'different:wallet_id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'admin_fee' => ['nullable', 'numeric', 'min:0'],
            'fee_wallet_id' => ['nullable', 'integer', 'exists:wallets,id'],
            'transaction_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ];

        if ($request->input('type') === 'transfer') {
            $rules['to_wallet_id'][] = 'required';
        } else {
            $rules['category_id'][] = 'required';
        }

        $data = $request->validate($rules);

        // Keamanan: semua sumber daya milik user yang sedang login
        abort_unless(
            Wallet::where('id', $data['wallet_id'])->where('user_id', $request->user()->id)->exists(),
            403
        );
        if (! empty($data['to_wallet_id'])) {
            abort_unless(
                Wallet::where('id', $data['to_wallet_id'])->where('user_id', $request->user()->id)->exists(),
                403
            );
        }
        if (! empty($data['fee_wallet_id'])) {
            abort_unless(
                Wallet::where('id', $data['fee_wallet_id'])->where('user_id', $request->user()->id)->exists(),
                403
            );
        }

        $data['user_id'] = $request->user()->id;
        $data['admin_fee'] = $data['admin_fee'] ?? 0;

        return $data;
    }

    /** Kemana redirect setelah simpan/update (kembali ke halaman bulan). */
    private function backTo(Request $request, array $data): string
    {
        $date = $request->input('transaction_date', now()->toDateString());
        [$year, $month] = array_map('intval', explode('-', $date));

        return route('month.show', ['year' => $year, 'month' => $month]);
    }

    private function authorizeTransaction(Request $request, Transaction $transaction): void
    {
        abort_unless($transaction->user_id === $request->user()->id, 403);
    }
}