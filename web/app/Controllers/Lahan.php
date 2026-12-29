<?php

namespace App\Controllers;

use App\Libraries\KegiatanTani;
use App\Models\AcuanModel;
use App\Models\BiayaModel;
use App\Models\LahanModel;
use App\Models\MusimModel;
use App\Models\PanenModel;
use App\Models\PetaniModel;

class Lahan extends BaseController
{
    public function index()
    {
        $s     = $this->saring(['q', 'jenis', 'titik']);
        $model = model(LahanModel::class)->daftar($this->batasi($s));
        if ($this->request->getGet('ekspor')) {
            $this->catat('Mengekspor', 'lahan', null);

            return $this->csv('lahan', ['Kode', 'Nama lahan', 'Petani', 'Luas (ha)', 'Jenis', 'Kepemilikan', 'Komoditas utama', 'Desa', 'Kecamatan', 'Lintang', 'Bujur'],
                array_map(fn ($l) => [kode('LHN', $l['id']), $l['nama'], $l['petani'], $this->koma($l['luas_ha']), $l['jenis'], $l['kepemilikan'], $l['komoditas'], $l['desa'], $l['kecamatan'], $this->koma($l['latitude']), $this->koma($l['longitude'])], $model->findAll()));
        }

        return view('lahan/daftar', ['judul' => 'Lahan', 's' => $s, 'data' => $model->paginate(20), 'pager' => $model->pager]);
    }

    public function cari()
    {
        $baris = model(LahanModel::class)->daftar($this->batasi($this->saring(['q', 'petani_id'])))->findAll(20);

        return $this->response->setJSON(array_map(static fn ($l) => [
            'value' => $l['id'], 'text' => $l['nama'] . ' - ' . $l['petani'] . ' (' . desimal($l['luas_ha'], 4) . ' ha)',
            'luas'  => untukIsian($l['luas_ha']), 'komoditas_id' => $l['komoditas_id'],
        ], $baris));
    }

    public function lihat(int $id)
    {
        $l = $this->wajibAda(model(LahanModel::class)->daftar([])->find($id));

        return view('lahan/lihat', ['judul' => $l['nama'], 'l' => $l, 'panen' => model(PanenModel::class)->daftar(['lahan_id' => $id])->findAll(), 'musim' => model(MusimModel::class)->daftar(['lahan_id' => $id])->findAll(3), 'kegiatan' => KegiatanTani::ambil(['lahan_id' => $id], 3), 'biaya' => model(BiayaModel::class)->daftar(['lahan_id' => $id])->findAll()]);
    }

    public function formulir(int $id = 0)
    {
        $l = $id ? $this->wajibAda(model(LahanModel::class)->find($id)) : ['id' => 0, 'petani_id' => $this->saring(['petani_id'])['petani_id']];
        // Desa dan kecamatan petani dipakai sebagai isian awal lahan baru.
        $p = model(PetaniModel::class)->find((int) old('petani_id', $l['petani_id']));
        if (! $id && $p) {
            $l += ['desa' => $p['desa'], 'kecamatan' => $p['kecamatan']];
        }

        // Lahan tanpa titik: peta dibuka di sekitar lahan lain di kecamatan yang sama, atau di sekitar semua lahan.
        $t = db_connect()->table('lahan')->select('AVG(latitude) AS a, AVG(longitude) AS b')->where('latitude IS NOT NULL');
        $dekat = (clone $t)->where('kecamatan', $l['kecamatan'] ?? '')->get()->getRowArray();
        $dekat = $dekat['a'] === null ? $t->get()->getRowArray() : $dekat;

        return view('lahan/formulir', ['pusat' => $dekat['a'] === null ? null : [(float) $dekat['a'], (float) $dekat['b']], 'judul' => $id ? 'Ubah data lahan' : 'Tambah lahan', 'l' => $l, 'petani' => $p ? [$p['id'] => $p['nama'] . ' (' . $p['desa'] . ')'] : [], 'komoditas' => AcuanModel::pilihan('komoditas')]);
    }

    public function simpan()
    {
        $model = model(LahanModel::class);
        $data  = $this->ambil(['petani_id', 'nama', 'jenis', 'kepemilikan', 'komoditas_id', 'desa', 'kecamatan', 'catatan', 'latitude', 'longitude'], ['luas_ha']);
        foreach (['latitude', 'longitude'] as $k) {
            $data[$k] = $data[$k] === null ? null : str_replace(',', '.', $data[$k]);
        }
        $id = $this->rekam($model, $data, $this->idPost(), 'lahan', (string) $data['nama']);

        return $id ? redirect()->to("lahan/{$id}")->with('sukses', 'Data lahan tersimpan.') : $this->salah($model->errors());
    }

    public function hapus(int $id)
    {
        $model = model(LahanModel::class);
        $l     = $this->wajibAda($model->find($id));

        return $this->buang($model, $id, 'lahan', $l['nama'], 'Lahan ini masih dipakai di catatan musim tanam, panen, biaya, kegiatan, atau pemodalan, jadi tidak bisa dihapus.', 'lahan');
    }
}
