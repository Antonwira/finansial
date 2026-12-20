<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeder kategori default per user — IDEMPOTENT (firstOrCreate),
 * aman dijalankan berulang setiap container start.
 */
class CategorySeeder extends Seeder
{
    /** Kategori default: nama => tipe */
    public const DEFAULTS = [
        // Pengeluaran
        'Makanan' => 'expense',
        'Transportasi' => 'expense',
        'Tagihan' => 'expense',
        'Hiburan' => 'expense',
        'Cicilan' => 'expense',
        Category::ADMIN_FEE => 'expense', // "Biaya Admin" — dipakai sistem
        'Lainnya' => 'expense',
        // Pemasukan
        'Gaji' => 'income',
        'Bonus' => 'income',
        'Lainnya' => 'income',
    ];

    public function run(): void
    {
        foreach (User::all() as $user) {
            foreach (self::DEFAULTS as $name => $type) {
                Category::firstOrCreate(
                    ['user_id' => $user->id, 'name' => $name, 'type' => $type],
                    ['is_system' => true, 'color' => null]
                );
            }
        }
    }
}