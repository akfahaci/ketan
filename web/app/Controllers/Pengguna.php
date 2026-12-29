<?php

namespace App\Controllers;

use App\Models\PenggunaModel;
use App\Models\PetaniModel;

class Pengguna extends BaseController
{
    public function index()
    {
        $m = model(PenggunaModel::class)->select('pengguna.*, p.nama AS petani')->join('petani p', 'p.id = pengguna.petani_id', 'left')->orderBy('pengguna.nama');

        return view('pengguna/daftar', ['judul' => 'Pengguna', 'data' => $m->paginate(30), 'pager' => $m->pager]);
    }

    public function formulir(int $id = 0)
    {
        $u = $id ? $this->wajibAda(model(PenggunaModel::class)->find($id), '') : ['id' => 0, 'peran' => 'petugas', 'petani_id' => null, 'aktif' => 1];
        // Dibuka dari halaman petani: akunnya langsung tertaut ke petani itu.
        $untuk = $id ? 0 : (int) $this->saring(['petani_id'])['petani_id'];
        if ($untuk && $ada = model(PenggunaModel::class)->where('petani_id', $untuk)->first()) {
            return redirect()->to("pengguna/{$ada['id']}/ubah");
        }
        $p = model(PetaniModel::class)->find((int) old('petani_id', $u['petani_id'] ?? $untuk));
        if ($untuk && $p) {
            $u = ['nama' => $p['nama'], 'peran' => 'petani', 'petani_id' => $p['id']] + $u;
        }

        return view('pengguna/formulir', ['judul' => $id ? 'Ubah pengguna' : ($untuk && $p ? 'Buat akun petani' : 'Tambah pengguna'), 'u' => $u, 'petani' => $p ? [$p['id'] => $p['nama'] . ' (' . $p['desa'] . ')'] : []]);
    }

    public function simpan()
    {
        $model         = model(PenggunaModel::class);
        $id            = $this->idPost();
        $data          = $this->ambil(['nama', 'email', 'peran', 'petani_id', 'aktif']);
        $data['email'] = mb_strtolower((string) $data['email']);
        if ($id === saya('id') && ($data['peran'] !== 'admin' || $data['aktif'] !== '1')) {
            return $this->salah(['peran' => 'Anda tidak bisa mencabut akses admin akun Anda sendiri.']);
        }
        if ($data['peran'] !== 'petani') {
            $data['petani_id'] = null;
        } elseif (! $data['petani_id']) {
            return $this->salah(['petani_id' => 'Pilih data petani untuk akun ini.']);
        }
        if (! $id || $this->request->getPost('sandi') !== '') {
            if (! $this->validate(Akun::ATURAN_SANDI)) {
                return $this->salah($this->validator->getErrors());
            }
            $data['sandi'] = password_hash((string) $this->request->getPost('sandi'), PASSWORD_DEFAULT);
        }
        if (! $this->rekam($model, $data, $id, 'pengguna', $data['email'])) {
            return $this->salah($model->errors());
        }
        if ($id === saya('id')) {
            session()->set('saya', \App\Filters\MasukFilter::ringkas($model->find($id)));
        }

        if (! $id && $data['petani_id']) {
            return redirect()->to("petani/{$data['petani_id']}")->with('sukses', "Akun sudah dibuat. {$data['nama']} bisa masuk dengan email {$data['email']} dan kata sandi yang tadi Anda isi.");
        }

        return redirect()->to('pengguna')->with('sukses', 'Pengguna tersimpan.');
    }

    public function riwayat()
    {
        $m     = db_connect()->table('riwayat r')->select('r.*, u.nama AS pengguna')->join('pengguna u', 'u.id = r.pengguna_id', 'left');
        $hal   = max(1, (int) $this->saring(['page'])['page']);
        $pager = service('pager');
        $total = db_connect()->table('riwayat')->countAllResults();
        $pager->store('default', $hal, 50, $total);

        return view('pengguna/riwayat', ['judul' => 'Riwayat perubahan', 'data' => $m->orderBy('r.id', 'DESC')->get(50, ($hal - 1) * 50)->getResultArray(), 'pager' => $pager]);
    }
}
