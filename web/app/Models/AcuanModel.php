<?php

namespace App\Models;

/** Data acuan sederhana: kelompok tani, komoditas, dan sumber modal. */
class AcuanModel extends ModelDasar
{
    public const JENIS = [
        'kelompok' => [
            'tabel' => 'kelompok_tani', 'judul' => 'Kelompok tani',
            'kolom' => [
                'nama'      => ['Nama kelompok', 'required|max_length[100]|is_unique[kelompok_tani.nama,id,{id}]'],
                'ketua'     => ['Ketua', 'permit_empty|max_length[100]'],
                'desa'      => ['Desa', 'permit_empty|max_length[80]'],
                'kecamatan' => ['Kecamatan', 'permit_empty|max_length[80]'],
                'pagu'      => ['Pagu modal (Rp)', 'permit_empty|is_natural|less_than_equal_to[' . PemodalanModel::MAKS . ']'],
            ],
            // Hanya admin yang mengatur pagu.
            'admin' => ['pagu'],
        ],
        'komoditas' => [
            'tabel' => 'komoditas', 'judul' => 'Komoditas',
            'kolom' => [
                'nama'     => ['Nama komoditas', 'required|max_length[80]|is_unique[komoditas.nama,id,{id}]'],
                'kategori' => ['Kategori', 'required|in_list[Tanaman pangan,Hortikultura,Perkebunan,Lainnya]'],
            ],
            'pilihan' => ['kategori' => ['Tanaman pangan', 'Hortikultura', 'Perkebunan', 'Lainnya']],
        ],
        'sumber-modal' => [
            'tabel' => 'sumber_modal', 'judul' => 'Sumber modal',
            'kolom' => [
                'nama'   => ['Nama sumber', 'required|max_length[100]|is_unique[sumber_modal.nama,id,{id}]'],
                'jenis'  => ['Jenis', 'required|in_list[Bank,Koperasi,Pemerintah,Investor,Lainnya]'],
                'kontak' => ['Kontak', 'permit_empty|max_length[100]'],
            ],
            'pilihan' => ['jenis' => ['Bank', 'Koperasi', 'Pemerintah', 'Investor', 'Lainnya']],
        ],
    ];

    public static function untuk(string $jenis): self
    {
        $m                = new self();
        $m->table         = self::JENIS[$jenis]['tabel'];
        $m->allowedFields = array_keys(self::JENIS[$jenis]['kolom']);
        $m->aturan(self::JENIS[$jenis]['kolom']);

        return $m;
    }

    /** Pasangan id => nama untuk isian pilihan. */
    public static function pilihan(string $jenis): array
    {
        return array_column(self::untuk($jenis)->select('id, nama')->orderBy('nama')->findAll(), 'nama', 'id');
    }
}
