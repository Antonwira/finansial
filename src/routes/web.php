<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MonthController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

// ============================================================
//  AUTH (guest)
// ============================================================
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login']);

    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register']);
});

// ============================================================
//  AREA LOGIN (auth)
// ============================================================
Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    // Beranda -> dashboard tahun berjalan
    Route::redirect('/', '/dashboard');

    // Tampilan Utama (Level Tahun): year selector + 12 kartu bulan
    Route::get('dashboard/{year?}', [DashboardController::class, 'index'])
        ->where('year', '\d{4}')
        ->name('dashboard');

    // Tampilan Rincian (Level Bulan)
    Route::get('month/{year}/{month}', [MonthController::class, 'show'])
        ->where(['year' => '\d{4}', 'month' => '\d{1,2}'])
        ->name('month.show');

    // Dompet: CRUD + rekonsiliasi saldo
    Route::resource('wallets', WalletController::class)->except(['show']);
    Route::post('wallets/{wallet}/reconcile', [WalletController::class, 'reconcile'])
        ->name('wallets.reconcile');

    // Kategori: CRUD (Biaya Admin dilindungi)
    Route::resource('categories', CategoryController::class)->except(['show']);

    // Transaksi: simpan, edit, soft delete, restore
    Route::post('transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('transactions/{transaction}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
    Route::post('transactions/{transaction}/restore', [TransactionController::class, 'restore'])
        ->withTrashed()
        ->name('transactions.restore');

    // Anggaran per kategori per bulan
    Route::post('budgets', [BudgetController::class, 'store'])->name('budgets.store');
    Route::delete('budgets/{budget}', [BudgetController::class, 'destroy'])->name('budgets.destroy');

    // ============ JSON API (untuk antarmuka dinamis di Tahap 3) ============
    Route::prefix('api')->group(function () {
        Route::get('summary/{year}', [DashboardController::class, 'summaryJson'])
            ->where('year', '\d{4}')
            ->name('api.summary');
        Route::get('month/{year}/{month}/budgets', [MonthController::class, 'budgetsJson'])
            ->where(['year' => '\d{4}', 'month' => '\d{1,2}'])
            ->name('api.month.budgets');
    });
});