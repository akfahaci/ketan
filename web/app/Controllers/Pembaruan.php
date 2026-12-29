<?php

namespace App\Controllers;

use App\Libraries\Pembaru;
use Config\Versi;
use RuntimeException;

/** Menu Pembaruan aplikasi, khusus admin. */
class Pembaruan extends BaseController
{
    public function index()
    {
        $data = ['judul' => 'Pembaruan aplikasi', 'halangan' => (new Pembaru())->halangan(), 'diperiksa' => false, 'rilis' => null, 'masalah' => null];
        if ($this->request->getGet('periksa')) {
            $data['diperiksa'] = true;
            try {
                $data['rilis'] = (new Pembaru())->terbaru();
            } catch (RuntimeException $e) {
                $data['masalah'] = $e->getMessage();
            }
        }

        return view('pembaruan', $data);
    }

    public function pasang()
    {
        $pembaru = new Pembaru();
        if ($h = $pembaru->halangan()) {
            return redirect()->to('pembaruan')->with('gagal', $h);
        }
        @set_time_limit(600);
        ignore_user_abort(true);

        try {
            $rilis = $pembaru->terbaru();
            if (! $rilis || ! version_compare($rilis['versi'], Versi::VERSI, '>')) {
                return redirect()->to('pembaruan')->with('sukses', 'KETAN sudah memakai versi terbaru.');
            }
            $this->catat('Memperbarui', 'aplikasi', null, Versi::VERSI . ' ke ' . $rilis['versi']);
            $tujuan = site_url('pembaruan/selesai');
            session_write_close();
            $pembaru->pasang($rilis);
        } catch (RuntimeException $e) {
            log_message('error', 'Pembaruan gagal: ' . $e);
            session()->start();

            return redirect()->to('pembaruan')->with('gagal', $e->getMessage());
        }

        // Berkas sudah berganti, jadi langsung berhenti. Sisanya dikerjakan permintaan berikutnya dengan kode baru.
        header('Location: ' . $tujuan, true, 303);

        exit;
    }

    /** Menyesuaikan tabel dengan versi baru. Aman dibuka berulang kali. */
    public function selesai()
    {
        service('migrations')->setNamespace('App')->latest();
        // Pemasangan di komputer sendiri mendapat berkas untuk membuka KETAN dari HP.
        if (is_file(ROOTPATH . 'jalankan-ketan.bat') && ! is_file(ROOTPATH . 'jalankan-ketan-hp.bat')) {
            @copy(APPPATH . 'Lokal/jalankan-ketan-hp.bat', ROOTPATH . 'jalankan-ketan-hp.bat');
        }

        return redirect()->to('pembaruan')->with('sukses', 'KETAN sekarang memakai versi ' . Versi::VERSI . '.');
    }
}
