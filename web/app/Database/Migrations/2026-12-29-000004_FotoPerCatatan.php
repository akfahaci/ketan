<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Foto bisa menempel di catatan panen dan biaya, tidak hanya di tabel kegiatan. Foto lama tetap di tempatnya. */
class FotoPerCatatan extends Migration
{
    private const TABEL = [];

    /** Dipakai juga oleh buat-sql.php. */
    private const UBAH = [
        'ALTER TABLE kegiatan_foto
            MODIFY kegiatan_id INT UNSIGNED NULL,
            ADD panen_id INT UNSIGNED NULL AFTER kegiatan_id,
            ADD biaya_id INT UNSIGNED NULL AFTER panen_id,
            ADD CONSTRAINT fk_foto_panen FOREIGN KEY (panen_id) REFERENCES panen (id) ON DELETE CASCADE,
            ADD CONSTRAINT fk_foto_biaya FOREIGN KEY (biaya_id) REFERENCES biaya (id) ON DELETE CASCADE',
    ];

    public function up(): void
    {
        foreach (self::UBAH as $sql) {
            $this->db->query($sql);
        }
    }

    public function down(): void
    {
        $this->db->query('DELETE FROM kegiatan_foto WHERE kegiatan_id IS NULL');
        $this->db->query('ALTER TABLE kegiatan_foto DROP FOREIGN KEY fk_foto_panen, DROP FOREIGN KEY fk_foto_biaya');
        $this->db->query('ALTER TABLE kegiatan_foto DROP COLUMN panen_id, DROP COLUMN biaya_id, MODIFY kegiatan_id INT UNSIGNED NOT NULL');
    }
}
