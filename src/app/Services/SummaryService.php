<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Agregasi data untuk laporan:
 *  - Ringkasan tahunan (12 bulan): pemasukan, pengeluaran, net cashflow.
 *  - Ringkasan satu bulan: total pemasukan/pengeluaran.
 *  - Progress anggaran per kategori per bulan.
 */
class SummaryService
{
    /**
     * Ringkasan 12 bulan untuk satu tahun (optimasi: 1 query agregasi).
     *
     * @return array<int, array{
     *     month: int,
     *     income: int,
     *     expense: int,
     *     net: int,
     *     has_data: bool,
     * }>
     */
    public function yearly(User $user, int $year): array
    {
        $rows = DB::table('transactions')
            ->selectRaw("DATE_FORMAT(transaction_date, '%m') AS month, "
                ."COALESCE(SUM(CASE WHEN type = 'income'  THEN amount ELSE 0 END), 0) AS income, "
                .'COALESCE(SUM(CASE WHEN type = \'expense\' THEN amount ELSE 0 END), 0) AS expense, '
                .'COUNT(*) AS tx_count')
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->whereBetween('transaction_date', ["{$year}-01-01", "{$year}-12-31"])
            ->groupByRaw("DATE_FORMAT(transaction_date, '%m')")
            ->pluck('income', 'month');

        $result = [];
        for ($month = 1; $month <= 12; $month++) {
            $key = str_pad((string) $month, 2, '0', STR_PAD_LEFT);
            $row = $rows[$key] ?? null;

            if ($row === null) {
                $result[] = [
                    'month' => $month,
                    'income' => 0,
                    'expense' => 0,
                    'net' => 0,
                    'has_data' => false,
                ];
                continue;
            }

            $incomeCents = Money::toCents($row->income);
            $expenseCents = Money::toCents($row->expense);
            $txCount = (int) $row->tx_count;

            $result[] = [
                'month' => $month,
                'income' => $incomeCents,
                'expense' => $expenseCents,
                'net' => $incomeCents - $expenseCents,
                'has_data' => $txCount > 0,
            ];
        }

        return $result;
    }

    /**
     * Total pemasukan & pengeluaran satu bulan (dipakai halaman detail bulan).
     *
     * @return array{income: int, expense: int, net: int, tx_count: int}
     */
    public function monthly(User $user, int $year, int $month): array
    {
        [$start, $end] = $this->monthRange($year, $month);

        $row = DB::table('transactions')
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income'  THEN amount ELSE 0 END), 0) AS income, "
                .'COALESCE(SUM(CASE WHEN type = \'expense\' THEN amount ELSE 0 END), 0) AS expense, '
                .'COUNT(*) AS tx_count')
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->whereBetween('transaction_date', [$start, $end])
            ->first();

        $incomeCents = Money::toCents($row->income);
        $expenseCents = Money::toCents($row->expense);

        return [
            'income' => $incomeCents,
            'expense' => $expenseCents,
            'net' => $incomeCents - $expenseCents,
            'tx_count' => (int) $row->tx_count,
        ];
    }

    /**
     * Progress anggaran per kategori untuk satu periode (budget vs pemakaian).
     *
     * @return array<int, array{
     *     budget: \App\Models\Budget|null,
     *     category: \App\Models\Category|null,
     *     spent: int,
     *     percent: float,
     * }>  key = category_id
     */
    public function monthlyBudgets(User $user, string $period): array
    {
        [$year, $month] = array_map('intval', explode('-', $period));
        [$start, $end] = $this->monthRange($year, $month);

        // Batas anggaran bulan tsb (+ kategori)
        $budgets = Budget::with('category')
            ->where('user_id', $user->id)
            ->where('period', $period)
            ->get();

        // Pemakaian (spent) per kategori pada bulan tsb
        $spentMap = DB::table('transactions')
            ->selectRaw('category_id, COALESCE(SUM(amount), 0) AS spent')
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->where('type', 'expense')
            ->whereNotNull('category_id')
            ->whereBetween('transaction_date', [$start, $end])
            ->groupBy('category_id')
            ->pluck('spent', 'category_id');

        $result = [];
        foreach ($budgets as $budget) {
            $limitCents = Money::toCents($budget->limit_amount);
            $spentCents = Money::toCents($spentMap[$budget->category_id] ?? 0);

            $percent = $limitCents > 0
                ? round(($spentCents / $limitCents) * 100, 1)
                : 0.0;

            $result[$budget->category_id] = [
                'budget' => $budget,
                'category' => $budget->category,
                'spent' => $spentCents,
                'limit' => $limitCents,
                'percent' => $percent,
            ];
        }

        return $result;
    }

    /** Daftar tahun yang pernah punya transaksi (untuk year selector). */
    public function availableYears(User $user, int $currentYear): array
    {
        $years = DB::table('transactions')
            ->selectRaw('YEAR(transaction_date) AS year')
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($y) => (int) $y)
            ->all();

        $all = collect($years)->push($currentYear)->unique()->sortDesc()->values();

        return $all->all();
    }

    /** Batas awal-akhir sebuah bulan. */
    public function monthRange(int $year, int $month): array
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();

        return [$start->toDateString(), $end->toDateString()];
    }
}