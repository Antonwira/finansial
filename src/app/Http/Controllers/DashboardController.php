<?php

namespace App\Http\Controllers;

use App\Services\SummaryService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly SummaryService $summary,
    ) {
    }

    /**
     * Tampilan Utama (Level Tahun):
     * Year Selector + grid 12 kartu bulan (Januari–Desember).
     */
    public function index(Request $request, ?int $year = null): View
    {
        $user = $request->user();
        $currentYear = (int) now()->year;
        $year = $year ?: $currentYear;

        $months = $this->summary->yearly($user, $year);
        $dataYears = $this->summary->availableYears($user, $currentYear);

        // Pastikan selector selalu punya rentang (tahun berjalan hingga 5 tahun ke belakang)
        $years = collect(range($currentYear - 5, $currentYear))
            ->sortDesc()
            ->merge($dataYears)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return view('dashboard.index', [
            'year' => $year,
            'currentYear' => $currentYear,
            'years' => $years,
            'months' => $months,
            'totalBalance' => $user->totalBalance(),
            'totalIncome' => array_sum(array_column($months, 'income')),
            'totalExpense' => array_sum(array_column($months, 'expense')),
        ]);
    }

    /** Endpoint JSON ringkasan tahunan (dipakai antarmuka frontend dinamis). */
    public function summaryJson(Request $request, int $year): JsonResponse
    {
        $months = $this->summary->yearly($request->user(), $year);

        return response()->json([
            'year' => $year,
            'months' => collect($months)->map(fn ($m) => [
                'month' => $m['month'],
                'income' => Money::format($m['income']),
                'expense' => Money::format($m['expense']),
                'net' => Money::format($m['net'], true),
                'has_data' => $m['has_data'],
            ]),
        ]);
    }
}