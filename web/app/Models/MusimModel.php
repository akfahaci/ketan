<?php

namespace App\Models;

/**
 * Musim tanam satu lahan. Kegiatan, panen, dan biaya di lahan itu dalam rentang tanggalnya otomatis menjadi isinya,
 * dan tahapnya mengikuti kegiatan atau panen terjauh yang sudah dicatat.
 */
class MusimModel extends ModelDasar
{
    public const TAHAP   = [1 => 'Perencanaan', 2 => 'Olah tanah', 3 => 'Tanam', 4 => 'Perawatan', 5 => 'Panen', 6 => 'Pascapanen'];
    public const SELESAI = 7;

    /** Jenis kegiatan yang menentukan tahap. Jenis lain mengikuti tahap pada tanggalnya. */
    private const KEGIATAN = [
        'Perencanaan' => 1, 'Olah tanah' => 2, 'Penyemaian' => 2, 'Tanam' => 3, 'Pemupukan' => 4, 'Penyiangan' => 4, 'Pengendalian hama' => 4, 'Pengairan' => 4, 'Panen' => 5, 'Pascapanen' => 6,
    ];

    protected $table         = 'musim';
    protected $allowedFields = ['lahan_id', 'petani_id', 'komoditas_id', 'tanggal_mulai', 'rencana_tanam', 'rencana_panen', 'target_kg', 'rencana_biaya', 'tanggal_selesai', 'catatan'];

    protected function initialize(): void
    {
        $this->aturan([
            'lahan_id'        => ['Lahan', 'required|is_not_unique[lahan.id]'],
            'petani_id'       => ['Petani', 'required|is_not_unique[petani.id]'],
            'komoditas_id'    => ['Komoditas', 'required|is_not_unique[komoditas.id]'],
            'tanggal_mulai'   => ['Mulai perencanaan', 'required|valid_date[Y-m-d]|tidakMasaDepan'],
            'rencana_tanam'   => ['Rencana tanam', 'permit_empty|valid_date[Y-m-d]'],
            'rencana_panen'   => ['Rencana panen', 'permit_empty|valid_date[Y-m-d]'],
            'target_kg'       => ['Target hasil', 'permit_empty|decimal|greater_than[0]|less_than_equal_to[100000000]'],
            'rencana_biaya'   => ['Rencana biaya', 'permit_empty|is_natural_no_zero|less_than_equal_to[100000000000]'],
            'tanggal_selesai' => ['Tanggal selesai', 'permit_empty|valid_date[Y-m-d]|tidakMasaDepan'],
            'catatan'         => ['Catatan', 'permit_empty|max_length[2000]'],
        ]);
    }

    private static function dalam(string $x, string $tanggal): string
    {
        return "{$x}.lahan_id = musim.lahan_id AND {$x}.petani_id = musim.petani_id AND {$x}.{$tanggal} >= musim.tanggal_mulai AND (musim.tanggal_selesai IS NULL OR {$x}.{$tanggal} <= musim.tanggal_selesai)";
    }

    private static function tahapSql(): string
    {
        $kasus = '';
        foreach ([6, 5, 4, 3, 2] as $t) {
            $jenis  = "'" . implode("','", array_keys(self::KEGIATAN, $t, true)) . "'";
            $kasus .= ' WHEN EXISTS (SELECT 1 FROM kegiatan x WHERE x.jenis IN (' . $jenis . ') AND ' . self::dalam('x', 'tanggal') . ")"
                . ($t === 5 ? ' OR EXISTS (SELECT 1 FROM panen x WHERE ' . self::dalam('x', 'tanggal_panen') . ')' : '') . " THEN {$t}";
        }

        return '(CASE WHEN musim.tanggal_selesai IS NOT NULL THEN ' . self::SELESAI . $kasus . ' ELSE 1 END)';
    }

