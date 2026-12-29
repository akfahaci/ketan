<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Dokumentasi kegiatan berfoto. Setiap kegiatan milik satu petani atau satu kelompok tani. */
class Kegiatan extends Migration
{
    private const TABEL = [
        'kegiatan' => "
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
            CONSTRAINT fk_kegiatan_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna (id) ON DELETE SET NULL",

        // Berkas fotonya ada di writable/uploads/kegiatan.
        'kegiatan_foto' => "
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            kegiatan_id INT UNSIGNED NOT NULL,
            berkas VARCHAR(60) NOT NULL UNIQUE,
            created_at DATETIME NULL,
            CONSTRAINT fk_foto_kegiatan FOREIGN KEY (kegiatan_id) REFERENCES kegiatan (id) ON DELETE CASCADE",
    ];

    public function up(): void
    {
        foreach (self::TABEL as $nama => $kolom) {
            $this->db->query('CREATE TABLE ' . $this->db->prefixTable($nama) . " ({$kolom}) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('kegiatan_foto', true);
        $this->forge->dropTable('kegiatan', true);
    }
}
