<?php

namespace App\Controllers;

use App\Filters\MasukFilter;
use App\Models\PenggunaModel;

class Masuk extends BaseController
{
    public function index()
    {
        if (session('saya')) {
            return redirect()->to('/');
        }
        if (Pasang::perlu()) {
            return redirect()->to('pasang');
        }

        return view('masuk', ['judul' => 'Masuk']);
    }

    public function proses()
    {
        $email = mb_strtolower(trim((string) $this->request->getPost('email')));
        $sandi = (string) $this->request->getPost('sandi');

        // Paling banyak 10 percobaan per menit dari satu alamat, dan 10 per 10 menit untuk satu akun.
        $ip = service('throttler')->check('masuk-ip-' . md5($this->request->getIPAddress()), 10, MINUTE);
        if (! $ip || ! service('throttler')->check('masuk-akun-' . md5($email), 10, 10 * MINUTE)) {
            return redirect()->to('masuk')->with('gagal', 'Terlalu banyak percobaan. Tunggu beberapa menit lalu coba lagi.');
        }

        $model = model(PenggunaModel::class);
        $p     = $model->where('email', $email)->first();
        // Sandi tetap diperiksa walau email tidak ada, supaya lama jawabannya sama.
        $cocok = password_verify($sandi, $p['sandi'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        if (! $p || ! $cocok || ! $p['aktif']) {
            return redirect()->to('masuk')->withInput()->with('gagal', 'Email atau kata sandi tidak cocok.');
        }

        $sesi = session();
        $sesi->regenerate(true);
        $sesi->set('saya', MasukFilter::ringkas($p));
        db_connect()->table('pengguna')->where('id', $p['id'])->update(['masuk_terakhir' => date('Y-m-d H:i:s')]);
        $tujuan = $sesi->get('tujuan') ?: site_url('/');
        $sesi->remove('tujuan');

        return redirect()->to($tujuan);
    }

    public function keluar()
    {
        session()->destroy();

        return redirect()->to('masuk');
    }
}
