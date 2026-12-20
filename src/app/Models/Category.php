<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use HasFactory, SoftDeletes;

    public const ADMIN_FEE = 'Biaya Admin';

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'color',
        'icon',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function isProtected(): bool
    {
        // "Biaya Admin" tidak boleh dihapus/dinonaktifkan user
        return $this->is_system && $this->name === self::ADMIN_FEE;
    }

    /**
     * Ambil kategori sistem milik user; buat bila belum ada (fallback aman).
     */
    public static function getSystemCategory(int $userId, string $name, string $type): ?self
    {
        $category = self::where('user_id', $userId)
            ->where('name', $name)
            ->where('type', $type)
            ->first();

        if (! $category) {
            $category = self::create([
                'user_id' => $userId,
                'name' => $name,
                'type' => $type,
                'is_system' => true,
            ]);
        }

        return $category;
    }
}