<?php

namespace App\Controllers;

use App\Libraries\Pagu;
use App\Models\AcuanModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Acuan extends BaseController
{
    private function jenis(string $jenis): array
    {
        return AcuanModel::JENIS[$jenis] ?? throw PageNotFoundException::forPageNotFound();
    }

    /** Kolom yang boleh diisi pengguna ini. */
    private function kolom(array $j): array
    {
        return saya('peran') === 'admin' ? $j['kolom'] : array_diff_key($j['kolom'], array_flip($j['admin'] ?? []));
    }

    public function index(string $jenis)
    {
        $j = $this->jenis($jenis);
        $m = AcuanModel::untuk($jenis)->orderBy('nama');

        return view('acuan/daftar', ['judul' => $j['judul'], 'jenis' => $jenis, 'j' => $j, 'data' => $m->paginate(30), 'pager' => $m->pager, 'terpakai' => $jenis === 'kelompok' ? Pagu::terpakai() : []]);
    }

    public function formulir(string $jenis, int $id = 0)
    {
        $j = $this->jenis($jenis);
        $b = $id ? $this->wajibAda(AcuanModel::untuk($jenis)->find($id)) : ['id' => 0];

        return view('acuan/formulir', ['judul' => ($id ? 'Ubah ' : 'Tambah ') . mb_strtolower($j['judul']), 'jenis' => $jenis, 'j' => ['kolom' => $this->kolom($j)] + $j, 'b' => $b]);
    }

    public function simpan(string $jenis)
    {
        $j     = $this->jenis($jenis);
        $model = AcuanModel::untuk($jenis);
        $data  = $this->ambil(array_keys(array_diff_key($this->kolom($j), ['pagu' => 1])), isset($this->kolom($j)['pagu']) ? ['pagu'] : []);
        $id    = $this->rekam($model, $data, $this->idPost(), mb_strtolower($j['judul']), (string) $data['nama']);

        return $id ? redirect()->to("acuan/{$jenis}")->with('sukses', $j['judul'] . ' tersimpan.') : $this->salah($model->errors());
    }

    public function hapus(string $jenis, int $id)
    {
        $j     = $this->jenis($jenis);
        $model = AcuanModel::untuk($jenis);
        $b     = $this->wajibAda($model->find($id));

        return $this->buang($model, $id, mb_strtolower($j['judul']), $b['nama'], $b['nama'] . ' masih dipakai oleh data lain, jadi tidak bisa dihapus.', "acuan/{$jenis}");
    }
}
