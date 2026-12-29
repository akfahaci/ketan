<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Musim tanam per lahan, dari perencanaan sampai pascapanen. */
class Musim extends Migration
{
    // Kegiatan, panen, dan biaya masuk ke sebuah musim dari lahan dan tanggalnya, jadi catatan lama ikut terbaca.
    private const TABEL = [
        'musim' => "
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
            CONSTRAINT fk_musim_komoditas FOREIGN KEY (komoditas_id) REFERENCES komoditas (id)",
    ];

    /** Dipakai juga oleh buat-sql.php. */
    private const UBAH = [
        "ALTER TABLE kegiatan MODIFY jenis ENUM('Perencanaan','Olah tanah','Penyemaian','Tanam','Pemupukan','Penyiangan','Pengendalian hama','Pengairan','Panen','Pascapanen','Penyuluhan','Pertemuan','Lainnya') NOT NULL",
    ];

    public function up(): void
    {
        foreach (self::TABEL as $nama => $kolom) {
            $this->db->query('CREATE TABLE ' . $this->db->prefixTable($nama) . " ({$kolom}) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        }
        foreach (self::UBAH as $sql) {
            $this->db->query($sql);
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('musim', true);
        $this->db->query("UPDATE kegiatan SET jenis = 'Lainnya' WHERE jenis IN ('Perencanaan','Penyemaian','Penyiangan','Pascapanen')");
        $this->db->query("ALTER TABLE kegiatan MODIFY jenis ENUM('Olah tanah','Tanam','Pemupukan','Pengendalian hama','Pengairan','Panen','Penyuluhan','Pertemuan','Lainnya') NOT NULL");
    }
}
