<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wallet;
use App\Support\Money;
use Illuminate\Database\Seeder;

/**
 * Seeder utama — IDEMPOTENT:
 *  - Membuat akun default (admin) sebagai "akun awal" bila belum ada.
 *  - Membuat dompet awal (Tunai) untuk user baru.
 *  - Menyemai kategori default untuk SEMUA user.
 *
 * Kredensial akun awal:
 *   username: admin
 *   password: admin123   -> segera ganti setelah login pertama!
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategorySeeder::class);

        // 1) Akun awal
        $admin = User::firstOrCreate(
            ['username' => 'admin'],
            ['password' => 'admin123'] // di-hash otomatis oleh casts 'hashed'
        );

        // 2) Dompet awal untuk user yang belum punya dompet
        foreach (User::all() as $user) {
            if ($user->wallets()->withTrashed()->count() === 0) {
                Wallet::create([
                    'user_id' => $user->id,
                    'name' => 'Tunai',
                    'type' => 'cash',
                    'initial_balance' => Money::fromCents(0),
                    'balance' => Money::fromCents(0),
                ]);
            }
        }

        // 3) Kategori untuk user yang baru terdaftar (idempotent)
        $this->call(CategorySeeder::class);

        $this->command?->warn('Akun awal -> username: admin | password: admin123');
    }
}