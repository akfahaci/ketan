<?php

namespace App\Models;

class PetaniModel extends ModelDasar
{
    public const KELAMIN = ['Laki-laki', 'Perempuan'];
    public const STATUS  = ['Aktif', 'Nonaktif'];

    protected $table         = 'petani';
    protected $allowedFields = ['nik', 'nama', 'jenis_kelamin', 'tanggal_lahir', 'no_hp', 'alamat', 'desa', 'kecamatan', 'kabupaten', 'kelompok_id', 'status', 'catatan'];

    /** Petani yang punya akun mengirim pengajuan modalnya sendiri. */
    public static function punyaAkun(int $id): bool
    {
        return db_connect()->table('pengguna')->where(['petani_id' => $id, 'aktif' => 1])->countAllResults() > 0;
    }

    protected function initialize(): void
    {
        $this->aturan([
            'nik'           => ['NIK', 'permit_empty|numeric|exact_length[16]|is_unique[petani.nik,id,{id}]'],
            'nama'          => ['Nama', 'required|max_length[100]'],
            'jenis_kelamin' => ['Jenis kelamin', 'required|in_list[Laki-laki,Perempuan]'],
            'tanggal_lahir' => ['Tanggal lahir', 'permit_empty|valid_date[Y-m-d]|tidakMasaDepan'],
            'no_hp'         => ['Nomor HP', 'permit_empty|max_length[20]|regex_match[/^\+?[0-9 \-]{8,20}$/]'],
            'alamat'        => ['Alamat', 'permit_empty|max_length[200]'],
            'desa'          => ['Desa', 'required|max_length[80]'],
            'kecamatan'     => ['Kecamatan', 'required|max_length[80]'],
            'kabupaten'     => ['Kabupaten', 'required|max_length[80]'],
            'kelompok_id'   => ['Kelompok tani', 'permit_empty|is_not_unique[kelompok_tani.id]'],
            'status'        => ['Status', 'required|in_list[Aktif,Nonaktif]'],
            'catatan'       => ['Catatan', 'permit_empty|max_length[2000]'],
        ]);
    }

    public function daftar(array $s): self
    {
        $this->select('petani.*, k.nama AS kelompok,
                (SELECT COUNT(*) FROM lahan l WHERE l.petani_id = petani.id) AS jumlah_lahan,
                (SELECT COALESCE(SUM(l.luas_ha), 0) FROM lahan l WHERE l.petani_id = petani.id) AS luas')
            ->join('kelompok_tani k', 'k.id = petani.kelompok_id', 'left')
            ->orderBy('petani.nama')->orderBy('petani.id');
        if ($s['q'] ?? '') {
            $this->groupStart()->like('petani.nama', $s['q'])->orLike('petani.nik', $s['q'])->orLike('petani.no_hp', $s['q'])->orLike('petani.desa', $s['q']);
            if (preg_match('/^PTN-0*(\d+)$/i', $s['q'], $c)) {
                $this->orWhere('petani.id', $c[1]);
            }
            $this->groupEnd();
        }
        if ($s['kelompok_id'] ?? '') {
            $this->where('petani.kelompok_id', $s['kelompok_id']);
        }
        if ($s['status'] ?? '') {
            $this->where('petani.status', $s['status']);
        }

        return $this;
    }
}
