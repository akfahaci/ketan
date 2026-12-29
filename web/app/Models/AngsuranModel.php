<?php

namespace App\Models;

class AngsuranModel extends ModelDasar
{
    public const CARA = ['Tunai', 'Transfer', 'Hasil panen'];

    protected $table         = 'angsuran';
    protected $allowedFields = ['pemodalan_id', 'tanggal', 'jumlah', 'cara', 'catatan', 'pengguna_id'];

    protected function initialize(): void
    {
        $this->aturan([
            'tanggal' => ['Tanggal', 'required|valid_date[Y-m-d]|tidakMasaDepan'],
            'jumlah'  => ['Jumlah', 'required|is_natural_no_zero|less_than_equal_to[' . PemodalanModel::MAKS . ']'],
            'cara'    => ['Cara bayar', 'required|in_list[Tunai,Transfer,Hasil panen]'],
            'catatan' => ['Catatan', 'permit_empty|max_length[200]'],
        ]);
    }
}
