<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ledger utama: income, expense, transfer, adjustment
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Baris "biaya admin" menunjuk ke transaksi induknya (self relation)
            $table->foreignId('parent_id')->nullable()
                ->constrained('transactions')->restrictOnDelete();

            $table->enum('type', ['income', 'expense', 'transfer', 'adjustment']);
            $table->foreignId('wallet_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('to_wallet_id')->nullable()->constrained('wallets')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('fee_wallet_id')->nullable()->constrained('wallets')->restrictOnDelete();

            $table->decimal('amount', 15, 2);              // adjustment boleh bertanda (+/-)
            $table->decimal('admin_fee', 15, 2)->default(0);
            $table->date('transaction_date');
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Optimasi ringkasan tahunan: WHERE user_id + range tanggal
            $table->index(['user_id', 'transaction_date']);
            $table->index(['user_id', 'category_id', 'deleted_at']);
            $table->index(['wallet_id']);
            $table->index(['to_wallet_id']);
            $table->index(['fee_wallet_id']);
            $table->index(['parent_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};