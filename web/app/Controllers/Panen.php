<?php

namespace App\Controllers;

use App\Libraries\Foto;
use App\Models\AcuanModel;
use App\Models\LahanModel;
use App\Models\PanenModel;

class Panen extends BaseController
{
    public function index()
    {
        $s     = $this->saring(['q', 'komoditas_id', 'tahun']);
        $model = model(PanenModel::class)->daftar($this->batasi($s));
        if ($this->request->getGet('ekspor')) {
            $this->catat('Mengekspor', 'panen', null);

            return $this->csv('hasil-panen', ['Tanggal panen', 'Petani', 'Lahan', 'Komoditas', 'Luas panen (ha)', 'Hasil (kg)', 'Ton per ha', 'Mutu', 'Harga per kg', 'Nilai'],
                array_map(fn ($h) => [$h['tanggal_panen'], $h['petani'], $h['lahan'], $h['komoditas'], $this->koma($h['luas_panen_ha']), $this->koma($h['jumlah_kg']), $this->koma(round($h['jumlah_kg'] / 1000 / $h['luas_panen_ha'], 2)), $h['mutu'], $h['harga_per_kg'], $h['nilai']], $model->findAll()));
        }

        return view('panen/daftar', ['judul' => 'Hasil panen', 's' => $s, 'data' => $model->paginate(20), 'pager' => $model->pager, 'komoditas' => AcuanModel::pilihan('komoditas')]);
    }

    public function lihat(int $id)
    {
        $h = $this->wajibAda(model(PanenModel::class)->daftar([])->find($id));

        return view('panen/lihat', ['judul' => 'Panen ' . mb_strtolower($h['komoditas']) . ', ' . tanggal($h['tanggal_panen']), 'h' => $h, 'foto' => Foto::milik('panen', $id)]);
    }

    public function formulir(int $id = 0)
    {
        $h     = $id ? $this->wajibAda(model(PanenModel::class)->find($id)) : ['id' => 0, 'lahan_id' => $this->saring(['lahan_id'])['lahan_id'], 'tanggal_panen' => date('Y-m-d')];
        $lahan = model(LahanModel::class)->daftar($this->batasi([]))->find((int) old('lahan_id', $h['lahan_id']));
        if (! $id && $lahan) {
            $h += ['luas_panen_ha' => $lahan['luas_ha'], 'komoditas_id' => $lahan['komoditas_id']];
        }

        return view('panen/formulir', [
            'judul'     => $id ? 'Ubah hasil panen' : 'Catat hasil panen', 'h' => $h,
            'lahan'     => $lahan ? [$lahan['id'] => $lahan['nama'] . ' - ' . $lahan['petani'] . ' (' . desimal($lahan['luas_ha'], 4) . ' ha)'] : [],
            'komoditas' => AcuanModel::pilihan('komoditas'), 'foto' => $id ? count(Foto::milik('panen', $id)) : 0,
        ]);
    }

    public function simpan()
    {
        $model = model(PanenModel::class);
        $id    = $this->idPost();
        if ($id && $this->petani()) {
            return redirect()->to('panen')->with('gagal', 'Catatan yang sudah tersimpan hanya bisa diubah petugas.');
        }
        $lama  = $id ? $this->wajibAda($model->find($id)) : null;
        $data  = $this->ambil(['lahan_id', 'komoditas_id', 'tanggal_tanam', 'tanggal_panen', 'mutu', 'catatan'], ['luas_panen_ha', 'jumlah_kg', 'harga_per_kg']);
        $lahan = $data['lahan_id'] ? model(LahanModel::class)->find((int) $data['lahan_id']) : null;
        if (! $lahan || ! $this->milikSaya((int) $lahan['petani_id'])) {
            return $this->salah(['lahan_id' => 'Pilih lahan dari daftar.']);
        }
        // Pemilik panen lama dipertahankan selama lahannya tidak diganti.
        $data['petani_id'] = $lama && $lama['lahan_id'] === $lahan['id'] ? $lama['petani_id'] : $lahan['petani_id'];
        if (is_numeric($data['luas_panen_ha']) && (float) $data['luas_panen_ha'] > (float) $lahan['luas_ha']) {
            return $this->salah(['luas_panen_ha' => 'Luas panen melebihi luas lahan (' . desimal($lahan['luas_ha'], 4) . ' ha).']);
        }
        $foto = $this->fotoKiriman($id ? count(Foto::milik('panen', $id)) : 0);
        if (is_string($foto)) {
            return $this->salah(['foto' => $foto]);
        }
        $id = $this->rekam($model, $data, $id, 'panen', $lahan['nama'] . ', ' . $data['jumlah_kg'] . ' kg');

        if (! $id) {
            return $this->salah($model->errors());
        }
        $this->tempelFoto($foto, 'panen', $id);

        return redirect()->to($this->atauMusim($foto ? "panen/{$id}" : 'panen'))->with('sukses', 'Hasil panen tersimpan.');
    }

    public function hapus(int $id)
    {
        $model = model(PanenModel::class);
        $h     = $this->wajibAda($model->find($id));

        return $this->buangBerfoto($model, 'panen', $id, $h['tanggal_panen'] . ', ' . $h['jumlah_kg'] . ' kg');
    }
}
