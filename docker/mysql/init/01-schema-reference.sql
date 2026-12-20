-- ============================================================
-- DOKUMEN REFERENSI — JANGAN jalankan langsung untuk deployment!
-- Berisi skema lengkap aplikasi FinansialKu (MySQL 8.0).
--
-- Catatan: Laravel akan membuat tabel lewat migrasi (Tahap 2).
-- Skrip ini hanya sebagai acuan arsitektur & referensi DDL.
-- ============================================================

CREATE DATABASE IF NOT EXISTS finansialku
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE finansialku;

-- ============================================================
-- USERS
-- ============================================================
CREATE TABLE users (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username   VARCHAR(50)  NOT NULL,
    password   VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- WALLETS
-- ============================================================
CREATE TABLE wallets (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         BIGINT UNSIGNED NOT NULL,
    name            VARCHAR(100) NOT NULL,
    type            ENUM('cash','bank','ewallet','credit_card') NOT NULL DEFAULT 'cash',
    initial_balance DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    balance         DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    color           VARCHAR(10)  NULL,
    icon            VARCHAR(100) NULL,
    note            VARCHAR(255) NULL,
    is_archived     TINYINT(1) NOT NULL DEFAULT 0,
    created_at      TIMESTAMP NULL DEFAULT NULL,
    updated_at      TIMESTAMP NULL DEFAULT NULL,
    deleted_at      TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_wallets_user (user_id),
    KEY idx_wallets_user_archived (user_id, is_archived),
    CONSTRAINT fk_wallets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- CATEGORIES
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
-- TRANSACTIONS
-- ============================================================
CREATE TABLE transactions (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id          BIGINT UNSIGNED NOT NULL,
    parent_id        BIGINT UNSIGNED NULL,
    type             ENUM('income','expense','transfer','adjustment') NOT NULL,
    wallet_id        BIGINT UNSIGNED NULL,
    to_wallet_id     BIGINT UNSIGNED NULL,
    category_id      BIGINT UNSIGNED NULL,
    fee_wallet_id    BIGINT UNSIGNED NULL,
    amount           DECIMAL(15,2) NOT NULL,
    admin_fee        DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    transaction_date DATE NOT NULL,
    note             VARCHAR(255) NULL,
    created_at       TIMESTAMP NULL DEFAULT NULL,
    updated_at       TIMESTAMP NULL DEFAULT NULL,
    deleted_at       TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_tx_user_date (user_id, transaction_date),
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
-- BUDGETS
-- ============================================================
CREATE TABLE budgets (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      BIGINT UNSIGNED NOT NULL,
    category_id  BIGINT UNSIGNED NOT NULL,
    period       CHAR(7) NOT NULL,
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