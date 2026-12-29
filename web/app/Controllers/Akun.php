<?php

namespace App\Controllers;

use App\Filters\MasukFilter;
use App\Models\PenggunaModel;

class Akun extends BaseController
{
    public const ATURAN_SANDI = [
        'sandi'       => ['label' => 'Kata sandi', 'rules' => 'required|min_length[8]|max_length[72]'],
        'sandi_ulang' => ['label' => 'Ulangi kata sandi', 'rules' => 'required|matches[sandi]'],
    ];

    public function index()
    {
        return view('akun', ['judul' => 'Akun saya', 'p' => model(PenggunaModel::class)->find(saya('id'))]);
    }

    public function simpan()
    {
        $model = model(PenggunaModel::class);
        $p     = $model->find(saya('id'));
        if (! password_verify((string) $this->request->getPost('sandi_lama'), $p['sandi'])) {
            return $this->salah(['sandi_lama' => 'Kata sandi sekarang tidak cocok.']);
        }
        if (! $this->validate(self::ATURAN_SANDI)) {
            return $this->salah($this->validator->getErrors());
        }
        $p['sandi'] = password_hash((string) $this->request->getPost('sandi'), PASSWORD_DEFAULT);
        $model->update($p['id'], ['sandi' => $p['sandi']]);
        session()->set('saya', MasukFilter::ringkas($p));
        $this->catat('Mengganti sandi', 'pengguna', (int) $p['id']);

        return redirect()->to('akun')->with('sukses', 'Kata sandi sudah diganti. Perangkat lain harus masuk ulang.');
    }
}
