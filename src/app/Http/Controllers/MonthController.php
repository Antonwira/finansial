<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\SummaryService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonthController extends Controller
{
    public function __construct(
        private readonly SummaryService $summary,
    ) {
    }

    /**
     * Tampilan Rincian (Level Bulan):
     * progress bar anggaran + daftar transaksi harian (bisa difilter).
     */
    public function show(Request $request, int $year, int $month): View
    {
        abort_if($month < 1 || $month > 12, 404);

        $user = $request->user();
        [$start, $end] = $this->summary->monthRange($year, $month);
        $period = sprintf('%04d-%02d', $year, $month);

        $wallets = $user->wallets()
            ->orderBy('is_archived')->orderBy('name')
            ->get();

        $categories = $user->categories()
            ->orderBy('is_system', 'desc')->orderBy('name')
            ->get();

        $query = Transaction::with(['wallet', 'toWallet', 'category', 'feeChildren', 'parent'])
            ->where('user_id', $user->id)
            ->whereBetween('transaction_date', [$start, $end]);

        // Filter berdasarkan dompet (transfer ikut jika salah satu sisinya dompet tsb)
        if ($walletId = (int) $request->query('wallet_id')) {
            $query->where(function ($q) use ($walletId) {
                $q->where('wallet_id', $walletId)
                  ->orWhere('to_wallet_id', $walletId)
                  ->orWhere('fee_wallet_id', $walletId);
            });
        }

        if ($categoryId = (int) $request->query('category_id')) {
            $query->where('category_id', $categoryId);
        }

        $transactions = $query
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $totals = $this->summary->monthly($user, $year, $month);
        $budgets = $this->summary->monthlyBudgets($user, $period);
        $expenseCategories = $categories->where('type', 'expense');
        $incomeCategories = $categories->where('type', 'income');

        return view('month.show', compact(
            'year', 'month', 'period', 'start', 'end',
            'wallets', 'categories', 'transactions', 'totals', 'budgets',
            'expenseCategories', 'incomeCategories',
        ));
    }

    /** Endpoint JSON progress anggaran bulan (dipakai antarmuka dinamis). */
    public function budgetsJson(Request $request, int $year, int $month): JsonResponse
    {
        $period = sprintf('%04d-%02d', $year, $month);
        $budgets = $this->summary->monthlyBudgets($request->user(), $period);

        return response()->json([
            'period' => $period,
            'budgets' => collect($budgets)->values()->map(fn ($b) => [
                'category' => $b['category']?->name,
                'spent' => Money::format($b['spent']),
                'limit' => Money::format($b['limit']),
                'percent' => $b['percent'],
            ]),
        ]);
    }
}