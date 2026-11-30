
-- =============================================================================
-- KOLEGAOPS - DATABASE SCHEMA (POSTGRESQL)
-- Aplikasi Point of Sales (POS) Warkop "KolegaOps"
-- =============================================================================
-- PERHATIAN:
-- Script ini digunakan untuk membuat database baru dari awal.
-- DROP TABLE akan menghapus tabel beserta seluruh datanya.
-- =============================================================================


-- 1. HAPUS TABEL LAMA

DROP TABLE IF EXISTS riwayat_stok CASCADE;
DROP TABLE IF EXISTS detail_transaksi_opsi CASCADE;
DROP TABLE IF EXISTS menu_addon CASCADE;
DROP TABLE IF EXISTS addon CASCADE;
DROP TABLE IF EXISTS menu_opsi_bahan CASCADE;
DROP TABLE IF EXISTS menu_opsi CASCADE;
DROP TABLE IF EXISTS detail_kustomisasi_transaksi CASCADE;
DROP TABLE IF EXISTS detail_opsi_kustomisasi CASCADE;
DROP TABLE IF EXISTS opsi_kustomisasi CASCADE;
DROP TABLE IF EXISTS detail_transaksi CASCADE;
DROP TABLE IF EXISTS transaksi CASCADE;
DROP TABLE IF EXISTS resep CASCADE;
DROP TABLE IF EXISTS bahan_baku CASCADE;
DROP TABLE IF EXISTS menu CASCADE;
DROP TABLE IF EXISTS pengeluaran_shift CASCADE;
DROP TABLE IF EXISTS shift CASCADE;
DROP TABLE IF EXISTS users CASCADE;


-- 2. TABEL USERS

