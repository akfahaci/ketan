<?php

namespace App\Models;

class KegiatanModel extends ModelDasar
{
    public const JENIS = ['Olah tanah', 'Tanam', 'Pemupukan', 'Pengendalian hama', 'Pengairan', 'Panen', 'Penyuluhan', 'Pertemuan', 'Lainnya'];

    protected $table         = 'kegiatan';
    protected $allowedFields = ['petani_id', 'kelompok_id', 'lahan_id', 'tanggal', 'jenis', 'judul', 'uraian', 'pengguna_id'];

    protected function initialize(): void
    {
        $this->aturan([
            'petani_id'   => ['Petani', 'permit_empty|is_not_unique[petani.id]'],
            'kelompok_id' => ['Kelompok tani', 'permit_empty|is_not_unique[kelompok_tani.id]'],
            'tanggal'     => ['Tanggal', 'required|valid_date[Y-m-d]|tidakMasaDepan'],
            'jenis'       => ['Jenis kegiatan', 'required|in_list[' . implode(',', self::JENIS) . ']'],
            'judul'       => ['Nama kegiatan', 'required|max_length[120]'],
            'uraian'      => ['Uraian', 'permit_empty|max_length[5000]'],
        ]);
    }

    /**
     * Saringan petani_id hanya kegiatan petani itu. Saringan pemirsa ditambah kegiatan kelompoknya.
     * Saringan kelompok_id mencakup kegiatan kelompok dan kegiatan para anggotanya.
     */
    public function daftar(array $s): self
    {
        $this->select('kegiatan.*, p.nama AS petani, k.nama AS kelompok, l.nama AS lahan')
            ->select('(SELECT MIN(f.id) FROM kegiatan_foto f WHERE f.kegiatan_id = kegiatan.id) AS sampul, (SELECT COUNT(*) FROM kegiatan_foto f WHERE f.kegiatan_id = kegiatan.id) AS jumlah_foto', false)
            ->join('petani p', 'p.id = kegiatan.petani_id', 'left')
            ->join('kelompok_tani k', 'k.id = COALESCE(kegiatan.kelompok_id, p.kelompok_id)', 'left', false)
            ->join('lahan l', 'l.id = kegiatan.lahan_id', 'left')
            ->orderBy('kegiatan.tanggal', 'DESC')->orderBy('kegiatan.id', 'DESC');
        if ($s['q'] ?? '') {
            $this->groupStart()->like('kegiatan.judul', $s['q'])->orLike('p.nama', $s['q'])->orLike('k.nama', $s['q'])->orLike('kegiatan.uraian', $s['q'])->groupEnd();
        }
        if ($s['tahun'] ?? '') {
            $this->where('kegiatan.tanggal >=', (int) $s['tahun'] . '-01-01')->where('kegiatan.tanggal <=', (int) $s['tahun'] . '-12-31');
        }
        if ($s['pemirsa'] ?? '') {
            $kelompok = $this->db->table('petani')->select('kelompok_id')->where('id', $s['pemirsa'])->get()->getRow('kelompok_id');
            $this->groupStart()->where('kegiatan.petani_id', $s['pemirsa'])->orWhere('kegiatan.kelompok_id', $kelompok ?? 0)->groupEnd();
        }
        if ($s['kelompok_id'] ?? '') {
            $this->where('k.id', $s['kelompok_id']);
        }
        foreach (['jenis', 'petani_id'] as $k) {
            if ($s[$k] ?? '') {
                $this->where('kegiatan.' . $k, $s[$k]);
            }
        }

        return $this;
    }
}
