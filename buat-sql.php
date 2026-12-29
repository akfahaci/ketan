<?php

/**
 * Membuat basis-data.sql dari berkas migrasi, supaya urutan tabel dan isinya selalu sama.
 * Jalankan dari folder ini: php buat-sql.php > basis-data.sql
 */
namespace CodeIgniter\Database {
    class Migration {}
}

namespace {
    require __DIR__ . '/web/app/Database/Migrations/2026-12-29-000001_TahapPertama.php';

    $kelas = new ReflectionClass(App\Database\Migrations\TahapPertama::class);
    echo "-- KETAN (Sistem Informasi Ketahanan Pangan), tahap pertama.\n"
        . "-- Impor ke basis data kosong bernama ketan lewat phpMyAdmin. Sesudahnya buka alamat KETAN untuk membuat akun admin.\n"
        . "-- Urutan tabel penting: tabel yang dirujuk harus dibuat lebih dulu.\n\nSET NAMES utf8mb4;\n\n";
    foreach ($kelas->getConstant('TABEL') as $nama => $kolom) {
        $kolom = preg_replace('/^ {12}/m', '    ', trim($kolom, "\n"));
        echo "CREATE TABLE {$nama} (\n{$kolom}\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;\n\n";
    }

    // Isi awal dibaca dari migrasi yang sama.
    $db = new class () {
        private string $nama = '';

        public function prefixTable(string $n): string
        {
            return $n;
        }

        public function query(string $q): void {}

        public function table(string $n): self
        {
            $this->nama = $n;

            return $this;
        }

        public function insertBatch(array $baris): void
        {
            $isi = array_map(static fn ($b) => '(' . implode(', ', array_map(static fn ($v) => "'" . str_replace("'", "''", $v) . "'", array_diff_key($b, ['created_at' => 1, 'updated_at' => 1]))) . ', NOW(), NOW())', $baris);
            echo "INSERT INTO {$this->nama} (" . implode(', ', array_keys($baris[0])) . ") VALUES\n    " . implode(",\n    ", $isi) . ";\n\n";
        }
    };
    $m     = $kelas->newInstance();
    $m->db = $db;
    $m->up();

    // Catatan versi untuk CodeIgniter, supaya pemasangan tidak membuat tabel yang sama dua kali.
    echo <<<'SQL'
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
            ('2026-12-29-000001', 'App\\Database\\Migrations\\TahapPertama', 'default', 'App', UNIX_TIMESTAMP(), 1);

        SQL;
}
