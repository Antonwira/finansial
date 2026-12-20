<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BudgetController extends Controller
{
    /**
     * Simpan / perbarui anggaran kategori per bulan (period = 'YYYY-MM').
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'period' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'limit_amount' => ['required', 'numeric', 'min:0'],
        ]);

        $user = $request->user();

        abort_unless(
            $user->categories()->whereKey($data['category_id'])->exists(),
            403
        );

        Budget::updateOrCreate(
            [
                'user_id' => $user->id,
                'category_id' => $data['category_id'],
                'period' => $data['period'],
            ],
            [
                'limit_amount' => Money::fromCents(Money::toCents($data['limit_amount'])),
            ]
        );

        return back()->with('status', 'Anggaran berhasil disimpan.');
    }

    /** Hapus anggaran bulanan sebuah kategori. */
    public function destroy(Request $request, Budget $budget): RedirectResponse
    {
        abort_unless($budget->user_id === $request->user()->id, 403);

        $budget->delete();

        return back()->with('status', 'Anggaran dihapus.');
    }
}