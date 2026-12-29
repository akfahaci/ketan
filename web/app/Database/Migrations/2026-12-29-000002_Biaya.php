<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Biaya usaha tani, dipakai laporan laba rugi. */
class Biaya extends Migration
{
    // petani_id disimpan juga di sini, sebab lahan bisa berpindah penggarap sesudah biaya dicatat.
    private const TABEL = [
        'biaya' => "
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
            CONSTRAINT fk_biaya_komoditas FOREIGN KEY (komoditas_id) REFERENCES komoditas (id)",
    ];

    public function up(): void
    {
        foreach (self::TABEL as $nama => $kolom) {
            $this->db->query('CREATE TABLE ' . $this->db->prefixTable($nama) . " ({$kolom}) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('biaya', true);
    }
}
