<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Satu kas modal untuk semua pemodalan, dan pagu per kelompok tani. */
class KasModal extends Migration
{
    // Pencairan dan pembayaran sebelum versi ini tidak dibukukan ulang. Uang yang ada dicatat sebagai modal masuk.
    private const TABEL = [
        'kas_modal' => "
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
            CONSTRAINT fk_kas_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna (id) ON DELETE SET NULL",
    ];

    /** Dipakai juga oleh buat-sql.php. Sumber modal di catatan lama tetap tersimpan. */
    private const UBAH = [
        'ALTER TABLE kelompok_tani ADD pagu BIGINT UNSIGNED NULL AFTER kecamatan',
        'ALTER TABLE pemodalan MODIFY sumber_id INT UNSIGNED NULL, ADD pengaju_id INT UNSIGNED NULL AFTER sumber_id,
            ADD CONSTRAINT fk_modal_pengaju FOREIGN KEY (pengaju_id) REFERENCES pengguna (id) ON DELETE SET NULL',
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
        // sumber_id dibiarkan boleh kosong, sebab pemodalan dari kas tidak punya sumber.
        $this->db->query('ALTER TABLE pemodalan DROP FOREIGN KEY fk_modal_pengaju, DROP COLUMN pengaju_id');
        $this->db->query('ALTER TABLE kelompok_tani DROP COLUMN pagu');
        $this->forge->dropTable('kas_modal', true);
    }
}
