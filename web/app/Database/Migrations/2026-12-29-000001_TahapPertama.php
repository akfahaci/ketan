<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Tahap pertama KETAN: petani, lahan, hasil panen, dan pemodalan. */
class TahapPertama extends Migration
{
    private const TABEL = [
        'kelompok_tani' => "
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(100) NOT NULL UNIQUE,
            ketua VARCHAR(100) NULL,
            desa VARCHAR(80) NULL,
            kecamatan VARCHAR(80) NULL,
            created_at DATETIME NULL, updated_at DATETIME NULL",

        'komoditas' => "
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(80) NOT NULL UNIQUE,
            kategori ENUM('Tanaman pangan','Hortikultura','Perkebunan','Lainnya') NOT NULL DEFAULT 'Tanaman pangan',
            created_at DATETIME NULL, updated_at DATETIME NULL",

        'sumber_modal' => "
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(100) NOT NULL UNIQUE,
            jenis ENUM('Bank','Koperasi','Pemerintah','Investor','Lainnya') NOT NULL,
            kontak VARCHAR(100) NULL,
            created_at DATETIME NULL, updated_at DATETIME NULL",

        'petani' => "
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
            CONSTRAINT fk_petani_kelompok FOREIGN KEY (kelompok_id) REFERENCES kelompok_tani (id)",

        'lahan' => "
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
            CONSTRAINT fk_lahan_komoditas FOREIGN KEY (komoditas_id) REFERENCES komoditas (id)",

        // petani_id disimpan juga di sini, sebab lahan bisa berpindah penggarap sesudah panen dicatat.
        'panen' => "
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
            CONSTRAINT fk_panen_komoditas FOREIGN KEY (komoditas_id) REFERENCES komoditas (id)",

        // kewajiban hanya pasti pada pinjaman. Bagi hasil bergantung panen, hibah tidak dikembalikan.
        'pemodalan' => "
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
            CONSTRAINT fk_modal_sumber FOREIGN KEY (sumber_id) REFERENCES sumber_modal (id)",

        'pengguna' => "
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(100) NOT NULL,
            email VARCHAR(120) NOT NULL UNIQUE,
            sandi VARCHAR(255) NOT NULL,
            peran ENUM('admin','petugas','petani') NOT NULL,
            petani_id INT UNSIGNED NULL UNIQUE,
            aktif TINYINT(1) NOT NULL DEFAULT 1,
            masuk_terakhir DATETIME NULL,
            created_at DATETIME NULL, updated_at DATETIME NULL,
            CONSTRAINT fk_pengguna_petani FOREIGN KEY (petani_id) REFERENCES petani (id)",

        'angsuran' => "
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            pemodalan_id INT UNSIGNED NOT NULL,
            tanggal DATE NOT NULL,
            jumlah BIGINT UNSIGNED NOT NULL,
            cara ENUM('Tunai','Transfer','Hasil panen') NOT NULL,
            catatan VARCHAR(200) NULL,
            pengguna_id INT UNSIGNED NULL,
            created_at DATETIME NULL, updated_at DATETIME NULL,
            CONSTRAINT fk_angsuran_modal FOREIGN KEY (pemodalan_id) REFERENCES pemodalan (id) ON DELETE CASCADE,
            CONSTRAINT fk_angsuran_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna (id) ON DELETE SET NULL",

        'riwayat' => "
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            pengguna_id INT UNSIGNED NULL,
            aksi VARCHAR(40) NOT NULL,
            objek VARCHAR(40) NOT NULL,
            objek_id INT UNSIGNED NULL,
            keterangan VARCHAR(200) NULL,
            created_at DATETIME NOT NULL,
            KEY riwayat_waktu (created_at),
            CONSTRAINT fk_riwayat_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna (id) ON DELETE SET NULL",
    ];

    public function up(): void
    {
        foreach (self::TABEL as $nama => $kolom) {
            $this->db->query('CREATE TABLE ' . $this->db->prefixTable($nama) . " ({$kolom}) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        }

        $waktu = date('Y-m-d H:i:s');
        $isi   = static fn (array $baris) => array_map(static fn ($b) => $b + ['created_at' => $waktu, 'updated_at' => $waktu], $baris);

        $this->db->table('komoditas')->insertBatch($isi([
            ['nama' => 'Padi', 'kategori' => 'Tanaman pangan'],
            ['nama' => 'Padi ketan', 'kategori' => 'Tanaman pangan'],
            ['nama' => 'Jagung', 'kategori' => 'Tanaman pangan'],
            ['nama' => 'Kedelai', 'kategori' => 'Tanaman pangan'],
            ['nama' => 'Ubi kayu', 'kategori' => 'Tanaman pangan'],
            ['nama' => 'Ubi jalar', 'kategori' => 'Tanaman pangan'],
            ['nama' => 'Cabai', 'kategori' => 'Hortikultura'],
            ['nama' => 'Bawang merah', 'kategori' => 'Hortikultura'],
        ]));
        $this->db->table('sumber_modal')->insertBatch($isi([
            ['nama' => 'KUR (bank penyalur)', 'jenis' => 'Bank'],
            ['nama' => 'Koperasi tani', 'jenis' => 'Koperasi'],
            ['nama' => 'Bantuan pemerintah', 'jenis' => 'Pemerintah'],
            ['nama' => 'Investor mitra', 'jenis' => 'Investor'],
        ]));
    }

    public function down(): void
    {
        foreach (array_reverse(array_keys(self::TABEL)) as $nama) {
            $this->forge->dropTable($nama, true);
        }
    }
}
