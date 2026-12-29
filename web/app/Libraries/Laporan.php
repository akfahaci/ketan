<?php

namespace App\Libraries;

/**
 * Rekap untuk menu Laporan. Setiap laporan punya beberapa pilihan pengelompokan.
 * Jenis kolom: teks, bulat, ha, ton, rasio (ton per hektare), rupiah.
 */
class Laporan
{
    public const JENIS = [
        'petani' => [
            'judul' => 'Rekap petani', 'ikon' => 'users', 'periode' => null,
            'isi'   => 'Jumlah petani, kelompok tani, dan luas lahannya.',
            'grup'  => ['desa' => 'Desa', 'kecamatan' => 'Kecamatan', 'kelompok' => 'Kelompok tani'],
            'kolom' => ['petani' => ['Petani', 'bulat'], 'laki' => ['Laki-laki', 'bulat'], 'perempuan' => ['Perempuan', 'bulat'], 'aktif' => ['Aktif', 'bulat'], 'lahan' => ['Lahan', 'bulat'], 'luas' => ['Luas (ha)', 'ha']],
        ],
        'lahan' => [
            'judul' => 'Rekap lahan', 'ikon' => 'map-2', 'periode' => null,
            'isi'   => 'Jumlah dan luas lahan menurut lokasi, jenis, kepemilikan, atau komoditas.',
            'grup'  => ['desa' => 'Desa', 'kecamatan' => 'Kecamatan', 'jenis' => 'Jenis lahan', 'kepemilikan' => 'Kepemilikan', 'komoditas' => 'Komoditas utama'],
            'kolom' => ['lahan' => ['Lahan', 'bulat'], 'petani' => ['Petani', 'bulat'], 'luas' => ['Luas (ha)', 'ha'], 'bertitik' => ['Ada titik peta', 'bulat']],
        ],
        'produksi' => [
            'judul' => 'Produksi hasil panen', 'ikon' => 'basket', 'periode' => 'Tanggal panen',
            'isi'   => 'Hasil panen, produktivitas, dan nilainya dalam satu periode.',
            'grup'  => ['komoditas' => 'Komoditas', 'bulan' => 'Bulan', 'desa' => 'Desa', 'kecamatan' => 'Kecamatan', 'petani' => 'Petani'],
            'kolom' => ['panen' => ['Panen', 'bulat'], 'luas' => ['Luas panen (ha)', 'ha'], 'ton' => ['Hasil (ton)', 'ton'], 'produktivitas' => ['Ton/ha', 'rasio'], 'nilai' => ['Nilai', 'rupiah']],
        ],
        'laba-rugi' => [
            'judul' => 'Laba rugi usaha tani', 'ikon' => 'cash', 'periode' => 'Tanggal',
            'isi'   => 'Nilai panen dikurangi biaya usaha tani, menurut petani, kelompok tani, lahan, atau komoditas.',
            'grup'  => ['petani' => 'Petani', 'kelompok' => 'Kelompok tani', 'lahan' => 'Lahan', 'komoditas' => 'Komoditas', 'bulan' => 'Bulan', 'desa' => 'Desa'],
            'kolom' => ['pendapatan' => ['Nilai panen', 'rupiah'], 'biaya' => ['Biaya', 'rupiah'], 'laba' => ['Laba atau rugi', 'rupiah'], 'rasio' => ['Nilai panen / biaya', 'rasio']],
        ],
        'pemodalan' => [
            'judul' => 'Pemodalan', 'ikon' => 'coin', 'periode' => 'Tanggal pengajuan',
            'isi'   => 'Modal yang diajukan, dicairkan, dibayar, dan yang lewat jatuh tempo.',
            'grup'  => ['sumber' => 'Sumber modal', 'skema' => 'Skema', 'status' => 'Status', 'desa' => 'Desa', 'petani' => 'Petani'],
            'kolom' => ['pengajuan' => ['Pengajuan', 'bulat'], 'diajukan' => ['Diajukan', 'rupiah'], 'dicairkan' => ['Dicairkan', 'rupiah'], 'terbayar' => ['Terbayar', 'rupiah'], 'sisa' => ['Sisa pinjaman', 'rupiah'], 'lewat' => ['Lewat jatuh tempo', 'bulat']],
        ],
    ];

    public const CATATAN_LABA = 'Biaya dihitung pada tanggal dibayar dan nilai panen pada tanggal panen, jadi pilih periode yang mencakup satu musim penuh. Modal, angsuran, dan jasa pinjaman tidak termasuk.';

