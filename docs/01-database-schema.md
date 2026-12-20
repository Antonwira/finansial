# ============================================================
# FinansialKu – Dokumen Arsitektur Database (Tahap 1)
# Laravel 11 + MySQL 8.0 (utf8mb4)
# ============================================================

## 1. Ringkasan Desain

Aplikasi memakai **5 tabel inti**:

| Tabel            | Peran                                                              |
|------------------|--------------------------------------------------------------------|
| `users`          | Autentikasi sederhana (username + password, tanpa email)           |
| `wallets`        | Dompet/akun sumber dana kustom (Tunai, Bank, eWallet, Kartu Kredit) |
| `categories`     | Kategori income/expense (default + kustom)                         |
| `transactions`   | Semua mutasi saldo (income, expense, transfer, adjustment)         |
| `budgets`        | Batas anggaran per kategori per bulan (`period` = YYYY-MM)         |

**Prinsip inti yang diadopsi:**

1. **Single-table transaction ledger** — semua pergerakan uang direkam di satu tabel
   `transactions` dengan kolom `type`. Ini membuat laporan bulanan/tahunan, filtering,
   dan soft delete menjadi satu jalur query. Transfer direkam sebagai satu baris
   `type='transfer'` (wallet asal + wallet tujuan). Biaya admin baris terpisah
   `type='expense'` dengan `parent_id` ke induknya.
2. **Saldo berjalan (running balance)** — kolom `wallets.balance` dirawat oleh aplikasi
   *di dalam satu transaksi database* setiap kali ada mutasi. Bukan dihitung on-the-fly,
   sehingga ringan saat ditarik berulang-ulang (dashboard, list bulanan).
3. **Soft delete + pemulihan saldo otomatis** — soft delete memakai `deleted_at`.
   Setiap penghapusan transaksi (soft/force) me-revert efek saldo-nya **secara atomik**
   dalam satu DB transaction (dapat dipulihkan saat `restore`).
4. **Penyesuaian saldo** — cukup sebuah transaksi `type='adjustment'` dengan
   `amount` bertanda (positif = saldo ditambah, negatif = saldo dikurangi), sehingga
   rekonsiliasi otomatis mencatat selisih sebagai mutasi yang jelas terlihat.

---

## 2. ERD

```mermaid
erDiagram
    USERS ||--o{ WALLETS : "memiliki"
    USERS ||--o{ CATEGORIES : "membuat"
    USERS ||--o{ TRANSACTIONS : "mencatat"
    USERS ||--o{ BUDGETS : "menyusun"
    WALLETS ||--o{ TRANSACTIONS : "wallet_id (asal)"
    WALLETS ||--o{ TRANSACTIONS : "to_wallet_id (tujuan transfer)"
    WALLETS ||--o{ TRANSACTIONS : "fee_wallet_id (potongan biaya admin)"
    CATEGORIES ||--o{ TRANSACTIONS : "mengklasifikasi"
    CATEGORIES ||--o{ BUDGETS : "dianggarkan"
    TRANSACTIONS ||--o{ TRANSACTIONS : "parent_id (biaya admin)"
```

---

## 3. DDL Lengkap (MySQL 8.0)

