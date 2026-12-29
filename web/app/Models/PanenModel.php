<?php

namespace App\Models;

class PanenModel extends ModelDasar
{
    public const MUTU = ['A', 'B', 'C'];

    protected $table         = 'panen';
    protected $allowedFields = ['lahan_id', 'petani_id', 'komoditas_id', 'tanggal_tanam', 'tanggal_panen', 'luas_panen_ha', 'jumlah_kg', 'mutu', 'harga_per_kg', 'catatan'];

    protected function initialize(): void
    {
        $this->aturan([
            'lahan_id'      => ['Lahan', 'required|is_not_unique[lahan.id]'],
            'petani_id'     => ['Petani', 'required|is_not_unique[petani.id]'],
            'komoditas_id'  => ['Komoditas', 'required|is_not_unique[komoditas.id]'],
            'tanggal_tanam' => ['Tanggal tanam', 'permit_empty|valid_date[Y-m-d]|tidakSesudah[tanggal_panen]'],
            'tanggal_panen' => ['Tanggal panen', 'required|valid_date[Y-m-d]|tidakMasaDepan'],
            'luas_panen_ha' => ['Luas panen', 'required|decimal|greater_than[0]|less_than_equal_to[1000]'],
            'jumlah_kg'     => ['Jumlah hasil', 'required|decimal|greater_than[0]|less_than_equal_to[100000000]'],
            'mutu'          => ['Mutu', 'permit_empty|in_list[A,B,C]'],
            'harga_per_kg'  => ['Harga per kg', 'permit_empty|is_natural|less_than_equal_to[100000000]'],
            'catatan'       => ['Catatan', 'permit_empty|max_length[2000]'],
        ]);
    }

    public function daftar(array $s): self
    {
        $this->select('panen.*, l.nama AS lahan, p.nama AS petani, k.nama AS komoditas')
            ->select('(SELECT COUNT(*) FROM kegiatan_foto f WHERE f.panen_id = panen.id) AS jumlah_foto', false)
            ->join('lahan l', 'l.id = panen.lahan_id')
            ->join('petani p', 'p.id = panen.petani_id')
            ->join('komoditas k', 'k.id = panen.komoditas_id')
            ->orderBy('panen.tanggal_panen', 'DESC')->orderBy('panen.id', 'DESC');
        if ($s['q'] ?? '') {
            $this->groupStart()->like('l.nama', $s['q'])->orLike('p.nama', $s['q'])->orLike('l.desa', $s['q'])->groupEnd();
        }
        if ($s['tahun'] ?? '') {
            $this->where('panen.tanggal_panen >=', (int) $s['tahun'] . '-01-01')->where('panen.tanggal_panen <=', (int) $s['tahun'] . '-12-31');
        }
        foreach (['komoditas_id', 'petani_id', 'lahan_id'] as $k) {
            if ($s[$k] ?? '') {
                $this->where('panen.' . $k, $s[$k]);
            }
        }

        return $this;
    }
}
