<?php

namespace App\Libraries;

/** Daftar kegiatan tani: catatan kegiatan, ditambah panen dan biaya yang berfoto. */
class KegiatanTani
{
    private const ISI = "SELECT 'kegiatan' AS sumber, g.id, g.petani_id, g.kelompok_id, g.lahan_id, g.tanggal, CAST(g.jenis AS CHAR) AS jenis, g.judul, g.uraian FROM kegiatan g
        UNION ALL SELECT 'panen', h.id, h.petani_id, NULL, h.lahan_id, h.tanggal_panen, 'Panen', CONCAT('Panen ', LOWER(k.nama)), h.catatan
            FROM panen h JOIN komoditas k ON k.id = h.komoditas_id WHERE EXISTS (SELECT 1 FROM kegiatan_foto f WHERE f.panen_id = h.id)
        UNION ALL SELECT 'biaya', b.id, b.petani_id, NULL, b.lahan_id, b.tanggal,
                CASE b.jenis WHEN 'Benih' THEN 'Tanam' WHEN 'Pupuk' THEN 'Pemupukan' WHEN 'Pestisida' THEN 'Pengendalian hama' WHEN 'Pengairan' THEN 'Pengairan' ELSE 'Lainnya' END,
                CONCAT('Biaya ', LOWER(b.jenis)), b.catatan
            FROM biaya b WHERE EXISTS (SELECT 1 FROM kegiatan_foto f WHERE f.biaya_id = b.id)";

    private const GABUNG = ' t LEFT JOIN petani p ON p.id = t.petani_id LEFT JOIN kelompok_tani k ON k.id = COALESCE(t.kelompok_id, p.kelompok_id) LEFT JOIN lahan l ON l.id = t.lahan_id';

    /**
     * Saringan petani_id hanya kegiatan petani itu. Saringan pemirsa ditambah kegiatan kelompoknya.
     * Saringan kelompok_id mencakup kegiatan kelompok dan kegiatan para anggotanya.
     */
    public static function ambil(array $s, int $banyak, int $mulai = 0): array
    {
        [$syarat, $ikat] = self::syarat($s);
        $foto            = static fn (string $f) => "CASE t.sumber WHEN 'panen' THEN (SELECT {$f} FROM kegiatan_foto f WHERE f.panen_id = t.id) WHEN 'biaya' THEN (SELECT {$f} FROM kegiatan_foto f WHERE f.biaya_id = t.id) ELSE (SELECT {$f} FROM kegiatan_foto f WHERE f.kegiatan_id = t.id) END";

        return db_connect()->query('SELECT t.*, p.nama AS petani, k.nama AS kelompok, l.nama AS lahan, ' . $foto('MIN(f.id)') . ' AS sampul, ' . $foto('COUNT(*)') . ' AS jumlah_foto
            FROM (' . self::ISI . ')' . self::GABUNG . $syarat . " ORDER BY t.tanggal DESC, t.sumber, t.id DESC LIMIT {$mulai}, {$banyak}", $ikat)->getResultArray();
    }

    public static function hitung(array $s): int
    {
        [$syarat, $ikat] = self::syarat($s);

        return (int) db_connect()->query('SELECT COUNT(*) AS n FROM (' . self::ISI . ')' . self::GABUNG . $syarat, $ikat)->getRow('n');
    }

    private static function syarat(array $s): array
    {
        $dan  = [];
        $ikat = [];
        $tambah = static function (string $sql, ...$nilai) use (&$dan, &$ikat): void {
            $dan[] = $sql;
            array_push($ikat, ...$nilai);
        };
        if ($s['q'] ?? '') {
            $cari = '%' . addcslashes($s['q'], '%_\\') . '%';
            $tambah('(t.judul LIKE ? OR p.nama LIKE ? OR k.nama LIKE ? OR t.uraian LIKE ?)', $cari, $cari, $cari, $cari);
        }
        if ($s['tahun'] ?? '') {
            $tambah('t.tanggal BETWEEN ? AND ?', (int) $s['tahun'] . '-01-01', (int) $s['tahun'] . '-12-31');
        }
        if ($s['pemirsa'] ?? '') {
            $tambah('(t.petani_id = ? OR t.kelompok_id = (SELECT a.kelompok_id FROM petani a WHERE a.id = ?))', $s['pemirsa'], $s['pemirsa']);
        }
        foreach (['kelompok_id' => 'k.id', 'petani_id' => 't.petani_id', 'lahan_id' => 't.lahan_id', 'jenis' => 't.jenis'] as $k => $kolom) {
            if ($s[$k] ?? '') {
                $tambah("{$kolom} = ?", $s[$k]);
            }
        }

        return [$dan ? ' WHERE ' . implode(' AND ', $dan) : '', $ikat];
    }
}
