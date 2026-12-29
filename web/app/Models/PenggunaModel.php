<?php

namespace App\Models;

class PenggunaModel extends ModelDasar
{
    public const PERAN = ['admin' => 'Admin', 'petugas' => 'Petugas', 'petani' => 'Petani'];

    protected $table         = 'pengguna';
    protected $allowedFields = ['nama', 'email', 'sandi', 'peran', 'petani_id', 'aktif', 'masuk_terakhir'];

    protected function initialize(): void
    {
        $this->aturan([
            'nama'      => ['Nama', 'required|max_length[100]'],
            'email'     => ['Email', 'required|valid_email|max_length[120]|is_unique[pengguna.email,id,{id}]'],
            'peran'     => ['Peran', 'required|in_list[admin,petugas,petani]'],
            'petani_id' => ['Data petani', 'permit_empty|is_not_unique[petani.id]|is_unique[pengguna.petani_id,id,{id}]'],
            'aktif'     => ['Status', 'required|in_list[0,1]'],
        ]);
    }

    /** Berubah setiap kali sandi diganti, sehingga sesi lama di perangkat lain berakhir. */
    public static function sidik(array $p): string
    {
        return substr(hash('sha256', $p['sandi']), 0, 16);
    }
}
