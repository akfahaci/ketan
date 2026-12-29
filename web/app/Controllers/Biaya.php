<?php

namespace App\Controllers;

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

    public function formulir(int $id = 0)
    {
        $b     = $id ? $this->wajibAda(model(BiayaModel::class)->find($id)) : ['id' => 0, 'lahan_id' => $this->saring(['lahan_id'])['lahan_id'], 'tanggal' => date('Y-m-d')];
        $lahan = model(LahanModel::class)->daftar($this->batasi([]))->find((int) old('lahan_id', $b['lahan_id']));
        if (! $id && $lahan) {
            $b += ['komoditas_id' => $lahan['komoditas_id']];
        }

        return view('biaya/formulir', [
            'judul'     => $id ? 'Ubah biaya' : 'Catat biaya', 'b' => $b,
            'lahan'     => $lahan ? [$lahan['id'] => $lahan['nama'] . ' - ' . $lahan['petani'] . ' (' . desimal($lahan['luas_ha'], 4) . ' ha)'] : [],
            'komoditas' => AcuanModel::pilihan('komoditas'),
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
        $data  = $this->ambil(['lahan_id', 'komoditas_id', 'tanggal', 'jenis', 'catatan'], ['jumlah']);
        $lahan = $data['lahan_id'] ? model(LahanModel::class)->find((int) $data['lahan_id']) : null;
        if (! $lahan || ! $this->milikSaya((int) $lahan['petani_id'])) {
            return $this->salah(['lahan_id' => 'Pilih lahan dari daftar.']);
        }
        $data['petani_id'] = $lama && $lama['lahan_id'] === $lahan['id'] ? $lama['petani_id'] : $lahan['petani_id'];
        if (! $this->rekam($model, $data, $id, 'biaya', $lahan['nama'] . ', ' . $data['jenis'] . ' ' . rupiah((float) $data['jumlah']))) {
            return $this->salah($model->errors());
        }
        // Biaya biasanya dicatat beberapa sekaligus, jadi ada tombol untuk langsung ke catatan berikutnya.
        $ke = $this->request->getPost('lagi') ? 'biaya/tambah?lahan_id=' . $lahan['id'] : 'biaya';

        return redirect()->to($ke)->with('sukses', 'Biaya ' . mb_strtolower($data['jenis']) . ' tersimpan.');
    }

    public function hapus(int $id)
    {
        $model = model(BiayaModel::class);
        $b     = $this->wajibAda($model->find($id));

        return $this->buang($model, $id, 'biaya', $b['jenis'] . ' ' . rupiah($b['jumlah']) . ', ' . $b['tanggal'], '', 'biaya');
    }
}