    public function daftar(array $s): self
    {
        $this->select('musim.*, l.nama AS lahan, l.luas_ha, l.desa, p.nama AS petani, k.nama AS komoditas')
            ->select(self::tahapSql() . ' AS tahap', false)
            ->join('lahan l', 'l.id = musim.lahan_id')
            ->join('petani p', 'p.id = musim.petani_id')
            ->join('komoditas k', 'k.id = musim.komoditas_id');
        if ($s['q'] ?? '') {
            $this->groupStart()->like('l.nama', $s['q'])->orLike('p.nama', $s['q'])->orLike('l.desa', $s['q'])->groupEnd();
        }
        if ($s['tahap'] ?? '') {
            $this->where(self::tahapSql() . ' = ' . (int) $s['tahap'], null, false);
        }
        if ($s['berjalan'] ?? '') {
            $this->where('musim.tanggal_selesai IS NULL', null, false);
        }
        if ($s['tanpa_akun'] ?? '') {
            $this->where('NOT EXISTS (SELECT 1 FROM pengguna u WHERE u.petani_id = musim.petani_id AND u.aktif = 1)', null, false);
        }
        foreach (['komoditas_id', 'petani_id', 'lahan_id'] as $k) {
            if ($s[$k] ?? '') {
                $this->where('musim.' . $k, $s[$k]);
            }
        }

        // Yang berjalan di atas, diurutkan dari rencana panen terdekat.
        return $this->orderBy('musim.tanggal_selesai IS NOT NULL, musim.tanggal_selesai DESC, musim.rencana_panen IS NULL, musim.rencana_panen, musim.tanggal_mulai DESC, musim.id DESC', '', false);
    }

    /** Peringatan bila rencana sudah lewat tetapi belum dikerjakan. */
    public static function terlambat(array $m): ?string
    {
        $kini = date('Y-m-d');
        if ($m['tahap'] < 5 && $m['rencana_panen'] && $m['rencana_panen'] < $kini) {
            return 'Lewat rencana panen';
        }

        return $m['tahap'] < 3 && $m['rencana_tanam'] && $m['rencana_tanam'] < $kini ? 'Lewat rencana tanam' : null;
    }

    /** Musim lain di lahan yang sama yang tanggalnya bertumpuk. */
    public function bertumpuk(int $lahanId, string $mulai, ?string $selesai, int $kecuali): ?array
    {
        $b = $this->db->table('musim')->where('lahan_id', $lahanId)->where('id !=', $kecuali)
            ->groupStart()->where('tanggal_selesai IS NULL', null, false)->orWhere('tanggal_selesai >=', $mulai)->groupEnd();
        if ($selesai) {
            $b->where('tanggal_mulai <=', $selesai);
        }

        return $b->get()->getRowArray();
    }

