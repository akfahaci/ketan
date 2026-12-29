<?php

namespace App\Models;

class PemodalanModel extends ModelDasar
{
    public const SKEMA  = ['Pinjaman', 'Bagi hasil', 'Hibah'];
    public const STATUS = ['Diajukan', 'Disetujui', 'Ditolak', 'Dicairkan', 'Lunas'];
    public const MAKS   = 100_000_000_000;

    protected $table         = 'pemodalan';
    protected $allowedFields = ['petani_id', 'lahan_id', 'musim_id', 'sumber_id', 'pengaju_id', 'skema', 'tujuan', 'jumlah_diajukan', 'jumlah_disetujui', 'jumlah_cair', 'persen', 'tenor_bulan', 'tanggal_pengajuan', 'tanggal_putusan', 'tanggal_cair', 'jatuh_tempo', 'status', 'catatan_putusan', 'alasan_sekaligus'];

    protected function initialize(): void
    {
        $this->aturan([
            'petani_id'         => ['Petani', 'required|is_not_unique[petani.id]'],
            'lahan_id'          => ['Lahan', 'permit_empty|is_not_unique[lahan.id]'],
            'sumber_id'         => ['Sumber modal', 'permit_empty|is_not_unique[sumber_modal.id]'],
            'skema'             => ['Skema', 'required|in_list[Pinjaman,Bagi hasil,Hibah]'],
            'tujuan'            => ['Tujuan penggunaan', 'required|max_length[200]'],
            'jumlah_diajukan'   => ['Jumlah diajukan', 'required|is_natural_no_zero|less_than_equal_to[' . self::MAKS . ']'],
            'jumlah_disetujui'  => ['Jumlah disetujui', 'permit_empty|is_natural_no_zero|less_than_equal_to[' . self::MAKS . ']'],
            'persen'            => ['Persen', 'required|decimal|greater_than_equal_to[0]|less_than_equal_to[100]'],
            'tenor_bulan'       => ['Jangka waktu', 'required|is_natural_no_zero|less_than_equal_to[120]'],
            'tanggal_pengajuan' => ['Tanggal pengajuan', 'required|valid_date[Y-m-d]|tidakMasaDepan'],
            'tanggal_cair'      => ['Tanggal cair', 'permit_empty|valid_date[Y-m-d]|tidakMasaDepan'],
            'alasan_sekaligus'  => ['Alasan', 'permit_empty|max_length[200]'],
            'catatan_putusan'   => ['Catatan', 'permit_empty|max_length[200]'],
        ]);
    }

    public function daftar(array $s): self
    {
        $this->select('pemodalan.*, p.nama AS petani, u.nama AS pengaju, u.peran AS peran_pengaju, l.nama AS lahan,
                (SELECT COALESCE(SUM(a.jumlah), 0) FROM angsuran a WHERE a.pemodalan_id = pemodalan.id) AS terbayar')
            ->select("COALESCE(s.nama, 'Kas modal') AS sumber", false)
            ->join('petani p', 'p.id = pemodalan.petani_id')
            ->join('sumber_modal s', 's.id = pemodalan.sumber_id', 'left')
            ->join('pengguna u', 'u.id = pemodalan.pengaju_id', 'left')
            ->join('lahan l', 'l.id = pemodalan.lahan_id', 'left')
            ->orderBy('pemodalan.tanggal_pengajuan', 'DESC')->orderBy('pemodalan.id', 'DESC');
        if ($s['q'] ?? '') {
            $this->groupStart()->like('p.nama', $s['q'])->orLike('pemodalan.tujuan', $s['q']);
            if (preg_match('/^MDL-0*(\d+)$/i', $s['q'], $c)) {
                $this->orWhere('pemodalan.id', $c[1]);
            }
            $this->groupEnd();
        }
        if (($s['status'] ?? '') === 'Lewat jatuh tempo') {
            $this->where('pemodalan.status', 'Dicairkan')->where('pemodalan.skema !=', 'Hibah')->where('pemodalan.jatuh_tempo <', date('Y-m-d'));
        } elseif ($s['status'] ?? '') {
            $this->where('pemodalan.status', $s['status']);
        }
        foreach (['petani_id', 'musim_id'] as $k) {
            if ($s[$k] ?? '') {
                $this->where('pemodalan.' . $k, $s[$k]);
            }
        }

        return $this;
    }

    /** @return array<int, array{jumlah: string, disetujui: ?string, tanggal_cair: ?string}> modal di setiap tahap musim */
    public function tahap(int $id): array
    {
        return array_column($this->db->table('pemodalan_tahap')->where('pemodalan_id', $id)->orderBy('tahap')->get()->getResultArray(), null, 'tahap');
    }

    /** Tahap yang disetujui tetapi belum cair, sesuai urutan pelaksanaan. */
    public static function belumCair(array $tahap): array
    {
        return array_filter($tahap, static fn ($t) => $t['disetujui'] > 0 && ! $t['tanggal_cair']);
    }

    /** Modal sebuah tahap boleh cair begitu musimnya sampai di tahap sebelumnya, supaya uangnya siap saat dibutuhkan. */
    public static function sudahWaktunya(int $tahap, array $musim): bool
    {
        return (int) $musim['tahap'] >= $tahap - 1;
    }

    public static function lewat(array $m): bool
    {
        return $m['status'] === 'Dicairkan' && $m['skema'] !== 'Hibah' && $m['jatuh_tempo'] < date('Y-m-d');
    }

    /** Sisa kewajiban. Null berarti jumlahnya tidak tetap (bagi hasil) atau tidak ada (hibah). */
    public static function sisa(array $m): ?int
    {
        return $m['kewajiban'] === null ? null : max(0, (int) $m['kewajiban'] - (int) $m['terbayar']);
    }
}
