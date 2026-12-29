-- KETAN (Sistem Informasi Ketahanan Pangan).
-- Impor ke basis data kosong bernama ketan lewat phpMyAdmin. Sesudahnya buka alamat KETAN untuk membuat akun admin.
-- Urutan tabel penting: tabel yang dirujuk harus dibuat lebih dulu.

SET NAMES utf8mb4;

CREATE TABLE kelompok_tani (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL UNIQUE,
    ketua VARCHAR(100) NULL,
    desa VARCHAR(80) NULL,
    kecamatan VARCHAR(80) NULL,
    created_at DATETIME NULL, updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE komoditas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(80) NOT NULL UNIQUE,
    kategori ENUM('Tanaman pangan','Hortikultura','Perkebunan','Lainnya') NOT NULL DEFAULT 'Tanaman pangan',
    created_at DATETIME NULL, updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE sumber_modal (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL UNIQUE,
    jenis ENUM('Bank','Koperasi','Pemerintah','Investor','Lainnya') NOT NULL,
    kontak VARCHAR(100) NULL,
    created_at DATETIME NULL, updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE petani (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nik CHAR(16) NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('Laki-laki','Perempuan') NOT NULL,
    tanggal_lahir DATE NULL,
    no_hp VARCHAR(20) NULL,
    alamat VARCHAR(200) NULL,
    desa VARCHAR(80) NOT NULL,
    kecamatan VARCHAR(80) NOT NULL,
    kabupaten VARCHAR(80) NOT NULL,
    kelompok_id INT UNSIGNED NULL,
    status ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
    catatan TEXT NULL,
    created_at DATETIME NULL, updated_at DATETIME NULL,
    KEY petani_nama (nama), KEY petani_desa (desa),
    CONSTRAINT fk_petani_kelompok FOREIGN KEY (kelompok_id) REFERENCES kelompok_tani (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE lahan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    petani_id INT UNSIGNED NOT NULL,
    nama VARCHAR(100) NOT NULL,
    luas_ha DECIMAL(10,4) NOT NULL,
    jenis ENUM('Sawah irigasi','Sawah tadah hujan','Tegalan','Kebun','Pekarangan','Lainnya') NOT NULL,
    kepemilikan ENUM('Milik sendiri','Sewa','Bagi hasil','Lainnya') NOT NULL,
    komoditas_id INT UNSIGNED NULL,
    desa VARCHAR(80) NOT NULL,
    kecamatan VARCHAR(80) NOT NULL,
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    catatan TEXT NULL,
    created_at DATETIME NULL, updated_at DATETIME NULL,
    KEY lahan_desa (desa),
    CONSTRAINT fk_lahan_petani FOREIGN KEY (petani_id) REFERENCES petani (id),
    CONSTRAINT fk_lahan_komoditas FOREIGN KEY (komoditas_id) REFERENCES komoditas (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE panen (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lahan_id INT UNSIGNED NOT NULL,
    petani_id INT UNSIGNED NOT NULL,
    komoditas_id INT UNSIGNED NOT NULL,
    tanggal_tanam DATE NULL,
    tanggal_panen DATE NOT NULL,
    luas_panen_ha DECIMAL(10,4) NOT NULL,
    jumlah_kg DECIMAL(12,2) NOT NULL,
    mutu ENUM('A','B','C') NULL,
    harga_per_kg INT UNSIGNED NULL,
    nilai BIGINT UNSIGNED GENERATED ALWAYS AS (ROUND(jumlah_kg * COALESCE(harga_per_kg, 0))) STORED,
    catatan TEXT NULL,
    created_at DATETIME NULL, updated_at DATETIME NULL,
    KEY panen_tanggal (tanggal_panen),
    CONSTRAINT fk_panen_lahan FOREIGN KEY (lahan_id) REFERENCES lahan (id),
    CONSTRAINT fk_panen_petani FOREIGN KEY (petani_id) REFERENCES petani (id),
    CONSTRAINT fk_panen_komoditas FOREIGN KEY (komoditas_id) REFERENCES komoditas (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE pemodalan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    petani_id INT UNSIGNED NOT NULL,
    lahan_id INT UNSIGNED NULL,
    sumber_id INT UNSIGNED NOT NULL,
    skema ENUM('Pinjaman','Bagi hasil','Hibah') NOT NULL,
    tujuan VARCHAR(200) NOT NULL,
    jumlah_diajukan BIGINT UNSIGNED NOT NULL,
    jumlah_disetujui BIGINT UNSIGNED NULL,
    persen DECIMAL(5,2) NOT NULL DEFAULT 0,
    tenor_bulan SMALLINT UNSIGNED NOT NULL,
    tanggal_pengajuan DATE NOT NULL,
    tanggal_putusan DATE NULL,
    tanggal_cair DATE NULL,
    jatuh_tempo DATE NULL,
    status ENUM('Diajukan','Disetujui','Ditolak','Dicairkan','Lunas') NOT NULL DEFAULT 'Diajukan',
    catatan_putusan VARCHAR(200) NULL,
    kewajiban BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN skema = 'Pinjaman' THEN ROUND(COALESCE(jumlah_disetujui, 0) * (1 + persen / 100)) END) STORED,
    created_at DATETIME NULL, updated_at DATETIME NULL,
    KEY pemodalan_status (status, jatuh_tempo),
    CONSTRAINT fk_modal_petani FOREIGN KEY (petani_id) REFERENCES petani (id),
    CONSTRAINT fk_modal_lahan FOREIGN KEY (lahan_id) REFERENCES lahan (id),
    CONSTRAINT fk_modal_sumber FOREIGN KEY (sumber_id) REFERENCES sumber_modal (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE pengguna (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    sandi VARCHAR(255) NOT NULL,
    peran ENUM('admin','petugas','petani') NOT NULL,
    petani_id INT UNSIGNED NULL UNIQUE,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    masuk_terakhir DATETIME NULL,
    created_at DATETIME NULL, updated_at DATETIME NULL,
    CONSTRAINT fk_pengguna_petani FOREIGN KEY (petani_id) REFERENCES petani (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE angsuran (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pemodalan_id INT UNSIGNED NOT NULL,
    tanggal DATE NOT NULL,
    jumlah BIGINT UNSIGNED NOT NULL,
    cara ENUM('Tunai','Transfer','Hasil panen') NOT NULL,
    catatan VARCHAR(200) NULL,
    pengguna_id INT UNSIGNED NULL,
    created_at DATETIME NULL, updated_at DATETIME NULL,
    CONSTRAINT fk_angsuran_modal FOREIGN KEY (pemodalan_id) REFERENCES pemodalan (id) ON DELETE CASCADE,
    CONSTRAINT fk_angsuran_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE riwayat (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pengguna_id INT UNSIGNED NULL,
    aksi VARCHAR(40) NOT NULL,
    objek VARCHAR(40) NOT NULL,
    objek_id INT UNSIGNED NULL,
    keterangan VARCHAR(200) NULL,
    created_at DATETIME NOT NULL,
    KEY riwayat_waktu (created_at),
    CONSTRAINT fk_riwayat_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE biaya (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lahan_id INT UNSIGNED NOT NULL,
    petani_id INT UNSIGNED NOT NULL,
    komoditas_id INT UNSIGNED NULL,
    tanggal DATE NOT NULL,
    jenis ENUM('Benih','Pupuk','Pestisida','Tenaga kerja','Alat dan mesin','Pengairan','Sewa lahan','Angkutan','Lainnya') NOT NULL,
    jumlah BIGINT UNSIGNED NOT NULL,
    catatan VARCHAR(200) NULL,
    created_at DATETIME NULL, updated_at DATETIME NULL,
    KEY biaya_tanggal (tanggal),
    CONSTRAINT fk_biaya_lahan FOREIGN KEY (lahan_id) REFERENCES lahan (id),
    CONSTRAINT fk_biaya_petani FOREIGN KEY (petani_id) REFERENCES petani (id),
    CONSTRAINT fk_biaya_komoditas FOREIGN KEY (komoditas_id) REFERENCES komoditas (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE kegiatan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    petani_id INT UNSIGNED NULL,
    kelompok_id INT UNSIGNED NULL,
    lahan_id INT UNSIGNED NULL,
    tanggal DATE NOT NULL,
    jenis ENUM('Olah tanah','Tanam','Pemupukan','Pengendalian hama','Pengairan','Panen','Penyuluhan','Pertemuan','Lainnya') NOT NULL,
    judul VARCHAR(120) NOT NULL,
    uraian TEXT NULL,
    pengguna_id INT UNSIGNED NULL,
    created_at DATETIME NULL, updated_at DATETIME NULL,
    KEY kegiatan_tanggal (tanggal),
    CONSTRAINT fk_kegiatan_petani FOREIGN KEY (petani_id) REFERENCES petani (id),
    CONSTRAINT fk_kegiatan_kelompok FOREIGN KEY (kelompok_id) REFERENCES kelompok_tani (id),
    CONSTRAINT fk_kegiatan_lahan FOREIGN KEY (lahan_id) REFERENCES lahan (id),
    CONSTRAINT fk_kegiatan_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE kegiatan_foto (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kegiatan_id INT UNSIGNED NOT NULL,
    berkas VARCHAR(60) NOT NULL UNIQUE,
    created_at DATETIME NULL,
    CONSTRAINT fk_foto_kegiatan FOREIGN KEY (kegiatan_id) REFERENCES kegiatan (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE musim (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lahan_id INT UNSIGNED NOT NULL,
    petani_id INT UNSIGNED NOT NULL,
    komoditas_id INT UNSIGNED NOT NULL,
    tanggal_mulai DATE NOT NULL,
    rencana_tanam DATE NULL,
    rencana_panen DATE NULL,
    target_kg DECIMAL(12,2) NULL,
    rencana_biaya BIGINT UNSIGNED NULL,
    tanggal_selesai DATE NULL,
    catatan TEXT NULL,
    created_at DATETIME NULL, updated_at DATETIME NULL,
    KEY musim_lahan (lahan_id, tanggal_mulai),
    CONSTRAINT fk_musim_lahan FOREIGN KEY (lahan_id) REFERENCES lahan (id),
    CONSTRAINT fk_musim_petani FOREIGN KEY (petani_id) REFERENCES petani (id),
    CONSTRAINT fk_musim_komoditas FOREIGN KEY (komoditas_id) REFERENCES komoditas (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE musim_rencana (
    musim_id INT UNSIGNED NOT NULL,
    tahap TINYINT UNSIGNED NOT NULL,
    jumlah BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (musim_id, tahap),
    CONSTRAINT fk_rencana_musim FOREIGN KEY (musim_id) REFERENCES musim (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE pemodalan_tahap (
    pemodalan_id INT UNSIGNED NOT NULL,
    tahap TINYINT UNSIGNED NOT NULL,
    jumlah BIGINT UNSIGNED NOT NULL,
    disetujui BIGINT UNSIGNED NULL,
    tanggal_cair DATE NULL,
    PRIMARY KEY (pemodalan_id, tahap),
    CONSTRAINT fk_tahap_modal FOREIGN KEY (pemodalan_id) REFERENCES pemodalan (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE kas_modal (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE NOT NULL,
    jenis ENUM('Modal masuk','Modal keluar','Pencairan','Pembayaran') NOT NULL,
    jumlah BIGINT UNSIGNED NOT NULL,
    keterangan VARCHAR(200) NULL,
    pemodalan_id INT UNSIGNED NULL,
    angsuran_id INT UNSIGNED NULL,
    pengguna_id INT UNSIGNED NULL,
    created_at DATETIME NULL, updated_at DATETIME NULL,
    KEY kas_tanggal (tanggal),
    CONSTRAINT fk_kas_modal FOREIGN KEY (pemodalan_id) REFERENCES pemodalan (id),
    CONSTRAINT fk_kas_angsuran FOREIGN KEY (angsuran_id) REFERENCES angsuran (id) ON DELETE CASCADE,
    CONSTRAINT fk_kas_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE kegiatan_foto
    MODIFY kegiatan_id INT UNSIGNED NULL,
    ADD panen_id INT UNSIGNED NULL AFTER kegiatan_id,
    ADD biaya_id INT UNSIGNED NULL AFTER panen_id,
    ADD CONSTRAINT fk_foto_panen FOREIGN KEY (panen_id) REFERENCES panen (id) ON DELETE CASCADE,
    ADD CONSTRAINT fk_foto_biaya FOREIGN KEY (biaya_id) REFERENCES biaya (id) ON DELETE CASCADE;

ALTER TABLE kegiatan MODIFY jenis ENUM('Perencanaan','Olah tanah','Penyemaian','Tanam','Pemupukan','Penyiangan','Pengendalian hama','Pengairan','Panen','Pascapanen','Penyuluhan','Pertemuan','Lainnya') NOT NULL;

ALTER TABLE biaya ADD tahap TINYINT UNSIGNED NULL AFTER jenis;

ALTER TABLE pemodalan ADD musim_id INT UNSIGNED NULL AFTER lahan_id, ADD jumlah_cair BIGINT UNSIGNED NULL AFTER jumlah_disetujui, ADD alasan_sekaligus VARCHAR(200) NULL AFTER catatan_putusan,
    ADD CONSTRAINT fk_modal_musim FOREIGN KEY (musim_id) REFERENCES musim (id);

UPDATE pemodalan SET jumlah_cair = jumlah_disetujui WHERE tanggal_cair IS NOT NULL;

ALTER TABLE pemodalan DROP COLUMN kewajiban;

ALTER TABLE pemodalan ADD kewajiban BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN skema = 'Pinjaman' THEN ROUND(COALESCE(jumlah_cair, 0) * (1 + persen / 100)) END) STORED AFTER alasan_sekaligus;

ALTER TABLE kelompok_tani ADD pagu BIGINT UNSIGNED NULL AFTER kecamatan;

ALTER TABLE pemodalan MODIFY sumber_id INT UNSIGNED NULL, ADD pengaju_id INT UNSIGNED NULL AFTER sumber_id,
    ADD CONSTRAINT fk_modal_pengaju FOREIGN KEY (pengaju_id) REFERENCES pengguna (id) ON DELETE SET NULL;

INSERT INTO komoditas (nama, kategori, created_at, updated_at) VALUES
    ('Padi', 'Tanaman pangan', NOW(), NOW()),
    ('Padi ketan', 'Tanaman pangan', NOW(), NOW()),
    ('Jagung', 'Tanaman pangan', NOW(), NOW()),
    ('Kedelai', 'Tanaman pangan', NOW(), NOW()),
    ('Ubi kayu', 'Tanaman pangan', NOW(), NOW()),
    ('Ubi jalar', 'Tanaman pangan', NOW(), NOW()),
    ('Cabai', 'Hortikultura', NOW(), NOW()),
    ('Bawang merah', 'Hortikultura', NOW(), NOW());

INSERT INTO sumber_modal (nama, jenis, created_at, updated_at) VALUES
    ('KUR (bank penyalur)', 'Bank', NOW(), NOW()),
    ('Koperasi tani', 'Koperasi', NOW(), NOW()),
    ('Bantuan pemerintah', 'Pemerintah', NOW(), NOW()),
    ('Investor mitra', 'Investor', NOW(), NOW());

CREATE TABLE migrations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    version VARCHAR(255) NOT NULL,
    class VARCHAR(255) NOT NULL,
    `group` VARCHAR(255) NOT NULL,
    namespace VARCHAR(255) NOT NULL,
    time INT NOT NULL,
    batch INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO migrations (version, class, `group`, namespace, time, batch) VALUES
    ('2026-12-29-000001', 'App\\Database\\Migrations\\TahapPertama', 'default', 'App', UNIX_TIMESTAMP(), 1),
    ('2026-12-29-000002', 'App\\Database\\Migrations\\Biaya', 'default', 'App', UNIX_TIMESTAMP(), 1),
    ('2026-12-29-000003', 'App\\Database\\Migrations\\Kegiatan', 'default', 'App', UNIX_TIMESTAMP(), 1),
    ('2026-12-29-000004', 'App\\Database\\Migrations\\FotoPerCatatan', 'default', 'App', UNIX_TIMESTAMP(), 1),
    ('2026-12-29-000005', 'App\\Database\\Migrations\\Musim', 'default', 'App', UNIX_TIMESTAMP(), 1),
    ('2026-12-29-000006', 'App\\Database\\Migrations\\BiayaTahap', 'default', 'App', UNIX_TIMESTAMP(), 1),
    ('2026-12-29-000007', 'App\\Database\\Migrations\\KasModal', 'default', 'App', UNIX_TIMESTAMP(), 1);
