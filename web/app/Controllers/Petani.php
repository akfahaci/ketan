<?php

namespace App\Controllers;

use App\Models\AcuanModel;
use App\Models\KegiatanModel;
use App\Models\LahanModel;
use App\Models\PanenModel;
use App\Models\PemodalanModel;
use App\Models\PenggunaModel;
use App\Models\PetaniModel;

class Petani extends BaseController
{
    public function index()
    {
        $s     = $this->saring(['q', 'kelompok_id', 'status']);
        $model = model(PetaniModel::class)->daftar($s);
        if ($this->request->getGet('ekspor')) {
            $this->catat('Mengekspor', 'petani', null);

            return $this->csv('petani', ['Kode', 'NIK', 'Nama', 'Jenis kelamin', 'Tanggal lahir', 'No HP', 'Alamat', 'Desa', 'Kecamatan', 'Kabupaten', 'Kelompok tani', 'Status', 'Jumlah lahan', 'Luas (ha)'],
                array_map(fn ($p) => [kode('PTN', $p['id']), $p['nik'], $p['nama'], $p['jenis_kelamin'], $p['tanggal_lahir'], $p['no_hp'], $p['alamat'], $p['desa'], $p['kecamatan'], $p['kabupaten'], $p['kelompok'], $p['status'], $p['jumlah_lahan'], $this->koma($p['luas'])], $model->findAll()));
        }

        return view('petani/daftar', ['judul' => 'Petani', 's' => $s, 'data' => $model->paginate(20), 'pager' => $model->pager, 'kelompok' => AcuanModel::pilihan('kelompok')]);
    }

    /** Pilihan petani untuk isian formulir. */
    public function cari()
    {
        $baris = model(PetaniModel::class)->daftar(['q' => $this->saring(['q'])['q'], 'status' => 'Aktif'])->findAll(20);

        return $this->response->setJSON(array_map(static fn ($p) => ['value' => $p['id'], 'text' => $p['nama'] . ' (' . $p['desa'] . ')'], $baris));
    }

    public function lihat(int $id)
    {
        $p = $this->wajibAda(model(PetaniModel::class)->select('petani.*, k.nama AS kelompok')->join('kelompok_tani k', 'k.id = petani.kelompok_id', 'left')->find($id), 'id');

        return view('petani/lihat', [
            'judul' => $p['nama'], 'p' => $p,
            'lahan' => model(LahanModel::class)->daftar(['petani_id' => $id])->findAll(),
            'panen' => model(PanenModel::class)->daftar(['petani_id' => $id])->findAll(10),
            'modal' => model(PemodalanModel::class)->daftar(['petani_id' => $id])->findAll(),
            'akun'  => saya('peran') === 'admin' ? model(PenggunaModel::class)->where('petani_id', $id)->first() : null,
            'kegiatan' => model(KegiatanModel::class)->daftar(['petani_id' => $id])->findAll(3),
            'total' => db_connect()->table('panen')->select('COALESCE(SUM(jumlah_kg), 0) AS kg, COALESCE(SUM(nilai), 0) AS nilai')->where('petani_id', $id)->get()->getRowArray(),
        ]);
    }

    public function formulir(int $id = 0)
    {
        $p = $id ? $this->wajibAda(model(PetaniModel::class)->find($id), 'id') : ['id' => 0, 'status' => 'Aktif'];

        return view('petani/formulir', ['judul' => $id ? 'Ubah data petani' : 'Tambah petani', 'p' => $p, 'kelompok' => AcuanModel::pilihan('kelompok')]);
    }

    public function simpan()
    {
        $model = model(PetaniModel::class);
        $data  = $this->ambil(['nik', 'nama', 'jenis_kelamin', 'tanggal_lahir', 'no_hp', 'alamat', 'desa', 'kecamatan', 'kabupaten', 'kelompok_id', 'status', 'catatan']);
        $id    = $this->rekam($model, $data, $this->idPost(), 'petani', (string) $data['nama']);

        return $id ? redirect()->to("petani/{$id}")->with('sukses', 'Data petani tersimpan.') : $this->salah($model->errors());
    }

    public function hapus(int $id)
    {
        $model = model(PetaniModel::class);
        $p     = $this->wajibAda($model->find($id), 'id');

        return $this->buang($model, $id, 'petani', $p['nama'], 'Petani ini masih punya lahan, hasil panen, biaya, pemodalan, kegiatan, atau akun. Ubah statusnya menjadi Nonaktif bila sudah tidak bertani.', 'petani');
    }
}
