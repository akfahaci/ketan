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
        'pemodalan' => [
            'judul' => 'Pemodalan', 'ikon' => 'coin', 'periode' => 'Tanggal pengajuan',
            'isi'   => 'Modal yang diajukan, dicairkan, dibayar, dan yang lewat jatuh tempo.',
            'grup'  => ['sumber' => 'Sumber modal', 'skema' => 'Skema', 'status' => 'Status', 'desa' => 'Desa', 'petani' => 'Petani'],
            'kolom' => ['pengajuan' => ['Pengajuan', 'bulat'], 'diajukan' => ['Diajukan', 'rupiah'], 'dicairkan' => ['Dicairkan', 'rupiah'], 'terbayar' => ['Terbayar', 'rupiah'], 'sisa' => ['Sisa pinjaman', 'rupiah'], 'lewat' => ['Lewat jatuh tempo', 'bulat']],
        ],
    ];

    /** Kolom label untuk setiap pengelompokan. Desa digabung kecamatannya, sebab nama desa bisa sama. */
    private const LABEL = [
        'petani'    => ['desa' => "CONCAT(p.desa, ', ', p.kecamatan)", 'kecamatan' => 'p.kecamatan', 'kelompok' => "COALESCE(k.nama, 'Tidak tergabung')"],
        'lahan'     => ['desa' => "CONCAT(l.desa, ', ', l.kecamatan)", 'kecamatan' => 'l.kecamatan', 'jenis' => 'l.jenis', 'kepemilikan' => 'l.kepemilikan', 'komoditas' => "COALESCE(k.nama, 'Belum diisi')"],
        'produksi'  => ['komoditas' => 'k.nama', 'bulan' => "DATE_FORMAT(h.tanggal_panen, '%Y-%m')", 'desa' => "CONCAT(l.desa, ', ', l.kecamatan)", 'kecamatan' => 'l.kecamatan', 'petani' => "CONCAT(p.nama, ' (', p.desa, ')')"],
        'pemodalan' => ['sumber' => 's.nama', 'skema' => 'm.skema', 'status' => 'm.status', 'desa' => "CONCAT(p.desa, ', ', p.kecamatan)", 'petani' => "CONCAT(p.nama, ' (', p.desa, ')')"],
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
        'pemodalan' => "COUNT(*) AS pengajuan, SUM(m.jumlah_diajukan) AS diajukan,
                SUM(CASE WHEN m.tanggal_cair IS NOT NULL THEN m.jumlah_disetujui ELSE 0 END) AS dicairkan, COALESCE(SUM(a.jumlah), 0) AS terbayar,
                SUM(CASE WHEN m.skema = 'Pinjaman' AND m.status = 'Dicairkan' THEN m.kewajiban - COALESCE(a.jumlah, 0) ELSE 0 END) AS sisa,
                SUM(m.status = 'Dicairkan' AND m.skema <> 'Hibah' AND m.jatuh_tempo < ?) AS lewat
            FROM pemodalan m JOIN petani p ON p.id = m.petani_id JOIN sumber_modal s ON s.id = m.sumber_id
            LEFT JOIN (SELECT pemodalan_id, SUM(jumlah) AS jumlah FROM angsuran GROUP BY pemodalan_id) a ON a.pemodalan_id = m.id
            WHERE m.tanggal_pengajuan BETWEEN ? AND ?",
    ];

    /**
     * @return array{baris: list<array>, total: array} setiap baris berisi label dan seluruh kolom laporan
     */
    public static function susun(string $jenis, string $grup, string $dari, string $sampai): array
    {
        $label = self::LABEL[$jenis][$grup];
        $ikat  = ['petani' => [], 'lahan' => [], 'produksi' => [$dari, $sampai], 'pemodalan' => [date('Y-m-d'), $dari, $sampai]][$jenis];
        $baris = db_connect()->query("SELECT {$label} AS label, " . self::SQL[$jenis] . " GROUP BY {$label} ORDER BY label", $ikat)->getResultArray();

        $total = array_fill_keys(array_keys(self::JENIS[$jenis]['kolom']), 0);
        foreach ($baris as &$b) {
            if ($grup === 'bulan') {
                $b['label'] = substr(tanggal($b['label'] . '-01'), 2);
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
        // Satu petani bisa punya lahan di beberapa kelompok baris, jadi jumlahnya dihitung ulang, bukan dijumlahkan.
        if ($jenis === 'lahan') {
            $total['petani'] = (int) db_connect()->query('SELECT COUNT(DISTINCT petani_id) AS n FROM lahan')->getRow('n');
        }

        return ['baris' => $baris, 'total' => $total];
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
