# FinansialKu — Personal Finance & Budgeting App

Aplikasi pencatat pengeluaran harian (multi-dompet, transfer, biaya admin, budgeting,
soft delete, rekonsiliasi saldo) berbasis **Laravel 11 + MySQL 8**, berjalan di
**Docker** pada Ubuntu Server 24.04 LTS (VirtualBox), dapat diakses dari PC mana pun
di jaringan lokal (LAN).

```
finansialku/
├── .env.example              # Variabel Docker Compose (salin -> .env)
├── .gitignore
├── .dockerignore
├── docker-compose.yml         # web (nginx) + app (php-fpm) + db (mysql)
├── docker/
│   ├── app/
│   │   ├── Dockerfile         # multi-stage: composer -> php:8.3-fpm
│   │   ├── entrypoint.sh      # setup .env, APP_KEY, migrate, seed
│   │   └── nginx/
│   │       └── default.conf   # laravel front controller -> app:9000
│   └── mysql/
│       └── init/              # (opsional) skrip SQL init pertama kali
├── src/                       # Source code Laravel 11 (di-scaffold)
│   ├── app/  bootstrap/  config/  database/
│   ├── public/  resources/  routes/  storage/  tests/
│   ├── .env.example
│   ├── artisan
│   └── composer.json
└── docs/
    └── 01-database-schema.md  # Skema DB lengkap + ERD + logika saldo
```

## Memulai (ringkas)

> Panduan lengkap baris-per-baris ada di **Tahap 4 Deployment**.

```bash
# 1. Siapkan environment (nipis kedua file .env.example)
cp .env.example .env
cp src/.env.example src/.env
# ... samakan DB_USERNAME / DB_PASSWORD / DB_ROOT_PASSWORD di keduanya

# 2. Build & jalankan
docker compose up -d --build

# 3. Akses dari browser main PC:  http://<IP_VirtualBox>:8080
```

- `src/` sudah berisi **skeleton Laravel 11 lengkap + seluruh kode backend**.
- Database disimpan di named volume `finansialku_db_data` → **tidak hilang** saat
  container di-restart/rebuild.
- Migrasi & seeder berjalan otomatis di entrypoint (idempotent).
- Semua port aplikasi dibuka di `0.0.0.0:<APP_PORT>` agar bisa diakses dari LAN.

### Akun awal (dibuat otomatis oleh seeder)
| Username | Password | Keterangan |
|----------|----------|------------|
| `admin`  | `admin123` | Akun default — **segera ganti**; atau daftar akun baru lewat halaman Register |

### Catatan teknis
- Tidak ada `composer.lock` (dibuat manual tanpa composer). Saat pertama `docker compose up --build`,
  `composer install` akan menyelesaikan versi package otomatis. Untuk hasil deploy yang
  reproducible, jalankan `docker compose run --rm app composer update` sekali setelah build
  pertama lalu commit `composer.lock`.
- Tampilan pada Tahap 2 sengaja masih **fungsional/sederhana** untuk menguji logika bisnis.
  UI/UX penuh (year selector grid 3×4, progress bar, modal input cepat) dibangun di **Tahap 3**.

## Tahapan Proyek
- [x] **Tahap 1** — Arsitektur Database & Infrastruktur Docker
- [x] **Tahap 2** — Backend & API: auth username/password + register, CRUD dompet/kategori,
  transaksi (income/expense/transfer + biaya admin), soft delete dengan revert saldo otomatis,
  rekonsiliasi saldo, ringkasan 12 bulan & progress anggaran (`SummaryService`), seeder idempotent
- [ ] **Tahap 3** — Frontend & UI/UX (year selector 3×4, detail bulan, progress bar, modal cepat)
- [ ] **Tahap 4** — Panduan Deployment Lokal & GitHub

## Peta Kode Backend (Tahap 2)
```
src/app/
├── Services/
│   ├── TransactionService.php   # INTI: mutasi saldo atomik, fee admin, soft delete revert, rekonsiliasi
│   └── SummaryService.php       # ringkasan 12 bulan, total bulan, progress budget
├── Support/Money.php            # aritmetika uang berbasis sen (bebas error float)
├── Models/                      # User, Wallet, Category, Transaction, Budget (SoftDeletes)
└── Http/Controllers/            # Auth, Dashboard, Month, Wallet, Category, Transaction, Budget
src/routes/web.php               # seluruh route + JSON API tambahan (api.summary, api.month.budgets)
```