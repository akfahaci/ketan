<?php

namespace App\Controllers;

use App\Models\PemodalanModel;
use CodeIgniter\Database\BaseBuilder;

class Dasbor extends BaseController
{
    public function index()
    {
        $tahun = (int) $this->saring(['tahun'])['tahun'];
        $tahun = $tahun >= 2000 && $tahun <= (int) date('Y') ? $tahun : (int) date('Y');
        $milik = $this->batasi([])['petani_id'] ?? null;
        $t     = static function (string $tabel, string $kolom = 'petani_id') use ($milik): BaseBuilder {
            $b = db_connect()->table($tabel);

            return $milik === null ? $b : $b->where("{$tabel}.{$kolom}", $milik);
        };
        $tahunan = static fn (BaseBuilder $b) => $b->where('tanggal_panen >=', "{$tahun}-01-01")->where('tanggal_panen <=', "{$tahun}-12-31");

        $bulanan = array_fill(1, 12, 0.0);
        foreach ($tahunan($t('panen'))->select('MONTH(tanggal_panen) AS b, SUM(jumlah_kg) AS kg')->groupBy('MONTH(tanggal_panen)')->get()->getResultArray() as $r) {
            $bulanan[(int) $r['b']] = round($r['kg'] / 1000, 2);
        }
        // Kewajiban pinjaman yang sudah cair dikurangi seluruh pembayarannya.
        $sisa = $t('pemodalan')->select('COALESCE(SUM(pemodalan.kewajiban - (SELECT COALESCE(SUM(a.jumlah), 0) FROM angsuran a WHERE a.pemodalan_id = pemodalan.id)), 0) AS sisa', false)
            ->where('status', 'Dicairkan')->where('skema', 'Pinjaman')->get()->getRow('sisa');

        $modal = static fn (string $status) => model(PemodalanModel::class, false)->daftar(['petani_id' => $milik ?? '', 'status' => $status])->findAll(5);

        return view('dasbor', [
            'judul'     => 'Dasbor', 'tahun' => $tahun,
            'petani'    => $t('petani', 'id')->where('status', 'Aktif')->countAllResults(),
            'lahan'     => $t('lahan')->select('COUNT(*) AS n, COALESCE(SUM(luas_ha), 0) AS luas')->get()->getRowArray(),
            'panen'     => $tahunan($t('panen'))->select('COALESCE(SUM(jumlah_kg), 0) AS kg, COALESCE(SUM(nilai), 0) AS nilai')->get()->getRowArray(),
            'sisa'      => $sisa, 'bulanan' => array_values($bulanan),
            'komoditas' => $tahunan($t('panen'))->select('k.nama, SUM(jumlah_kg) AS kg, SUM(luas_panen_ha) AS luas, SUM(nilai) AS nilai')->join('komoditas k', 'k.id = panen.komoditas_id')->groupBy('k.id, k.nama')->orderBy('kg', 'DESC')->get()->getResultArray(),
            'menunggu'  => $modal('Diajukan'), 'lewat' => $modal('Lewat jatuh tempo'),
        ]);
    }
}