CREATE TABLE users (
    id_user SERIAL PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL
        CHECK (role IN ('super_admin', 'owner', 'admin', 'kasir')),
    status VARCHAR(20) NOT NULL DEFAULT 'aktif',
    create_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    update_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- 3. TABEL SHIFT

CREATE TABLE shift (
    id_shift SERIAL PRIMARY KEY,
    nama_shift VARCHAR(10) NOT NULL,
    tanggal DATE NOT NULL DEFAULT CURRENT_DATE,
    waktu_buka TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    waktu_tutup TIMESTAMP NULL,
    total_penjualan_tunai DECIMAL(12,2) DEFAULT 0,
    total_penjualan_qris DECIMAL(12,2) DEFAULT 0,
    total_pengeluaran DECIMAL(12,2) DEFAULT 0,
    saldo_akhir DECIMAL(12,2) DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'buka',
    id_user INT NOT NULL,
    create_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    update_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_shift_user
        FOREIGN KEY (id_user)
        REFERENCES users(id_user)
        ON DELETE RESTRICT
);

CREATE INDEX idx_shift_id_user ON shift(id_user);
CREATE INDEX idx_shift_status ON shift(status);
CREATE INDEX idx_shift_tanggal ON shift(tanggal);

CREATE UNIQUE INDEX IF NOT EXISTS uq_shift_satu_aktif_per_kasir
    ON shift (id_user)
    WHERE status = 'buka';


-- 4. TABEL PENGELUARAN_SHIFT

CREATE TABLE pengeluaran_shift (
    id_pengeluaran SERIAL PRIMARY KEY,
    keterangan VARCHAR(100) NOT NULL,
    nominal DECIMAL(12,2) NOT NULL,
    waktu_catat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_shift INT NOT NULL,
    create_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_pengeluaran_shift
        FOREIGN KEY (id_shift)
        REFERENCES shift(id_shift)
        ON DELETE CASCADE
);

CREATE INDEX idx_pengeluaran_id_shift
    ON pengeluaran_shift(id_shift);


-- 5. TABEL MENU

CREATE TABLE menu (
    id_menu SERIAL PRIMARY KEY,
    nama_menu VARCHAR(100) NOT NULL,
    kategori VARCHAR(50) NOT NULL,
    harga DECIMAL(12,2) NOT NULL,
    hpp DECIMAL(12,2) NOT NULL,
    stok_menu INT DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'tersedia',
    gambar VARCHAR(255) NULL,
    create_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    update_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_menu_kategori ON menu(kategori);
CREATE INDEX idx_menu_status ON menu(status);


-- 6. TABEL BAHAN_BAKU

CREATE TABLE bahan_baku (
    id_bahan SERIAL PRIMARY KEY,
    nama_bahan VARCHAR(100) NOT NULL,
    stok_bahan DECIMAL(12,2) NOT NULL DEFAULT 0,
    satuan VARCHAR(20) NOT NULL,
    minimum_stok DECIMAL(12,2) NOT NULL DEFAULT 0,
    status_stok VARCHAR(20) NOT NULL DEFAULT 'aman',
    create_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    update_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- 7. TABEL RESEP

CREATE TABLE resep (
    id_resep SERIAL PRIMARY KEY,
    id_menu INT NOT NULL,
    id_bahan INT NOT NULL,
    jumlah_pemakaian DECIMAL(12,2) NOT NULL,
    create_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_resep_menu
        FOREIGN KEY (id_menu)
        REFERENCES menu(id_menu)
        ON DELETE CASCADE,

    CONSTRAINT fk_resep_bahan
        FOREIGN KEY (id_bahan)
        REFERENCES bahan_baku(id_bahan)
        ON DELETE RESTRICT,

    CONSTRAINT uq_menu_bahan
        UNIQUE (id_menu, id_bahan)
);

CREATE INDEX idx_resep_id_menu ON resep(id_menu);
CREATE INDEX idx_resep_id_bahan ON resep(id_bahan);


-- 8. TABEL TRANSAKSI

CREATE TABLE transaksi (
    id_transaksi SERIAL PRIMARY KEY,
    kode_transaksi VARCHAR(255) UNIQUE NOT NULL,
    nama_customer VARCHAR(100) NULL,
    total_item INT NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    diskon DECIMAL(12,2) DEFAULT 0,
    total DECIMAL(12,2) NOT NULL,
    metode_pembayaran VARCHAR(30) NOT NULL,
    nominal_bayar DECIMAL(12,2) NOT NULL,
    kembalian DECIMAL(12,2) NOT NULL,
    catatan_transaksi VARCHAR(255) NULL,
    id_user INT NOT NULL,
    id_shift INT NOT NULL,
    create_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_transaksi_user
        FOREIGN KEY (id_user)
        REFERENCES users(id_user)
        ON DELETE RESTRICT,

    CONSTRAINT fk_transaksi_shift
        FOREIGN KEY (id_shift)
        REFERENCES shift(id_shift)
        ON DELETE RESTRICT
);

CREATE INDEX idx_transaksi_id_user ON transaksi(id_user);
CREATE INDEX idx_transaksi_id_shift ON transaksi(id_shift);
CREATE INDEX idx_transaksi_kode ON transaksi(kode_transaksi);
CREATE INDEX idx_transaksi_create_at ON transaksi(create_at);


-- 9. TABEL DETAIL_TRANSAKSI

CREATE TABLE detail_transaksi (
    id_detail SERIAL PRIMARY KEY,
    id_transaksi INT NOT NULL,
    id_menu INT NOT NULL,
    jumlah INT NOT NULL,
    harga_satuan DECIMAL(12,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    catatan_item VARCHAR(255) NULL,

    CONSTRAINT fk_detail_transaksi
        FOREIGN KEY (id_transaksi)
        REFERENCES transaksi(id_transaksi)
        ON DELETE CASCADE,

    CONSTRAINT fk_detail_menu
        FOREIGN KEY (id_menu)
        REFERENCES menu(id_menu)
        ON DELETE RESTRICT
);

CREATE INDEX idx_detail_id_transaksi
    ON detail_transaksi(id_transaksi);

CREATE INDEX idx_detail_id_menu
    ON detail_transaksi(id_menu);


-- 10. TABEL MENU_OPSI & MENU_OPSI_BAHAN

CREATE TABLE IF NOT EXISTS menu_opsi (
    id_opsi SERIAL PRIMARY KEY,
    id_menu INT NOT NULL REFERENCES menu(id_menu) ON DELETE CASCADE,
    grup_opsi VARCHAR(50) NOT NULL DEFAULT 'Varian',
    nama_opsi VARCHAR(100) NOT NULL,
    tambahan_harga NUMERIC(12,2) NOT NULL DEFAULT 0,
    is_default BOOLEAN NOT NULL DEFAULT FALSE,
    create_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_menu_opsi_menu ON menu_opsi(id_menu);
CREATE INDEX IF NOT EXISTS idx_menu_opsi_grup ON menu_opsi(grup_opsi);

CREATE TABLE IF NOT EXISTS menu_opsi_bahan (
    id_opsi_bahan SERIAL PRIMARY KEY,
    id_opsi INT NOT NULL REFERENCES menu_opsi(id_opsi) ON DELETE CASCADE,
    id_bahan INT NOT NULL REFERENCES bahan_baku(id_bahan) ON DELETE CASCADE,
    faktor_pengali NUMERIC(5,2) NOT NULL DEFAULT 1.00,
    CONSTRAINT uq_opsi_bahan UNIQUE (id_opsi, id_bahan)
);

CREATE INDEX IF NOT EXISTS idx_menu_opsi_bahan_opsi ON menu_opsi_bahan(id_opsi);
CREATE INDEX IF NOT EXISTS idx_menu_opsi_bahan_bahan ON menu_opsi_bahan(id_bahan);


-- 11. TABEL ADDON & MENU_ADDON

CREATE TABLE IF NOT EXISTS addon (
    id_addon SERIAL PRIMARY KEY,
    nama_addon VARCHAR(100) NOT NULL,
    harga NUMERIC(12,2) NOT NULL DEFAULT 0,
    id_bahan INT NULL REFERENCES bahan_baku(id_bahan) ON DELETE RESTRICT,
    jumlah_pemakaian NUMERIC(12,3) NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'aktif',
    create_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    update_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_addon_status ON addon(status);
CREATE INDEX IF NOT EXISTS idx_addon_id_bahan ON addon(id_bahan);

CREATE TABLE IF NOT EXISTS menu_addon (
    id_menu INT NOT NULL REFERENCES menu(id_menu) ON DELETE CASCADE,
    id_addon INT NOT NULL REFERENCES addon(id_addon) ON DELETE CASCADE,
    PRIMARY KEY (id_menu, id_addon)
);

CREATE INDEX IF NOT EXISTS idx_menu_addon_menu ON menu_addon(id_menu);
CREATE INDEX IF NOT EXISTS idx_menu_addon_addon ON menu_addon(id_addon);


-- 12. TABEL DETAIL_TRANSAKSI_OPSI

CREATE TABLE IF NOT EXISTS detail_transaksi_opsi (
    id_detail_opsi SERIAL PRIMARY KEY,
    id_detail INT NOT NULL REFERENCES detail_transaksi(id_detail) ON DELETE CASCADE,
    jenis VARCHAR(20) NOT NULL CHECK (jenis IN ('opsi', 'addon')),
    id_referensi INT NULL,
    nama_pilihan VARCHAR(100) NOT NULL,
    harga_tambahan NUMERIC(12,2) NOT NULL DEFAULT 0
);

CREATE INDEX IF NOT EXISTS idx_detail_transaksi_opsi_detail ON detail_transaksi_opsi(id_detail);


-- 13. TABEL OPSI_KUSTOMISASI (LEGACY COMPATIBILITY)

CREATE TABLE IF NOT EXISTS public.opsi_kustomisasi (
    id_opsi SERIAL PRIMARY KEY,
    id_menu INTEGER NOT NULL,
    nama_opsi VARCHAR(100) NOT NULL,
    tipe_pilihan VARCHAR(20) NOT NULL DEFAULT 'single',
    wajib_dipilih BOOLEAN NOT NULL DEFAULT FALSE,
    urutan INTEGER NOT NULL DEFAULT 0,
    status BOOLEAN NOT NULL DEFAULT TRUE,

    CONSTRAINT fk_opsi_menu
        FOREIGN KEY (id_menu)
        REFERENCES public.menu(id_menu)
        ON DELETE CASCADE,

    CONSTRAINT chk_tipe_pilihan
        CHECK (tipe_pilihan IN ('single', 'multiple'))
);

CREATE TABLE IF NOT EXISTS public.detail_opsi_kustomisasi (
    id_detail_opsi SERIAL PRIMARY KEY,
    id_opsi INTEGER NOT NULL,
    nama_pilihan VARCHAR(100) NOT NULL,
    harga_tambahan NUMERIC(12,2) NOT NULL DEFAULT 0,
    urutan INTEGER NOT NULL DEFAULT 0,
    status BOOLEAN NOT NULL DEFAULT TRUE,

    CONSTRAINT fk_detail_opsi
        FOREIGN KEY (id_opsi)
        REFERENCES public.opsi_kustomisasi(id_opsi)
        ON DELETE CASCADE,

    CONSTRAINT chk_harga_tambahan
        CHECK (harga_tambahan >= 0)
);

CREATE TABLE IF NOT EXISTS public.detail_kustomisasi_transaksi (
    id_detail_kustomisasi SERIAL PRIMARY KEY,
    id_detail INTEGER NOT NULL,
    nama_kelompok VARCHAR(100) NOT NULL,
    nama_pilihan VARCHAR(100) NOT NULL,
    harga_tambahan NUMERIC(12,2) NOT NULL DEFAULT 0,

    CONSTRAINT fk_kustomisasi_detail_transaksi
        FOREIGN KEY (id_detail)
        REFERENCES public.detail_transaksi(id_detail)
        ON DELETE CASCADE
);


-- 13. INDEX TABEL KUSTOMISASI

CREATE INDEX IF NOT EXISTS idx_opsi_kustomisasi_menu
    ON public.opsi_kustomisasi(id_menu);

CREATE INDEX IF NOT EXISTS idx_detail_opsi_kustomisasi
    ON public.detail_opsi_kustomisasi(id_opsi);

CREATE INDEX IF NOT EXISTS idx_kustomisasi_transaksi_detail
    ON public.detail_kustomisasi_transaksi(id_detail);


-- 14. TABEL RIWAYAT_STOK

CREATE TABLE riwayat_stok (
    id_riwayat SERIAL PRIMARY KEY,

    id_bahan INTEGER NULL,
    id_menu INTEGER NULL,
    id_user INTEGER NULL,
    id_transaksi INTEGER NULL,

    nama_bahan VARCHAR(150) NOT NULL,
    satuan VARCHAR(30) NOT NULL,

    jenis VARCHAR(10) NOT NULL
        CHECK (jenis IN ('masuk', 'keluar')),

    jumlah NUMERIC(18,3) NOT NULL
        CHECK (jumlah > 0),

    stok_sebelum NUMERIC(18,3) NOT NULL,
    stok_sesudah NUMERIC(18,3) NOT NULL,

    sumber VARCHAR(20) NOT NULL
        CHECK (sumber IN ('manual', 'pos')),

    keterangan TEXT,

    create_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_riwayat_stok_bahan
        FOREIGN KEY (id_bahan)
        REFERENCES bahan_baku(id_bahan)
        ON DELETE SET NULL,

    CONSTRAINT fk_riwayat_stok_menu
        FOREIGN KEY (id_menu)
        REFERENCES menu(id_menu)
        ON DELETE SET NULL,

    CONSTRAINT fk_riwayat_stok_user
        FOREIGN KEY (id_user)
        REFERENCES users(id_user)
        ON DELETE SET NULL,

    CONSTRAINT fk_riwayat_stok_transaksi
        FOREIGN KEY (id_transaksi)
        REFERENCES transaksi(id_transaksi)
        ON DELETE SET NULL
);

CREATE INDEX idx_riwayat_stok_bahan
    ON riwayat_stok(id_bahan);

CREATE INDEX idx_riwayat_stok_menu
    ON riwayat_stok(id_menu);

CREATE INDEX idx_riwayat_stok_user
    ON riwayat_stok(id_user);

CREATE INDEX idx_riwayat_stok_transaksi
    ON riwayat_stok(id_transaksi);

CREATE INDEX idx_riwayat_stok_create_at
    ON riwayat_stok(create_at DESC);


-- 15. DATA AWAL USERS

INSERT INTO users (username, password, role, status) VALUES
(
    'super_admin',
    '$2y$10$D3GvFXArHb/8Ik8RQ5NJNeJyqohmVQHcjDqt/0ukOe.EEH9vT9t0u',
    'super_admin',
    'aktif'
),
(
    'owner',
    '$2y$10$D3GvFXArHb/8Ik8RQ5NJNeJyqohmVQHcjDqt/0ukOe.EEH9vT9t0u',
    'owner',
    'aktif'
),
(
    'admin',
    '$2y$10$D3GvFXArHb/8Ik8RQ5NJNeJyqohmVQHcjDqt/0ukOe.EEH9vT9t0u',
    'admin',
    'aktif'
),
(
    'kasir',
    '$2y$10$KZJgPxJ7St12dOw63IWohe6NqPVdkG/kAdpJCCAeSYFps/mGE8Aou',
    'kasir',
    'aktif'
)
ON CONFLICT (username) DO NOTHING;


-- 16. DATA AWAL BAHAN BAKU

INSERT INTO bahan_baku
    (id_bahan, nama_bahan, stok_bahan, satuan, minimum_stok, status_stok)
VALUES
    (1, 'Biji Kopi Robusta Dampit', 2500.00, 'gr', 500.00, 'aman'),
    (2, 'Susu Kental Manis', 3000.00, 'ml', 600.00, 'aman'),
    (3, 'Gula Pasir', 5000.00, 'gr', 1000.00, 'aman'),
    (4, 'Teh Tubruk Melati', 1500.00, 'gr', 300.00, 'aman'),
    (5, 'Mie Instan Goreng', 40.00, 'pcs', 10.00, 'aman'),
    (6, 'Telur Ayam', 30.00, 'butir', 10.00, 'aman'),
    (7, 'Coklat Bubuk Warkop', 2000.00, 'gr', 400.00, 'aman'),
    (8, 'Roti Tawar', 20.00, 'pcs', 5.00, 'aman'),
    (9, 'Keju Parut & Meises', 1000.00, 'gr', 200.00, 'aman')
ON CONFLICT (id_bahan) DO NOTHING;


-- 17. DATA AWAL MENU

INSERT INTO menu
    (id_menu, nama_menu, kategori, harga, hpp, stok_menu, status)
VALUES
    (1, 'Kopi Hitam Tubruk', 'Kopi', 5000.00, 2000.00, 100, 'tersedia'),
    (2, 'Kopi Susu Tradisional', 'Kopi', 8000.00, 3500.00, 100, 'tersedia'),
    (3, 'Es Teh Manis', 'Minuman', 4000.00, 1500.00, 100, 'tersedia'),
    (4, 'Es Coklat Warkop', 'Minuman', 9000.00, 4000.00, 50, 'tersedia'),
    (5, 'Mie Goreng + Telur', 'Makanan', 10000.00, 5500.00, 40, 'tersedia'),
    (6, 'Roti Bakar Coklat Keju', 'Camilan', 12000.00, 6000.00, 30, 'tersedia')
ON CONFLICT (id_menu) DO NOTHING;


-- 18. DATA RESEP

INSERT INTO resep
    (id_menu, id_bahan, jumlah_pemakaian)
VALUES
    (1, 1, 15.00),
    (1, 3, 10.00),

    (2, 1, 15.00),
    (2, 2, 30.00),
    (2, 3, 5.00),

    (3, 4, 10.00),
    (3, 3, 20.00),

    (4, 7, 35.00),
    (4, 2, 25.00),

    (5, 5, 1.00),
    (5, 6, 1.00),

    (6, 8, 2.00),
    (6, 9, 30.00)

ON CONFLICT (id_menu, id_bahan) DO NOTHING;


-- =============================================================================
-- SELESAI
-- =============================================================================
