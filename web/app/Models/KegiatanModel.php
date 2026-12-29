<?php

namespace App\Models;

class KegiatanModel extends ModelDasar
{
    public const JENIS = ['Perencanaan', 'Olah tanah', 'Penyemaian', 'Tanam', 'Pemupukan', 'Penyiangan', 'Pengendalian hama', 'Pengairan', 'Panen', 'Pascapanen', 'Penyuluhan', 'Pertemuan', 'Lainnya'];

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

    /** Kegiatan beserta nama pemiliknya. Bila $petaniId diisi, hanya miliknya dan milik kelompoknya. */
    public function terlihat(?int $petaniId): self
    {
        $this->select('kegiatan.*, p.nama AS petani, k.nama AS kelompok, l.nama AS lahan')
            ->join('petani p', 'p.id = kegiatan.petani_id', 'left')
            ->join('kelompok_tani k', 'k.id = COALESCE(kegiatan.kelompok_id, p.kelompok_id)', 'left', false)
            ->join('lahan l', 'l.id = kegiatan.lahan_id', 'left');
        if ($petaniId !== null) {
            $kelompok = $this->db->table('petani')->select('kelompok_id')->where('id', $petaniId)->get()->getRow('kelompok_id');
            $this->groupStart()->where('kegiatan.petani_id', $petaniId)->orWhere('kegiatan.kelompok_id', $kelompok ?? 0)->groupEnd();
        }

        return $this;
    }
}
