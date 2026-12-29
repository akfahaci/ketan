<?php

namespace App\Libraries;

/**
 * Pagu modal kelompok tani, dipakai bersama oleh anggotanya.
 * Yang terpakai adalah modal disetujui yang belum selesai, dikurangi pokok pinjaman yang sudah dibayar,
 * jadi pagunya tersedia lagi seiring pembayaran.
 */
class Pagu
{
    /** @return array<int, int> pagu terpakai per kelompok */
    public static function terpakai(?int $kelompokId = null): array
    {
        $baris = db_connect()->query("SELECT p.kelompok_id, SUM(CAST(m.jumlah_disetujui AS SIGNED) - CASE WHEN m.kewajiban > 0
                    THEN LEAST(m.jumlah_cair, FLOOR((SELECT COALESCE(SUM(a.jumlah), 0) FROM angsuran a WHERE a.pemodalan_id = m.id) * m.jumlah_cair / m.kewajiban)) ELSE 0 END) AS n
            FROM pemodalan m JOIN petani p ON p.id = m.petani_id
            WHERE m.status IN ('Disetujui', 'Dicairkan') AND p.kelompok_id IS NOT NULL" . ($kelompokId ? ' AND p.kelompok_id = ' . $kelompokId : '') . ' GROUP BY p.kelompok_id')->getResultArray();

        return array_map('intval', array_column($baris, 'n', 'kelompok_id'));
    }

    /**
     * Pagu kelompok seorang petani. Null bila petani itu tidak tergabung dalam kelompok.
     *
     * @return array{id: int, nama: string, pagu: ?int, sisa: int}|null
     */
    public static function petani(int $petaniId, bool $kunci = false): ?array
    {
        $k = db_connect()->query('SELECT k.id, k.nama, k.pagu FROM kelompok_tani k WHERE k.id = (SELECT kelompok_id FROM petani WHERE id = ?)' . ($kunci ? ' FOR UPDATE' : ''), [$petaniId])->getRowArray();
        if (! $k) {
            return null;
        }
        $pagu = $k['pagu'] === null ? null : (int) $k['pagu'];

        return ['id' => (int) $k['id'], 'nama' => $k['nama'], 'pagu' => $pagu, 'sisa' => max(0, (int) $pagu - (self::terpakai((int) $k['id'])[$k['id']] ?? 0))];
    }

    /** Alasan bila modal sebesar ini tidak boleh disetujui. */
    public static function masalah(int $petaniId, int $jumlah): ?string
    {
        $k = self::petani($petaniId, true);
        if (! $k) {
            return null;
        }
        if ($k['pagu'] === null) {
            return "Pagu kelompok {$k['nama']} belum diatur. Isi dulu di menu Kelompok tani.";
        }

        return $jumlah > $k['sisa'] ? "Melebihi sisa pagu kelompok {$k['nama']}, yaitu " . rupiah($k['sisa']) . '.' : null;
    }
}
