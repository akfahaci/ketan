<?php

namespace App\Controllers;

use App\Models\AcuanModel;
use App\Models\LahanModel;

/** Peta lahan. Akun petani hanya mendapat lahannya sendiri. */
class Peta extends BaseController
{
    public function index()
    {
        $n = model(LahanModel::class)->daftar($this->batasi(['titik' => 'belum']))->countAllResults();

        return view('peta', ['judul' => 'Peta lahan', 'tanpaTitik' => $n, 'komoditas' => AcuanModel::pilihan('komoditas')]);
    }

    public function data()
    {
        $baris = model(LahanModel::class)->daftar($this->batasi(['titik' => 'ada']))
            ->select('(SELECT MAX(h.tanggal_panen) FROM panen h WHERE h.lahan_id = lahan.id) AS panen')->findAll();

        return $this->response->setJSON(array_map(static fn ($l) => [
            'id' => (int) $l['id'], 'lat' => (float) $l['latitude'], 'lng' => (float) $l['longitude'], 'luas' => (float) $l['luas_ha'],
            'nama' => $l['nama'], 'petani' => $l['petani'], 'desa' => $l['desa'] . ', ' . $l['kecamatan'], 'jenis' => $l['jenis'],
            'komoditas_id' => $l['komoditas_id'], 'komoditas' => $l['komoditas'] ?? '-', 'panen' => $l['panen'] ? tanggal($l['panen']) : 'Belum ada',
        ], $baris));
    }
}