    /**
     * Semua catatan dalam musim ini, dikelompokkan per tahap.
     *
     * @return array{tahap: array<int, list<array>>, kg: float, nilai: float, biaya: float, biayaTahap: array<int, float>, terakhir: ?string}
     */
    public function isi(array $m): array
    {
        $ambil = function (string $tabel, string $tanggal, string $kolom, string $gabung = '') use ($m): array {
            return $this->db->query("SELECT x.id, x.{$tanggal} AS tanggal, {$kolom}, (SELECT COUNT(*) FROM kegiatan_foto f WHERE f.{$tabel}_id = x.id) AS foto
                FROM {$tabel} x {$gabung} JOIN musim ON musim.id = ? WHERE " . self::dalam('x', $tanggal), [$m['id']])->getResultArray();
        };
        $semua = [];
        $hasil = ['tahap' => array_fill_keys(array_keys(self::TAHAP), []), 'kg' => 0.0, 'nilai' => 0.0, 'biaya' => 0.0, 'biayaTahap' => array_fill_keys(array_keys(self::TAHAP), 0.0), 'terakhir' => null];
        foreach ($ambil('kegiatan', 'tanggal', 'x.judul, x.jenis') as $k) {
            $semua[] = ['sumber' => 'kegiatan', 'ket' => $k['jenis'], 't' => self::KEGIATAN[$k['jenis']] ?? null] + $k;
        }
        foreach ($ambil('panen', 'tanggal_panen', 'x.jumlah_kg, x.nilai, k.nama AS komoditas', 'JOIN komoditas k ON k.id = x.komoditas_id') as $h) {
            $semua[]         = ['sumber' => 'panen', 'judul' => 'Hasil panen ' . mb_strtolower($h['komoditas']), 'ket' => berat($h['jumlah_kg']) . ($h['nilai'] ? ', ' . rupiah($h['nilai']) : ''), 't' => 5] + $h;
            $hasil['kg']    += (float) $h['jumlah_kg'];
            $hasil['nilai'] += (float) $h['nilai'];
        }
        foreach ($ambil('biaya', 'tanggal', 'x.jenis, x.jumlah, x.tahap') as $b) {
            $semua[]         = ['sumber' => 'biaya', 'judul' => 'Biaya ' . mb_strtolower($b['jenis']), 'ket' => rupiah($b['jumlah']), 't' => null] + $b;
            $hasil['biaya'] += (float) $b['jumlah'];
        }

        // Biaya tanpa tahap dan kegiatan umum mengikuti tahap yang sedang berjalan pada tanggalnya.
        usort($semua, static fn ($a, $b) => [$a['tanggal'], $a['t'] === null, $a['id']] <=> [$b['tanggal'], $b['t'] === null, $b['id']]);
        $kini = 1;
        foreach ($semua as $c) {
            $kini                    = max($kini, $c['t'] ?? 1);
            $t                       = $c['t'] ?? (int) ($c['tahap'] ?? 0) ?: $kini;
            $hasil['tahap'][$t][]    = $c;
            $hasil['terakhir']       = $c['tanggal'];
            if ($c['sumber'] === 'biaya') {
                $hasil['biayaTahap'][$t] += (float) $c['jumlah'];
            }
        }

        return $hasil;
    }

    private function perTahap(string $sql, array $ikat): array
    {
        return array_replace(array_fill_keys(array_keys(self::TAHAP), 0), array_map('intval', array_column($this->db->query($sql, $ikat)->getResultArray(), 'jumlah', 'tahap')));
    }

    /** @return array<int, int> rencana biaya setiap tahap */
    public function rencana(int $id): array
    {
        return $this->perTahap('SELECT tahap, jumlah FROM musim_rencana WHERE musim_id = ?', [$id]);
    }

    /**
     * Modal yang sudah diajukan di setiap tahap. Sesudah diputuskan yang dihitung jumlah disetujuinya,
     * dan pengajuan yang ditolak tidak dihitung.
     *
     * @return array<int, int>
     */
    public function diajukan(int $id, int $kecuali = 0): array
    {
        return $this->perTahap("SELECT t.tahap, SUM(COALESCE(t.disetujui, t.jumlah)) AS jumlah
            FROM pemodalan_tahap t JOIN pemodalan m ON m.id = t.pemodalan_id WHERE m.musim_id = ? AND m.id <> ? AND m.status <> 'Ditolak' GROUP BY t.tahap", [$id, $kecuali]);
    }

    public function simpanRencana(int $id, array $rencana): void
    {
        $this->db->table('musim_rencana')->where('musim_id', $id)->delete();
        foreach (array_filter($rencana) as $t => $jumlah) {
            $this->db->table('musim_rencana')->insert(['musim_id' => $id, 'tahap' => $t, 'jumlah' => $jumlah]);
        }
    }

    /**
     * Rentang musim terakhir yang terbaca dari catatan di sebuah lahan, setelah musim yang sudah tersimpan.
     *
     * @return array{mulai: string, selesai: ?string, komoditas_id: ?int}|null
     */
    public function dariCatatan(array $lahan): ?array
    {
        $batas = $this->db->table('musim')->selectMax('tanggal_selesai', 't')->where('lahan_id', $lahan['id'])->get()->getRow('t') ?? '1000-01-01';
        $syarat = static fn (string $kolom) => "lahan_id = {$lahan['id']} AND petani_id = {$lahan['petani_id']} AND {$kolom} > '{$batas}'";
        $panen  = $this->db->query('SELECT tanggal_panen AS t, tanggal_tanam, komoditas_id FROM panen WHERE ' . $syarat('tanggal_panen') . ' ORDER BY tanggal_panen DESC LIMIT 2')->getResultArray();
        $lain   = array_column($this->db->query('SELECT tanggal AS t FROM kegiatan WHERE ' . $syarat('tanggal') . ' UNION SELECT tanggal FROM biaya WHERE ' . $syarat('tanggal') . ' ORDER BY t')->getResultArray(), 't');
        if (! $panen) {
            return $lain ? ['mulai' => $lain[0], 'selesai' => null, 'komoditas_id' => null] : null;
        }
        $jeda = static fn (string $t, int $hari) => date('Y-m-d', strtotime("{$t} {$hari} days"));

        // Catatan lebih dari dua minggu sesudah panen dianggap milik musim baru yang sedang berjalan.
        $akhir = $jeda($panen[0]['t'], 14);
        $baru  = array_values(array_filter($lain, static fn ($t) => $t > $akhir));
        if ($baru) {
            return ['mulai' => $baru[0], 'selesai' => null, 'komoditas_id' => null];
        }
        $awal = max($batas, $jeda($panen[0]['t'], -240), isset($panen[1]) ? $jeda($panen[1]['t'], 0) : '1000-01-01');
        $isi  = array_filter([...$lain, $panen[0]['tanggal_tanam'], $panen[0]['t']], static fn ($t) => $t && $t > $awal);

        return ['mulai' => min($isi), 'selesai' => $akhir < date('Y-m-d') ? max($isi) : null, 'komoditas_id' => (int) $panen[0]['komoditas_id']];
    }
}
