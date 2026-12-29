<?php

namespace App\Models;

class BiayaModel extends ModelDasar
{
    public const JENIS = ['Benih', 'Pupuk', 'Pestisida', 'Tenaga kerja', 'Alat dan mesin', 'Pengairan', 'Sewa lahan', 'Angkutan', 'Lainnya'];

    protected $table         = 'biaya';
    protected $allowedFields = ['lahan_id', 'petani_id', 'komoditas_id', 'tanggal', 'jenis', 'tahap', 'jumlah', 'catatan'];

    protected function initialize(): void
    {
        $this->aturan([
            'lahan_id'     => ['Lahan', 'required|is_not_unique[lahan.id]'],
            'petani_id'    => ['Petani', 'required|is_not_unique[petani.id]'],
            'komoditas_id' => ['Komoditas', 'permit_empty|is_not_unique[komoditas.id]'],
            'tanggal'      => ['Tanggal', 'required|valid_date[Y-m-d]|tidakMasaDepan'],
            'jenis'        => ['Jenis biaya', 'required|in_list[' . implode(',', self::JENIS) . ']'],
            'tahap'        => ['Tahap pertanian', 'permit_empty|in_list[1,2,3,4,5,6]'],
            'jumlah'       => ['Jumlah', 'required|is_natural_no_zero|less_than_equal_to[100000000000]'],
            'catatan'      => ['Catatan', 'permit_empty|max_length[200]'],
        ]);
    }

    public function daftar(array $s): self
    {
        $this->select('biaya.*, l.nama AS lahan, p.nama AS petani, k.nama AS komoditas')
            ->select('(SELECT COUNT(*) FROM kegiatan_foto f WHERE f.biaya_id = biaya.id) AS jumlah_foto', false)
            ->join('lahan l', 'l.id = biaya.lahan_id')
            ->join('petani p', 'p.id = biaya.petani_id')
            ->join('komoditas k', 'k.id = biaya.komoditas_id', 'left')
            ->orderBy('biaya.tanggal', 'DESC')->orderBy('biaya.id', 'DESC');
        if ($s['q'] ?? '') {
            $this->groupStart()->like('l.nama', $s['q'])->orLike('p.nama', $s['q'])->orLike('biaya.catatan', $s['q'])->groupEnd();
        }
        if ($s['tahun'] ?? '') {
            $this->where('biaya.tanggal >=', (int) $s['tahun'] . '-01-01')->where('biaya.tanggal <=', (int) $s['tahun'] . '-12-31');
        }
        foreach (['jenis', 'petani_id', 'lahan_id'] as $k) {
            if ($s[$k] ?? '') {
                $this->where('biaya.' . $k, $s[$k]);
            }
        }

        return $this;
    }
}
