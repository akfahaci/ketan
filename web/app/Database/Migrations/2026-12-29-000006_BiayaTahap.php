<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Rencana biaya setiap tahap musim, dan pengajuan serta pencairan modal menurut tahapnya. */
class BiayaTahap extends Migration
{
    private const TABEL = [
        'musim_rencana' => "
            musim_id INT UNSIGNED NOT NULL,
            tahap TINYINT UNSIGNED NOT NULL,
            jumlah BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (musim_id, tahap),
            CONSTRAINT fk_rencana_musim FOREIGN KEY (musim_id) REFERENCES musim (id) ON DELETE CASCADE",

        'pemodalan_tahap' => "
            pemodalan_id INT UNSIGNED NOT NULL,
            tahap TINYINT UNSIGNED NOT NULL,
            jumlah BIGINT UNSIGNED NOT NULL,
            disetujui BIGINT UNSIGNED NULL,
            tanggal_cair DATE NULL,
            PRIMARY KEY (pemodalan_id, tahap),
            CONSTRAINT fk_tahap_modal FOREIGN KEY (pemodalan_id) REFERENCES pemodalan (id) ON DELETE CASCADE",
    ];

    /** Dipakai juga oleh buat-sql.php. Catatan lama tetap berlaku dengan tahap dan musim kosong. */
    private const UBAH = [
        'ALTER TABLE biaya ADD tahap TINYINT UNSIGNED NULL AFTER jenis',
        'ALTER TABLE pemodalan ADD musim_id INT UNSIGNED NULL AFTER lahan_id, ADD jumlah_cair BIGINT UNSIGNED NULL AFTER jumlah_disetujui, ADD alasan_sekaligus VARCHAR(200) NULL AFTER catatan_putusan,
            ADD CONSTRAINT fk_modal_musim FOREIGN KEY (musim_id) REFERENCES musim (id)',
        'UPDATE pemodalan SET jumlah_cair = jumlah_disetujui WHERE tanggal_cair IS NOT NULL',
        // Kewajiban dihitung dari uang yang sudah cair, sebab modal per tahap cair sedikit demi sedikit.
        'ALTER TABLE pemodalan DROP COLUMN kewajiban',
        "ALTER TABLE pemodalan ADD kewajiban BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN skema = 'Pinjaman' THEN ROUND(COALESCE(jumlah_cair, 0) * (1 + persen / 100)) END) STORED AFTER alasan_sekaligus",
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
        $this->db->query('ALTER TABLE pemodalan DROP COLUMN kewajiban');
        $this->db->query("ALTER TABLE pemodalan ADD kewajiban BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN skema = 'Pinjaman' THEN ROUND(COALESCE(jumlah_disetujui, 0) * (1 + persen / 100)) END) STORED AFTER catatan_putusan");
        $this->db->query('ALTER TABLE pemodalan DROP FOREIGN KEY fk_modal_musim, DROP COLUMN musim_id, DROP COLUMN jumlah_cair, DROP COLUMN alasan_sekaligus');
        $this->db->query('ALTER TABLE biaya DROP COLUMN tahap');
        $this->forge->dropTable('pemodalan_tahap', true);
        $this->forge->dropTable('musim_rencana', true);
    }
}