    /** Kolom label untuk setiap pengelompokan. Desa digabung kecamatannya, sebab nama desa bisa sama. */
    private const LABEL = [
        'petani'    => ['desa' => "CONCAT(p.desa, ', ', p.kecamatan)", 'kecamatan' => 'p.kecamatan', 'kelompok' => "COALESCE(k.nama, 'Tidak tergabung')"],
        'lahan'     => ['desa' => "CONCAT(l.desa, ', ', l.kecamatan)", 'kecamatan' => 'l.kecamatan', 'jenis' => 'l.jenis', 'kepemilikan' => 'l.kepemilikan', 'komoditas' => "COALESCE(k.nama, 'Belum diisi')"],
        'produksi'  => ['komoditas' => 'k.nama', 'bulan' => "DATE_FORMAT(h.tanggal_panen, '%Y-%m')", 'desa' => "CONCAT(l.desa, ', ', l.kecamatan)", 'kecamatan' => 'l.kecamatan', 'petani' => "CONCAT(p.nama, ' (', p.desa, ')')"],
        'laba-rugi' => ['petani' => "CONCAT(p.nama, ' (', p.desa, ')')", 'kelompok' => "COALESCE(g.nama, 'Tidak tergabung')", 'lahan' => "CONCAT(l.nama, ', ', p.nama, ' (LHN-', LPAD(l.id, 5, '0'), ')')", 'komoditas' => "COALESCE(k.nama, 'Tidak untuk komoditas tertentu')", 'bulan' => "DATE_FORMAT(t.tanggal, '%Y-%m')", 'desa' => "CONCAT(l.desa, ', ', l.kecamatan)"],
        'pemodalan' => ['sumber' => "COALESCE(s.nama, 'Kas modal')", 'skema' => 'm.skema', 'status' => 'm.status', 'desa' => "CONCAT(p.desa, ', ', p.kecamatan)", 'petani' => "CONCAT(p.nama, ' (', p.desa, ')')"],
    ];

    private const SQL = [
        'petani' => "COUNT(*) AS petani, SUM(p.jenis_kelamin = 'Laki-laki') AS laki, SUM(p.jenis_kelamin = 'Perempuan') AS perempuan,
                SUM(p.status = 'Aktif') AS aktif, COALESCE(SUM(l.n), 0) AS lahan, COALESCE(SUM(l.luas), 0) AS luas
            FROM petani p LEFT JOIN kelompok_tani k ON k.id = p.kelompok_id
            LEFT JOIN (SELECT petani_id, COUNT(*) AS n, SUM(luas_ha) AS luas FROM lahan GROUP BY petani_id) l ON l.petani_id = p.id",
        'lahan' => 'COUNT(*) AS lahan, COUNT(DISTINCT l.petani_id) AS petani, SUM(l.luas_ha) AS luas, COUNT(l.latitude) AS bertitik
            FROM lahan l LEFT JOIN komoditas k ON k.id = l.komoditas_id',
        'produksi' => 'COUNT(*) AS panen, SUM(h.luas_panen_ha) AS luas, SUM(h.jumlah_kg) / 1000 AS ton, SUM(h.nilai) AS nilai
            FROM panen h JOIN lahan l ON l.id = h.lahan_id JOIN petani p ON p.id = h.petani_id JOIN komoditas k ON k.id = h.komoditas_id
            WHERE h.tanggal_panen BETWEEN ? AND ?',
        'laba-rugi' => 'SUM(t.pendapatan) AS pendapatan, SUM(t.biaya) AS biaya
            FROM (SELECT lahan_id, petani_id, komoditas_id, tanggal_panen AS tanggal, COALESCE(nilai, 0) AS pendapatan, 0 AS biaya FROM panen WHERE tanggal_panen BETWEEN ? AND ?
                UNION ALL SELECT lahan_id, petani_id, komoditas_id, tanggal, 0, jumlah FROM biaya WHERE tanggal BETWEEN ? AND ?) t
            JOIN lahan l ON l.id = t.lahan_id JOIN petani p ON p.id = t.petani_id LEFT JOIN komoditas k ON k.id = t.komoditas_id LEFT JOIN kelompok_tani g ON g.id = p.kelompok_id WHERE 1 = 1',
        'pemodalan' => "COUNT(*) AS pengajuan, SUM(m.jumlah_diajukan) AS diajukan,
                SUM(CASE WHEN m.tanggal_cair IS NOT NULL THEN m.jumlah_cair ELSE 0 END) AS dicairkan, COALESCE(SUM(a.jumlah), 0) AS terbayar,
                SUM(CASE WHEN m.skema = 'Pinjaman' AND m.status = 'Dicairkan' THEN m.kewajiban - COALESCE(a.jumlah, 0) ELSE 0 END) AS sisa,
                SUM(m.status = 'Dicairkan' AND m.skema <> 'Hibah' AND m.jatuh_tempo < ?) AS lewat
            FROM pemodalan m JOIN petani p ON p.id = m.petani_id LEFT JOIN sumber_modal s ON s.id = m.sumber_id
            LEFT JOIN (SELECT pemodalan_id, SUM(jumlah) AS jumlah FROM angsuran GROUP BY pemodalan_id) a ON a.pemodalan_id = m.id
            WHERE m.tanggal_pengajuan BETWEEN ? AND ?",
    ];

