<?php

namespace App\Models;

class LahanModel extends ModelDasar
{
    public const JENIS       = ['Sawah irigasi', 'Sawah tadah hujan', 'Tegalan', 'Kebun', 'Pekarangan', 'Lainnya'];
    public const KEPEMILIKAN = ['Milik sendiri', 'Sewa', 'Bagi hasil', 'Lainnya'];

    protected $table         = 'lahan';
    protected $allowedFields = ['petani_id', 'nama', 'luas_ha', 'jenis', 'kepemilikan', 'komoditas_id', 'desa', 'kecamatan', 'latitude', 'longitude', 'catatan'];

    protected function initialize(): void
    {
        $this->aturan([
            'petani_id'    => ['Petani', 'required|is_not_unique[petani.id]'],
            'nama'         => ['Nama lahan', 'required|max_length[100]'],
            'luas_ha'      => ['Luas', 'required|decimal|greater_than[0]|less_than_equal_to[1000]'],
            'jenis'        => ['Jenis lahan', 'required|in_list[' . implode(',', self::JENIS) . ']'],
            'kepemilikan'  => ['Status kepemilikan', 'required|in_list[' . implode(',', self::KEPEMILIKAN) . ']'],
            'komoditas_id' => ['Komoditas utama', 'permit_empty|is_not_unique[komoditas.id]'],
            'desa'         => ['Desa', 'required|max_length[80]'],
            'kecamatan'    => ['Kecamatan', 'required|max_length[80]'],
            'latitude'     => ['Lintang', 'permit_empty|required_with[longitude]|decimal|greater_than_equal_to[-90]|less_than_equal_to[90]'],
            'longitude'    => ['Bujur', 'permit_empty|required_with[latitude]|decimal|greater_than_equal_to[-180]|less_than_equal_to[180]'],
            'catatan'      => ['Catatan', 'permit_empty|max_length[2000]'],
        ]);
    }

    public function daftar(array $s): self
    {
        $this->select('lahan.*, p.nama AS petani, k.nama AS komoditas')
            ->join('petani p', 'p.id = lahan.petani_id')
            ->join('komoditas k', 'k.id = lahan.komoditas_id', 'left')
            ->orderBy('p.nama')->orderBy('lahan.nama')->orderBy('lahan.id');
        if ($s['q'] ?? '') {
            $this->groupStart()->like('lahan.nama', $s['q'])->orLike('p.nama', $s['q'])->orLike('lahan.desa', $s['q'])->groupEnd();
        }
        if ($s['jenis'] ?? '') {
            $this->where('lahan.jenis', $s['jenis']);
        }
        if ($s['titik'] ?? '') {
            $this->where($s['titik'] === 'ada' ? 'lahan.latitude IS NOT NULL' : 'lahan.latitude IS NULL');
        }
        if ($s['petani_id'] ?? '') {
            $this->where('lahan.petani_id', $s['petani_id']);
        }

        return $this;
    }
}