```sql
-- ============================================================
-- USERS - autentikasi username/password sederhana
-- ============================================================
CREATE TABLE users (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username   VARCHAR(50)  NOT NULL,
    password   VARCHAR(255) NOT NULL,          -- hash bcrypt
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- WALLETS - dompet/akun sumber dana (Tunai, Bank BRI, GoPay, ...)
-- balance = saldo BERJALAN, dirawat aplikasi secara atomik.
-- ============================================================
CREATE TABLE wallets (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id        BIGINT UNSIGNED NOT NULL,
    name           VARCHAR(100) NOT NULL,
    type           ENUM('cash','bank','ewallet','credit_card') NOT NULL DEFAULT 'cash',
    initial_balance DECIMAL(15,2) NOT NULL DEFAULT 0.00,  -- saldo awal saat membuat akun
    balance        DECIMAL(15,2) NOT NULL DEFAULT 0.00,   -- saldo terkini (dirawat aplikasi)
    color          VARCHAR(10)  NULL,
    icon           VARCHAR(100) NULL,
    note           VARCHAR(255) NULL,
    is_archived    TINYINT(1) NOT NULL DEFAULT 0,         -- arsip, bukan hapus
    created_at     TIMESTAMP NULL DEFAULT NULL,
    updated_at     TIMESTAMP NULL DEFAULT NULL,
    deleted_at     TIMESTAMP NULL DEFAULT NULL,           -- soft delete
    PRIMARY KEY (id),
    KEY idx_wallets_user (user_id),
    KEY idx_wallets_user_archived (user_id, is_archived),
    CONSTRAINT fk_wallets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- CATEGORIES - kategori income/expense (default + kustom)
-- is_system = kategori bawaan (Biaya Admin, Makanan, dst.)
--             dilindungi dari penghapusan permanen.
-- ============================================================
CREATE TABLE categories (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    BIGINT UNSIGNED NOT NULL,
    name       VARCHAR(100) NOT NULL,
    type       ENUM('income','expense') NOT NULL DEFAULT 'expense',
    color      VARCHAR(10)  NULL,
    icon       VARCHAR(100) NULL,
    is_system  TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_categories_user (user_id),
    KEY idx_categories_user_type (user_id, type),
    CONSTRAINT fk_categories_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TRANSACTIONS - ledger utama
-- type:
--   income     : pemasukan (wallet_id)
--   expense    : pengeluaran (wallet_id, category_id)
--   transfer   : pindah saldo (wallet_id=asal, to_wallet_id=tujuan)
--   adjustment : penyesuaian saldo; amount BERTANDA
--                (+ = saldo ditambah, - = saldo dikurangi)
-- Biaya admin (opsional):
--   admin_fee>0 => memotong saldo fee_wallet_id (default = wallet_id)
--   DAN ada baris expense terpisah, category "Biaya Admin",
--   parent_id = id transaksi induknya.
-- ============================================================
CREATE TABLE transactions (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         BIGINT UNSIGNED NOT NULL,
    parent_id       BIGINT UNSIGNED NULL,   -- baris child biaya admin -> induknya
    type            ENUM('income','expense','transfer','adjustment') NOT NULL,
    wallet_id       BIGINT UNSIGNED NULL,   -- dompet utama (income/expense/asal transfer/potongan fee)
    to_wallet_id    BIGINT UNSIGNED NULL,   -- dompet tujuan (hanya transfer)
    category_id     BIGINT UNSIGNED NULL,   -- kategori (income/expense)
    fee_wallet_id   BIGINT UNSIGNED NULL,   -- dompet yang dipotong biaya admin
    amount          DECIMAL(15,2) NOT NULL, -- nominal utama; adjustment boleh negatif
    admin_fee       DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    transaction_date DATE NOT NULL,         -- tanggal transaksi (bukan created_at)
    note            VARCHAR(255) NULL,
    created_at      TIMESTAMP NULL DEFAULT NULL,
    updated_at      TIMESTAMP NULL DEFAULT NULL,
    deleted_at      TIMESTAMP NULL DEFAULT NULL, -- soft delete
    PRIMARY KEY (id),
    KEY idx_tx_user_date (user_id, transaction_date),  -- MENYEDIAKAN ringkasan tahunan
    KEY idx_tx_user_cat  (user_id, category_id, deleted_at),
    KEY idx_tx_wallet    (wallet_id),
    KEY idx_tx_to_wallet (to_wallet_id),
    KEY idx_tx_fee_wallet (fee_wallet_id),
    KEY idx_tx_parent    (parent_id),
    CONSTRAINT fk_tx_user       FOREIGN KEY (user_id)      REFERENCES users(id)      ON DELETE CASCADE,
    CONSTRAINT fk_tx_parent     FOREIGN KEY (parent_id)    REFERENCES transactions(id) ON DELETE RESTRICT,
    CONSTRAINT fk_tx_wallet     FOREIGN KEY (wallet_id)    REFERENCES wallets(id)     ON DELETE RESTRICT,
    CONSTRAINT fk_tx_to_wallet  FOREIGN KEY (to_wallet_id) REFERENCES wallets(id)     ON DELETE RESTRICT,
    CONSTRAINT fk_tx_fee_wallet FOREIGN KEY (fee_wallet_id) REFERENCES wallets(id)     ON DELETE RESTRICT,
    CONSTRAINT fk_tx_category   FOREIGN KEY (category_id)  REFERENCES categories(id)  ON DELETE SET NULL,
    CONSTRAINT chk_tx_fee_nonneg CHECK (admin_fee >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- BUDGETS - batas anggaran per kategori per bulan
-- period = 'YYYY-MM' contoh '2026-01' (mengikuti transaction_date)
-- ============================================================
CREATE TABLE budgets (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      BIGINT UNSIGNED NOT NULL,
    category_id  BIGINT UNSIGNED NOT NULL,
    period       CHAR(7) NOT NULL,            -- format YYYY-MM
    limit_amount DECIMAL(15,2) NOT NULL,
    created_at   TIMESTAMP NULL DEFAULT NULL,
    updated_at   TIMESTAMP NULL DEFAULT NULL,
    deleted_at   TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_budgets_user_cat_period (user_id, category_id, period),
    KEY idx_budgets_user_period (user_id, period),
    CONSTRAINT fk_budgets_user     FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
    CONSTRAINT fk_budgets_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    CONSTRAINT chk_budgets_limit_nonneg CHECK (limit_amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Catatan integritas:**
- `transactions.wallet_id / to_wallet_id / fee_wallet_id` memakai **RESTRICT** →
  dompet yang sudah punya riwayat transaksi tidak bisa di-hard-delete. Penghapusan dompet
  di aplikasi = **soft delete / arsip** (`deleted_at` / `is_archived`).
- `category_id` memakai **SET NULL** → transaksi tetap bertahan walau kategorinya dihapus.
- `parent_id` (biaya admin) memakai **RESTRICT** → baris fee hanya dihapus bersama induknya.

---

## 4. Logika Bisnis → Mapping ke Tabel & Aturan Saldo

Semua aturan di bawah ini dijalankan aplikasi di dalam **satu transaksi database**
(kasus gagal di tengah jalan → rollback, saldo tidak pernah setengah-setengah).

### 4.1 Pemasukan (Income) — contoh: Gaji masuk ke GoPay 1.000.000, fee admin 2.500
| Baris | type | wallet | category | amount | admin_fee | Efek saldo |
|-------|------|--------|----------|--------|-----------|------------|
| 1     | income | GoPay | Gaji | 1.000.000 | 2.500 | GoPay += 1.000.000 |
| 2 (child) | expense | GoPay | Biaya Admin | 2.500 | 0 | GoPay -= 2.500 |

Net saldo GoPay: **+997.500**. Baris 2 otomatis dibuat saat `admin_fee > 0`.

### 4.2 Pengeluaran (Expense) — 50.000 Makanan tunai, fee 1.000
| Baris | type | wallet | category | amount | Efek saldo |
|-------|------|--------|----------|--------|------------|
| 1 | expense | Tunai | Makanan | 50.000 | Tunai -= 50.000 |
| 2 (child) | expense | Tunai | Biaya Admin | 1.000 | Tunai -= 1.000 |

### 4.3 Transfer antar dompet — Bank BRI → Tunai 200.000, fee 2.500 (memotong asal: BRI)
| Baris | type | wallet_id | to_wallet_id | category | amount | Efek saldo |
|-------|------|-----------|--------------|----------|--------|------------|
| 1 | transfer | BRI | Tunai | NULL | 200.000 | BRI -= 200.000; Tunai += 200.000 |
| 2 (child) | expense | BRI (fee_wallet_id) | - | Biaya Admin | 2.500 | BRI -= 2.500 |

Total aset user tidak berubah oleh transfer; biaya admin yang membuatnya berkurang.

### 4.4 Penyesuaian Saldo (Adjustment) — saldo aplikasi dianggap benar setelah di-replay
```
selisih = saldo_aktual_input_user - wallets.balance
```
- `selisih > 0` → transaksi adjustment `amount = +selisih` (saldo app naik, mis. saldo awal lupa dicatat)
- `selisih < 0` → transaksi adjustment `amount = -|selisih|` (saldo app turun, mis. biaya bulanan dari bank)
- `selisih = 0` → tidak ada transaksi dibuat.

### 4.5 Soft Delete & Revert Saldo Otomatis
Menghapus transaksi = melakukan **kebalikan** dari efek saldo baris itu (+ semua baris child biaya admin):
- Hapus `expense` 50.000 → Tunai `+= 50.000`.
- Hapus `transfer` BRI→Tunai 200.000 → BRI `+= 200.000`, Tunai `-= 200.000`.
- Baris fee dihapus bersama induknya (FK RESTRICT) dan saldo yang terpotong dipulihkan.
- Semua dalam 1 DB transaction.
- `restore` berefek sebaliknya (menerapkan kembali mutasi).

### 4.6 Anggaran (Budget)
- Progress = `SUM(transactions.amount WHERE type='expense' AND category_id=X AND bulan=period AND deleted_at IS NULL)` dibandingkan `budgets.limit_amount`.
- Biaya admin (kategori Biaya Admin) ikut dihitung karena memang baris expense.
- Transfer & adjustment TIDAK memengaruhi budget.

### 4.7 Ringkasan Tahunan (12 Bulan) — query tujuan optimasi
```sql
SELECT DATE_FORMAT(transaction_date, '%Y-%m') AS period,
       SUM(CASE WHEN type='income'  THEN amount ELSE 0 END) AS total_income,
       SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) AS total_expense