    /**
     * @return array{baris: list<array>, total: array} setiap baris berisi label dan seluruh kolom laporan
     */
    public static function susun(string $jenis, string $grup, string $dari, string $sampai, array $untuk = []): array
    {
        $label = self::LABEL[$jenis][$grup];
        $ikat  = ['petani' => [], 'lahan' => [], 'produksi' => [$dari, $sampai], 'laba-rugi' => [$dari, $sampai, $dari, $sampai], 'pemodalan' => [date('Y-m-d'), $dari, $sampai]][$jenis];
        $baris = db_connect()->query("SELECT {$label} AS label, " . self::SQL[$jenis] . ($jenis === 'laba-rugi' ? self::syarat($untuk) : '') . " GROUP BY {$label} ORDER BY label", $ikat)->getResultArray();

        $total = array_fill_keys(array_keys(self::JENIS[$jenis]['kolom']), 0);
        foreach ($baris as &$b) {
            if ($grup === 'bulan') {
                $b['label'] = substr(tanggal($b['label'] . '-01'), 2);
            }
            if ($jenis === 'laba-rugi') {
                $b['laba']  = $b['pendapatan'] - $b['biaya'];
                $b['rasio'] = $b['biaya'] > 0 ? $b['pendapatan'] / $b['biaya'] : null;
            }
            foreach ($total as $k => $n) {
                $total[$k] = $n + (float) ($b[$k] ?? 0);
            }
            if ($jenis === 'produksi') {
                $b['produktivitas'] = $b['ton'] / $b['luas'];
            }
        }
        unset($b);
        if ($jenis === 'produksi') {
            $total['produktivitas'] = $total['luas'] > 0 ? $total['ton'] / $total['luas'] : 0;
        }
        if ($jenis === 'laba-rugi') {
            $total['rasio'] = $total['biaya'] > 0 ? $total['pendapatan'] / $total['biaya'] : null;
        }
        // Satu petani bisa punya lahan di beberapa kelompok baris, jadi jumlahnya dihitung ulang, bukan dijumlahkan.
        if ($jenis === 'lahan') {
            $total['petani'] = (int) db_connect()->query('SELECT COUNT(DISTINCT petani_id) AS n FROM lahan')->getRow('n');
        }

        return ['baris' => $baris, 'total' => $total];
    }

    /** Membatasi laba rugi ke satu petani atau satu kelompok. */
    private static function syarat(array $untuk): string
    {
        return (empty($untuk['petani_id']) ? '' : ' AND p.id = ' . (int) $untuk['petani_id'])
            . (empty($untuk['kelompok_id']) ? '' : ' AND p.kelompok_id = ' . (int) $untuk['kelompok_id']);
    }

    /**
     * Isi laporan laba rugi: pendapatan per komoditas dan biaya per jenis.
     *
     * @return array{pendapatan: array<string, float>, biaya: array<string, float>, tanpaHarga: int}
     */
    public static function rincianLaba(string $dari, string $sampai, array $untuk = []): array
    {
        $db    = db_connect();
        $dan   = self::syarat($untuk);
        $ambil = static fn (string $sql) => array_map('floatval', array_column($db->query($sql, [$dari, $sampai])->getResultArray(), 'n', 'label'));

        return [
            'pendapatan' => $ambil('SELECT k.nama AS label, SUM(h.nilai) AS n FROM panen h JOIN komoditas k ON k.id = h.komoditas_id JOIN petani p ON p.id = h.petani_id WHERE h.nilai > 0 AND h.tanggal_panen BETWEEN ? AND ?' . $dan . ' GROUP BY k.nama ORDER BY n DESC'),
            'biaya'      => $ambil('SELECT b.jenis AS label, SUM(b.jumlah) AS n FROM biaya b JOIN petani p ON p.id = b.petani_id WHERE b.tanggal BETWEEN ? AND ?' . $dan . ' GROUP BY b.jenis ORDER BY n DESC'),
            'tanpaHarga' => (int) $db->query('SELECT COUNT(*) AS n FROM panen h JOIN petani p ON p.id = h.petani_id WHERE h.harga_per_kg IS NULL AND h.tanggal_panen BETWEEN ? AND ?' . $dan, [$dari, $sampai])->getRow('n'),
        ];
    }

    public static function tulis($nilai, string $jenis): string
    {
        return match ($jenis) {
            'bulat'  => desimal($nilai, 0),
            'rupiah' => rupiah($nilai),
            default  => desimal($nilai),
        };
    }
}
