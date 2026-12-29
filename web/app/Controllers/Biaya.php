<?php

namespace App\Controllers;

use App\Libraries\Foto;
use App\Models\AcuanModel;
use App\Models\BiayaModel;
use App\Models\LahanModel;

/** Biaya usaha tani per lahan: benih, pupuk, upah, dan lainnya. */
class Biaya extends BaseController
{
    public function index()
    {
        $s     = $this->saring(['q', 'jenis', 'tahun']);
        $model = model(BiayaModel::class)->daftar($this->batasi($s));
        if ($this->request->getGet('ekspor')) {
            $this->catat('Mengekspor', 'biaya', null);

            return $this->csv('biaya-usaha-tani', ['Tanggal', 'Petani', 'Lahan', 'Komoditas', 'Jenis biaya', 'Jumlah', 'Catatan'],
                array_map(static fn ($b) => [$b['tanggal'], $b['petani'], $b['lahan'], $b['komoditas'], $b['jenis'], $b['jumlah'], $b['catatan']], $model->findAll()));
        }

        return view('biaya/daftar', ['judul' => 'Biaya usaha tani', 's' => $s, 'data' => $model->paginate(20), 'pager' => $model->pager]);
    }

    public function lihat(int $id)
    {
        $b = $this->wajibAda(model(BiayaModel::class)->daftar([])->find($id));

        return view('biaya/lihat', ['judul' => 'Biaya ' . mb_strtolower($b['jenis']), 'b' => $b, 'foto' => Foto::milik('biaya', $id)]);
    }

    public function formulir(int $id = 0)
    {
        $b     = $id ? $this->wajibAda(model(BiayaModel::class)->find($id)) : ['id' => 0, 'tanggal' => date('Y-m-d')] + $this->saring(['lahan_id', 'tahap']);
        $lahan = model(LahanModel::class)->daftar($this->batasi([]))->find((int) old('lahan_id', $b['lahan_id']));
        if (! $id && $lahan) {
            $b += ['komoditas_id' => $lahan['komoditas_id']];
        }

        return view('biaya/formulir', [
            'judul'     => $id ? 'Ubah biaya' : 'Catat biaya', 'b' => $b,
            'lahan'     => $lahan ? [$lahan['id'] => $lahan['nama'] . ' - ' . $lahan['petani'] . ' (' . desimal($lahan['luas_ha'], 4) . ' ha)'] : [],
            'komoditas' => AcuanModel::pilihan('komoditas'), 'foto' => $id ? count(Foto::milik('biaya', $id)) : 0,
        ]);
    }

    public function simpan()
    {
        $model = model(BiayaModel::class);
        $id    = $this->idPost();
        if ($id && $this->petani()) {
            return redirect()->to('biaya')->with('gagal', 'Catatan yang sudah tersimpan hanya bisa diubah petugas.');
        }
        $lama  = $id ? $this->wajibAda($model->find($id)) : null;
        $data  = $this->ambil(['lahan_id', 'komoditas_id', 'tanggal', 'jenis', 'tahap', 'catatan'], ['jumlah']);
        $lahan = $data['lahan_id'] ? model(LahanModel::class)->find((int) $data['lahan_id']) : null;
        if (! $lahan || ! $this->milikSaya((int) $lahan['petani_id'])) {
            return $this->salah(['lahan_id' => 'Pilih lahan dari daftar.']);
        }
        $data['petani_id'] = $lama && $lama['lahan_id'] === $lahan['id'] ? $lama['petani_id'] : $lahan['petani_id'];
        $foto = $this->fotoKiriman($id ? count(Foto::milik('biaya', $id)) : 0);
        if (is_string($foto)) {
            return $this->salah(['foto' => $foto]);
        }
        $baru = $this->rekam($model, $data, $id, 'biaya', $lahan['nama'] . ', ' . $data['jenis'] . ' ' . rupiah((float) $data['jumlah']));
        if (! $baru) {
            return $this->salah($model->errors());
        }
        $this->tempelFoto($foto, 'biaya', $baru);
        // Biaya biasanya dicatat beberapa sekaligus, jadi ada tombol untuk langsung ke catatan berikutnya.
        $ke = $this->request->getPost('lagi') ? 'biaya/tambah?lahan_id=' . $lahan['id'] . (($m = (int) $this->request->getPost('musim')) ? '&musim=' . $m . '&tahap=' . (int) $data['tahap'] : '') : $this->atauMusim('biaya');

        return redirect()->to($ke)->with('sukses', 'Biaya ' . mb_strtolower($data['jenis']) . ' tersimpan.');
    }

    public function hapus(int $id)
    {
        $model = model(BiayaModel::class);
        $b     = $this->wajibAda($model->find($id));

        return $this->buangBerfoto($model, 'biaya', $id, $b['jenis'] . ' ' . rupiah($b['jumlah']) . ', ' . $b['tanggal']);
    }
}