FROM transactions
WHERE user_id  = :user_id
  AND deleted_at IS NULL
  AND transaction_date BETWEEN CONCAT(:tahun, '-01-01') AND CONCAT(:tahun, '-12-31')
GROUP BY DATE_FORMAT(transaction_date, '%Y-%m');
```
- Didukung index `idx_tx_user_date (user_id, transaction_date)` → range scan per tahun
  langsung ke baris yang relevan, lalu agregasi dalam memori.
- Skala personal finance (puluhan ribu baris/tahun) tidak membutuhkan tabel summary;
  tapi jika data membesar, opsi lanjutan adalah **tabel `monthly_summaries`**
  (materialized via model observer) — didokumentasikan di Tahap 2 sebagai opsional.

---

## 5. Kategori Default (diseed per user saat registrasi / akun awal)

| Nama            | type | is_system | Bisa dihapus user? | Keterangan                    |
|-----------------|------|-----------|--------------------|-------------------------------|
| Makanan         | expense | 1      | ya (soft)          | default budget                |
| Transportasi    | expense | 1      | ya (soft)          | default budget                |
| Tagihan         | expense | 1      | ya (soft)          | default budget                |
| Hiburan         | expense | 1      | ya (soft)          | default budget                |
| Cicilan         | expense | 1      | ya (soft)          | default budget                |
| **Biaya Admin** | expense | 1      | **tidak**          | dipakai baris fee otomatis     |
| Lainnya         | expense | 1      | ya (soft)          | jaring pengaman                |
| Gaji            | income  | 1      | ya (soft)          | contoh kategori pemasukan     |
| Bonus           | income  | 1      | ya (soft)          | contoh kategori pemasukan     |

---

## 6. Strategi Index — Kesimpulan
| Kebutuhan                                      | Index                                             |
|------------------------------------------------|---------------------------------------------------|
| Ringkasan tahunan 12 bulan                     | `(user_id, transaction_date)`                     |
| Filter transaksi bulan + dompet/kategori       | `(user_id, transaction_date)` + `(user_id, category_id)` |
| Progress bar budget bulan                     | `budgets (user_id, period)` lalu join ke transactions via (user_id, category_id) |
| Ambil fee bersamaan dengan induknya            | `transactions(parent_id)`                         |
| Semua query otomatis melewati `deleted_at IS NULL` | soft delete memakai index yang sama (karena kolom range terakhir) |