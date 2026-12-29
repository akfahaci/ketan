<?php

namespace App\Controllers;

use App\Models\PenggunaModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;

/**
 * Pemasangan pertama lewat browser: membuat tabel dan akun admin.
 * Hanya terbuka selama belum ada pengguna, dan meminta kode dari berkas .env.
 */
class Pasang extends BaseController
{
    public static function perlu(): bool
    {
        try {
            $db = db_connect();

            return ! $db->tableExists('pengguna', false) || $db->table('pengguna')->countAllResults() === 0;
        } catch (DatabaseException) {
            return true;
        }
    }

    public function index()
    {
        if (! self::perlu()) {
            throw PageNotFoundException::forPageNotFound();
        }
        $db = '';
        try {
            db_connect()->initialize();
        } catch (DatabaseException) {
            $db = 'Basis data belum tersambung. Periksa nama basis data, pengguna, dan sandinya di berkas .env.';
        }

        return view('pasang', ['judul' => 'Pemasangan', 'masalah' => $db, 'adaKode' => (string) env('ketan.kodePasang') !== '']);
    }

    public function proses()
    {
        if (! self::perlu()) {
            throw PageNotFoundException::forPageNotFound();
        }
        if (! service('throttler')->check('pasang-' . md5($this->request->getIPAddress()), 5, MINUTE)) {
            return redirect()->to('pasang')->with('gagal', 'Terlalu banyak percobaan. Tunggu satu menit.');
        }
        $kode = (string) env('ketan.kodePasang');
        if ($kode === '' || ! hash_equals($kode, trim((string) $this->request->getPost('kode')))) {
            return $this->salah(['kode' => 'Kode pemasangan tidak cocok dengan yang ada di berkas .env.']);
        }
        if (! $this->validate(Akun::ATURAN_SANDI)) {
            return $this->salah($this->validator->getErrors());
        }

        service('migrations')->setNamespace('App')->latest();
        $model = model(PenggunaModel::class);
        $data  = $this->ambil(['nama', 'email']);
        $id    = $this->rekam($model, [
            'nama'  => $data['nama'], 'email' => mb_strtolower((string) $data['email']), 'peran' => 'admin', 'aktif' => 1,
            'sandi' => password_hash((string) $this->request->getPost('sandi'), PASSWORD_DEFAULT),
        ], 0, 'pengguna', 'Pemasangan pertama');
        if (! $id) {
            return $this->salah($model->errors());
        }
        if ($this->request->getPost('contoh')) {
            Database::seeder()->call('Contoh');
        }

        return redirect()->to('masuk')->with('sukses', 'KETAN siap dipakai. Silakan masuk dengan akun admin yang baru dibuat.');
    }
}
