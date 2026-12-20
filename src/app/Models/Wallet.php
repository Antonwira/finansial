<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Wallet extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'initial_balance',
        'balance',
        'color',
        'icon',
        'note',
        'is_archived',
    ];

    protected function casts(): array
    {
        return [
            'initial_balance' => 'decimal:2',
            'balance' => 'decimal:2',
            'is_archived' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'wallet_id');
    }

    public function trasactionsTo(): HasMany
    {
        return $this->hasMany(Transaction::class, 'to_wallet_id');
    }

    public function hasAnyTransactions(): bool
    {
        return $this->transactions()->withTrashed()->exists()
            || $this->trasactionsTo()->withTrashed()->exists();
    }

    /** Saldo dalam satuan sen (int) — aman untuk aritmetika. */
    public function balanceCents(): int
    {
        return \App\Support\Money::toCents($this->balance);
    }
}