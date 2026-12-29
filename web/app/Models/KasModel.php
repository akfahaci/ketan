<?php

namespace App\Models;

/** Buku kas modal. Saldonya selalu dijumlahkan dari baris-baris ini. */
class KasModel extends ModelDasar
{
    /** Yang dicatat sendiri oleh admin. Pencairan dan Pembayaran tercatat dari halaman pemodalan. */
    public const JENIS = ['Modal masuk', 'Modal keluar'];

    private const SALDO = "COALESCE(SUM(CASE WHEN jenis IN ('Modal masuk','Pembayaran') THEN CAST(jumlah AS SIGNED) ELSE -CAST(jumlah AS SIGNED) END), 0)";

    protected $table         = 'kas_modal';
    protected $allowedFields = ['tanggal', 'jenis', 'jumlah', 'keterangan', 'pemodalan_id', 'angsuran_id', 'pengguna_id'];

    protected function initialize(): void
    {
        $this->aturan([
            'tanggal'    => ['Tanggal', 'required|valid_date[Y-m-d]|tidakMasaDepan'],
            'jenis'      => ['Jenis', 'required|in_list[Modal masuk,Modal keluar,Pencairan,Pembayaran]'],
            'jumlah'     => ['Jumlah', 'required|is_natural_no_zero|less_than_equal_to[' . PemodalanModel::MAKS . ']'],
            'keterangan' => ['Keterangan', 'permit_empty|max_length[200]'],
        ]);
    }

    public function daftar(array $s): self
    {
        $this->select('kas_modal.*, p.nama AS petani, u.nama AS petugas')
            ->join('pemodalan m', 'm.id = kas_modal.pemodalan_id', 'left')
            ->join('petani p', 'p.id = m.petani_id', 'left')
            ->join('pengguna u', 'u.id = kas_modal.pengguna_id', 'left')
            ->orderBy('kas_modal.tanggal', 'DESC')->orderBy('kas_modal.id', 'DESC');
        if ($s['q'] ?? '') {
            $this->groupStart()->like('p.nama', $s['q'])->orLike('kas_modal.keterangan', $s['q'])->groupEnd();
        }
        if ($s['jenis'] ?? '') {
            $this->where('kas_modal.jenis', $s['jenis']);
        }

        return $this;
    }

    /** Dengan $kunci, buku kas dikunci sampai transaksi selesai supaya dua pencairan bersamaan tidak melampaui saldo. */
    public static function saldo(bool $kunci = false): int
    {
        return (int) db_connect()->query('SELECT ' . self::SALDO . ' AS saldo FROM kas_modal' . ($kunci ? ' FOR UPDATE' : ''))->getRow('saldo');
    }

    /** @return array<string, int> jumlah setiap jenis */
    public static function ringkas(): array
    {
        return array_map('intval', array_column(db_connect()->query('SELECT jenis, SUM(jumlah) AS n FROM kas_modal GROUP BY jenis')->getResultArray(), 'n', 'jenis'))
            + ['Modal masuk' => 0, 'Modal keluar' => 0, 'Pencairan' => 0, 'Pembayaran' => 0];
    }

    /** Membukukan pencairan di dalam transaksi pemanggil. Hasilnya alasan bila saldo tidak cukup. */
    public static function cairkan(int $pemodalanId, int $jumlah, string $tanggal, string $keterangan): ?string
    {
        $saldo = self::saldo(true);
        if ($jumlah > $saldo) {
            return 'Saldo kas modal ' . rupiah($saldo) . ' tidak cukup untuk mencairkan ' . rupiah($jumlah) . '. Catat dulu modal masuk di menu Kas modal.';
        }
        self::bukukan('Pencairan', $jumlah, $tanggal, ['pemodalan_id' => $pemodalanId, 'keterangan' => $keterangan]);

        return null;
    }

    public static function bukukan(string $jenis, int $jumlah, string $tanggal, array $lain): void
    {
        $kini = date('Y-m-d H:i:s');
        db_connect()->table('kas_modal')->insert(['jenis' => $jenis, 'jumlah' => $jumlah, 'tanggal' => $tanggal, 'pengguna_id' => saya('id'), 'created_at' => $kini, 'updated_at' => $kini] + $lain);
    }
}
