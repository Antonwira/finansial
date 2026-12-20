<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'parent_id',
        'type',
        'wallet_id',
        'to_wallet_id',
        'category_id',
        'fee_wallet_id',
        'amount',
        'admin_fee',
        'transaction_date',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'amount' => 'decimal:2',
            'admin_fee' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'wallet_id');
    }

    public function toWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'to_wallet_id');
    }

    public function feeWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'fee_wallet_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** Baris-baris "biaya admin" milik transaksi ini. */
    public function feeChildren(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id', 'id');
    }

    /** Apakah baris ini adalah baris biaya admin (child). */
    public function isFeeRow(): bool
    {
        return $this->parent_id !== null;
    }

    public function amountCents(): int
    {
        return Money::toCents($this->amount);
    }

    public function adminFeeCents(): int
    {
        return Money::toCents($this->admin_fee);
    }

    /** Net efek ke saldo (amount - admin_fee) dalam sen, positif = dana masuk. */
    public function netEffectCents(): int
    {
        $delta = empty($this->to_wallet_id) ? $this->amountCents() : 0;

        return match ($this->type) {
            'income' => $delta,
            'expense' => -$delta,
            'adjustment' => $delta,
            default => 0, // transfer: net nol untuk total aset
        };
    }
}