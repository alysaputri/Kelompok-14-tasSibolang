CREATE DATABASE IF NOT EXISTS sibolangtim CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sibolangtim;

-- ---------- 1. users ----------
CREATE TABLE IF NOT EXISTS users (
    id_user      INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    email        VARCHAR(100) NOT NULL,
    no_hp        VARCHAR(20) NOT NULL,
    no_ktp       VARCHAR(20) NOT NULL,
    alamat       TEXT NOT NULL,
    foto_profil  VARCHAR(255) NULL,
    password     VARCHAR(255) NOT NULL,
    role         ENUM('admin','penyewa') NOT NULL DEFAULT 'penyewa',
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 2. kategori ----------
CREATE TABLE IF NOT EXISTS kategori (
    id_kategori   INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 3. peralatan ----------
CREATE TABLE IF NOT EXISTS peralatan (
    id_alat        INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_kategori    INT(11) NOT NULL,
    nama_alat      VARCHAR(100) NOT NULL,
    deskripsi      TEXT,
    kapasitas      VARCHAR(50),
    ukuran         VARCHAR(50),
    bentuk         VARCHAR(50),
    jaminan        VARCHAR(100),
    denda_per_hari INT(11) NOT NULL DEFAULT 0,
    harga_per_hari INT(11) NOT NULL,
    stok           INT(11) NOT NULL DEFAULT 0,
    KEY idx_peralatan_kategori (id_kategori),
    CONSTRAINT fk_peralatan_kategori FOREIGN KEY (id_kategori) REFERENCES kategori (id_kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 4. foto_peralatan ----------
CREATE TABLE IF NOT EXISTS foto_peralatan (
    id_foto   INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_alat   INT(11) NOT NULL,
    nama_file VARCHAR(255) NOT NULL,
    is_utama  TINYINT(1) NOT NULL DEFAULT 0,
    KEY idx_foto_alat (id_alat),
    CONSTRAINT fk_foto_alat FOREIGN KEY (id_alat) REFERENCES peralatan (id_alat) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 5. keranjang ----------
CREATE TABLE IF NOT EXISTS keranjang (
    id_keranjang INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_user      INT(11) NOT NULL,
    id_alat      INT(11) NOT NULL,
    jumlah       INT(11) NOT NULL DEFAULT 1,
    tgl_sewa     DATE NULL,
    tgl_kembali  DATE NULL,
    KEY idx_keranjang_user (id_user),
    CONSTRAINT fk_keranjang_user FOREIGN KEY (id_user) REFERENCES users (id_user) ON DELETE CASCADE,
    CONSTRAINT fk_keranjang_alat FOREIGN KEY (id_alat) REFERENCES peralatan (id_alat) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 6. pesanan ----------
CREATE TABLE IF NOT EXISTS pesanan (
    id_pesanan         INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    kode_pesanan       VARCHAR(20) NOT NULL,
    id_user            INT(11) NOT NULL,
    nama_penyewa       VARCHAR(100) NOT NULL,
    no_hp_penyewa      VARCHAR(20) NOT NULL,
    alamat_penyewa     TEXT NOT NULL,
    tgl_sewa           DATE NOT NULL,
    tgl_kembali        DATE NOT NULL,
    lama_sewa          INT(11) NOT NULL,
    jaminan_diserahkan VARCHAR(100),
    catatan            TEXT,
    total_pembayaran   INT(11) NOT NULL,
    batas_waktu_bayar  DATETIME NOT NULL,
    status_pesanan     ENUM('Menunggu pembayaran','Menunggu konfirmasi','Dikonfirmasi','Dipinjam','Dikembalikan','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu pembayaran',
    tgl_dikembalikan   DATE NULL,
    UNIQUE KEY uq_pesanan_kode (kode_pesanan),
    KEY idx_pesanan_user (id_user),
    KEY idx_pesanan_status (status_pesanan, batas_waktu_bayar),
    CONSTRAINT fk_pesanan_user FOREIGN KEY (id_user) REFERENCES users (id_user)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 7. detail_pesanan ----------
CREATE TABLE IF NOT EXISTS detail_pesanan (
    id_detail    INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_pesanan   INT(11) NOT NULL,
    id_alat      INT(11) NOT NULL,
    jumlah       INT(11) NOT NULL,
    harga_satuan INT(11) NOT NULL,
    subtotal     INT(11) NOT NULL,
    KEY idx_detail_pesanan (id_pesanan),
    KEY idx_detail_alat (id_alat),
    CONSTRAINT fk_detail_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan (id_pesanan) ON DELETE CASCADE,
    CONSTRAINT fk_detail_alat FOREIGN KEY (id_alat) REFERENCES peralatan (id_alat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 8. pembayaran ----------
CREATE TABLE IF NOT EXISTS pembayaran (
    id_pembayaran INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_pesanan    INT(11) NOT NULL,
    metode_bayar  ENUM('Bank','QRIS') NOT NULL,
    tgl_bayar     DATE NOT NULL,
    jumlah_bayar  INT(11) NOT NULL,
    foto_bukti    VARCHAR(255),
    catatan_admin VARCHAR(190) NULL,
    KEY idx_pembayaran_pesanan (id_pesanan),
    CONSTRAINT fk_pembayaran_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan (id_pesanan) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 9. token_ingat (tabel baru untuk fitur "ingat saya") ----------
CREATE TABLE IF NOT EXISTS token_ingat (
    id_token       INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_user        INT(11) NOT NULL,
    selector       VARCHAR(32) NOT NULL,
    validator_hash CHAR(64) NOT NULL,
    kedaluwarsa    DATETIME NOT NULL,
    UNIQUE KEY uq_token_selector (selector),
    KEY idx_token_user (id_user),
    CONSTRAINT fk_token_user FOREIGN KEY (id_user) REFERENCES users (id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DATA AWAL
-- =====================================================================

INSERT IGNORE INTO users (id_user, nama_lengkap, email, no_hp, no_ktp, alamat, password, role) VALUES
(1, 'Admin Sibolangtim', 'admin@sibolangtim.test', '0838-1846-4844', '0000000000000000', 'Gudang Sibolangtim, Air Tawar, Kec. Padang Utara, Kota Padang, Sumatera Barat 25111', '$2y$10$qHGKPJebHf.8KgTv1NOlSOxhYHh9V0jPoj933KoiK9EqONDKp8yjm', 'admin');

INSERT IGNORE INTO kategori (id_kategori, nama_kategori) VALUES
(1, 'Tenda'), (2, 'Tas & Carrier'), (3, 'Sleeping Bag'), (4, 'Alat Masak'), (5, 'Matras'), (6, 'Kompor'), (7, 'Sepatu & Jaket');

INSERT IGNORE INTO peralatan (id_alat, id_kategori, nama_alat, deskripsi, kapasitas, ukuran, bentuk, jaminan, denda_per_hari, harga_per_hari, stok) VALUES
(1, 1, 'Tenda Dome 2 Orang Double Layer', 'Tenda dome ringan untuk dua orang dengan flysheet terpisah, cocok untuk pendakian 2 hari 1 malam. Flysheet PU 3000 mm, frame fiberglass, bobot 2,6 kg, dicek kebocoran dan kelengkapan pasak sebelum disewakan.', '2 orang', '210 x 130 x 100 cm', 'Dome double layer', 'KTP asli', 35000, 35000, 5),
(2, 1, 'Tenda Dome 4 Orang', 'Tenda kapasitas empat orang dengan dua ventilasi atas dan vestibule lebar untuk empat tas carrier. Flysheet PU 3000 mm, frame fiberglass, bobot 4,2 kg.', '4 orang', '240 x 210 x 130 cm', 'Dome double layer', 'KTP asli', 60000, 60000, 4),
(3, 1, 'Tenda Ultralight 1 Orang', 'Tenda satu orang berbahan silnylon untuk pendaki solo yang mengejar bobot ringan. Satu frame aluminium, pemasangan cepat, bobot 1,3 kg.', '1 orang', '210 x 90 x 105 cm', 'Dome ultralight', 'KTP asli dan SIM asli', 45000, 45000, 2),
(4, 2, 'Carrier 60 Liter', 'Carrier 60 liter untuk pendakian 2 sampai 3 hari. Rangka internal aluminium, back system bisa diatur sesuai panjang punggung, lengkap dengan rain cover. Bobot 1,9 kg.', '60 liter', '70 x 32 x 24 cm', 'Rangka internal', 'KTP asli', 30000, 30000, 6),
(5, 2, 'Carrier 80 Liter', 'Carrier besar untuk ekspedisi panjang atau membawa perlengkapan kelompok. Pinggang dan bahu berbusa tebal, tiga kantong samping, rain cover. Bobot 2,4 kg.', '80 liter', '78 x 34 x 26 cm', 'Rangka internal', 'KTP asli', 40000, 40000, 3),
(6, 2, 'Daypack 25 Liter', 'Tas harian untuk tektok atau membawa air dan jas hujan saat summit. Ada slot reservoir 2 liter dan rain cover. Bobot 0,9 kg.', '25 liter', '50 x 28 x 18 cm', 'Daypack', 'KTP asli', 15000, 15000, 6),
(7, 3, 'Sleeping Bag Polar Mummy', 'Sleeping bag polar model mummy dengan penutup kepala, suhu nyaman sekitar 10 derajat C, bobot 1,3 kg. Dicuci dan dijemur setiap selesai disewa.', '1 orang', '210 x 80 cm', 'Mummy', 'KTP asli', 20000, 20000, 8),
(8, 3, 'Sleeping Bag Bulu Angsa 0 Derajat', 'Sleeping bag hangat untuk gunung di atas 3000 mdpl, suhu nyaman 0 derajat C. Ringan 1,1 kg dan bisa dikompres ke ukuran kecil.', '1 orang', '215 x 80 cm', 'Mummy', 'KTP asli dan SIM asli', 45000, 45000, 2),
(9, 4, 'Nesting Aluminium 4 Pcs', 'Satu set panci bersusun dengan wajan kecil dan tutup, cukup untuk memasak mi dan nasi untuk dua sampai tiga orang. Pegangan lipat, bobot 0,6 kg.', '2 sampai 3 orang', 'diameter 18 cm', 'Nesting 4 pcs', 'KTP asli', 15000, 15000, 7),
(10, 4, 'Set Masak Kelompok 6 Orang', 'Dua panci besar, wajan, sendok sayur, dan spatula untuk kelompok. Stainless steel, muat di dalam carrier 60 liter. Bobot 2,1 kg.', '5 sampai 6 orang', 'diameter 24 cm', 'Set panci kelompok', 'KTP asli', 30000, 30000, 3),
(11, 5, 'Matras Gulung Aluminium Foil', 'Matras busa gulung 8 mm dengan lapisan aluminium foil untuk menahan dingin dari tanah. Dilap dan didesinfeksi setelah dipakai. Bobot 0,25 kg.', '1 orang', '180 x 60 x 0,8 cm', 'Gulung', 'KTP asli', 8000, 8000, 12),
(12, 5, 'Matras Tiup Self-Inflating', 'Matras tiup tebal 5 cm yang mengembang sendiri, lebih empuk untuk punggung. Disewakan lengkap dengan kantong dan alat tambal. Bobot 0,95 kg.', '1 orang', '190 x 60 x 5 cm', 'Self-inflating', 'KTP asli', 25000, 25000, 4),
(13, 6, 'Kompor Gas Portable Windproof', 'Kompor gas kecil dengan pelindung angin dan pemantik otomatis, output 2800 W, bobot 0,35 kg. Tabung gas tidak termasuk dan dijual terpisah di gudang.', '1 sampai 4 orang', '12 x 8 x 8 cm (dilipat)', 'Portable windproof', 'KTP asli', 15000, 15000, 8),
(14, 6, 'Kompor Spiritus Set', 'Set kompor spiritus dengan panci 1 liter, wajan, dan pelindung angin. Tanpa tabung gas sehingga aman dibawa di bagasi pesawat. Bobot 0,8 kg.', '2 sampai 3 orang', 'diameter 18 cm', 'Set spiritus', 'KTP asli', 20000, 20000, 3),
(15, 7, 'Sepatu Gunung Mid Waterproof', 'Sepatu gunung model mid dengan membran waterproof dan sol karet bergerigi. Ukuran EU 39 sampai 44, pilih ukuran saat pengambilan. Bobot 1,2 kg sepasang.', '1 pasang', 'EU 39 sampai 44', 'Mid-cut', 'KTP asli', 40000, 40000, 6),
(16, 7, 'Jaket Windbreaker Waterproof', 'Jaket tipis tahan angin dan gerimis (5000 mm, seam taped), hood bisa dilepas, bisa dilipat ke kantong sendiri. Ukuran M, L, dan XL.', '1 orang', 'M, L, XL', 'Windbreaker', 'KTP asli', 20000, 20000, 9),
(17, 7, 'Jaket Fleece Tebal', 'Fleece tebal 300 gsm untuk lapisan tengah di camp dan saat summit. Hangat, cepat kering, resleting penuh, kantong tangan ber-zip. Ukuran M, L, dan XL.', '1 orang', 'M, L, XL', 'Fleece', 'KTP asli', 15000, 15000, 8);

-- Nama berkas foto. 
INSERT IGNORE INTO foto_peralatan (id_foto, id_alat, nama_file, is_utama) VALUES
(1, 1, 'tenda-dome-2-orang.jpg', 1), (2, 2, 'tenda-dome-4-orang.jpg', 1), (3, 3, 'tenda-ultralight-1-orang.jpg', 1),
(4, 4, 'carrier-60-liter.jpg', 1), (5, 5, 'carrier-80-liter.jpg', 1), (6, 6, 'daypack-25-liter.jpg', 1),
(7, 7, 'sleeping-bag-polar.jpg', 1), (8, 8, 'sleeping-bag-bulu-angsa.jpg', 1),
(9, 9, 'nesting-aluminium.jpg', 1), (10, 10, 'set-masak-kelompok.jpg', 1),
(11, 11, 'matras-gulung.jpg', 1), (12, 12, 'matras-tiup.jpg', 1),
(13, 13, 'kompor-gas-portable.jpg', 1), (14, 14, 'kompor-spiritus.jpg', 1),
(15, 15, 'sepatu-gunung.jpg', 1), (16, 16, 'jaket-windbreaker.jpg', 1), (17, 17, 'jaket-fleece.jpg', 1);
