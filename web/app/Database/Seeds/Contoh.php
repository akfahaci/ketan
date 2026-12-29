<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/** Data contoh rekaan untuk mencoba aplikasi. Jangan dipakai di basis data sungguhan. */
class Contoh extends Seeder
{
    public function run(): void
    {
        mt_srand(7);
        $kini  = date('Y-m-d H:i:s');
        $cap   = ['created_at' => $kini, 'updated_at' => $kini];
        $db    = $this->db;
        $tamb  = static function (string $tabel, array $d) use ($db, $cap): int {
            $db->table($tabel)->insert($d + $cap);

            return (int) $db->insertID();
        };
        $id    = static fn (string $tabel, string $nama) => (int) $db->table($tabel)->where('nama', $nama)->get()->getRow('id');
        $hari  = static fn (int $n) => date('Y-m-d', strtotime("-{$n} days"));

        $wilayah = [['Sukamaju', 'Cempaka'], ['Karangsari', 'Cempaka'], ['Mekarjaya', 'Melati'], ['Sidorejo', 'Melati']];
        $kelompok = [];
        foreach (['Tani Makmur', 'Sri Rejeki', 'Karya Tani', 'Subur Jaya'] as $i => $n) {
            $kelompok[] = $tamb('kelompok_tani', ['nama' => $n . ' (contoh)', 'ketua' => ['Darsono', 'Suryati', 'Wagimin', 'Rohman'][$i], 'desa' => $wilayah[$i][0], 'kecamatan' => $wilayah[$i][1]]);
        }

        $nama = ['Sari Wulandari' => 'P', 'Darsono' => 'L', 'Suryati' => 'P', 'Wagimin' => 'L', 'Rohman Hadi' => 'L', 'Tuminah' => 'P', 'Bambang Setyo' => 'L', 'Karsih' => 'P', 'Joko Prasetyo' => 'L', 'Endang Lestari' => 'P', 'Slamet Riyadi' => 'L', 'Paijo' => 'L',
            'Siti Aminah' => 'P', 'Ngatiman' => 'L', 'Rukmini' => 'P', 'Agus Salim' => 'L', 'Kusnadi' => 'L', 'Wartini' => 'P', 'Mulyono' => 'L', 'Yayah Rokayah' => 'P', 'Dadang Hidayat' => 'L', 'Partinah' => 'P', 'Sutrisno' => 'L', 'Imas Masitoh' => 'P'];
        // Komoditas: [hasil ton per ha, harga per kg, jenis lahan]
        $kom = ['Padi' => [5.4, 6700, 'Sawah irigasi'], 'Padi ketan' => [4.6, 7800, 'Sawah irigasi'], 'Jagung' => [5.8, 5600, 'Tegalan'], 'Kedelai' => [1.5, 9800, 'Sawah tadah hujan'], 'Cabai' => [7.5, 34000, 'Tegalan'], 'Bawang merah' => [9.2, 26000, 'Tegalan']];
        $urut = ['Padi', 'Padi', 'Padi ketan', 'Jagung', 'Padi', 'Cabai', 'Jagung', 'Kedelai', 'Padi ketan', 'Bawang merah'];
        $tujuan = ['Benih dan pupuk musim tanam', 'Sewa lahan tambahan', 'Pompa air untuk pengairan', 'Upah tanam dan panen', 'Perbaikan saluran irigasi'];
        $n = 0;

        foreach ($nama as $nm => $jk) {
            [$desa, $kec] = $wilayah[$n % 4];
            $p = $tamb('petani', ['nama' => $nm, 'jenis_kelamin' => $jk === 'L' ? 'Laki-laki' : 'Perempuan', 'tanggal_lahir' => mt_rand(1962, 1995) . '-0' . mt_rand(1, 9) . '-1' . mt_rand(0, 9), 'desa' => $desa, 'kecamatan' => $kec, 'kabupaten' => 'Kabupaten Contoh', 'kelompok_id' => $kelompok[$n % 4], 'status' => $n === 15 ? 'Nonaktif' : 'Aktif', 'catatan' => 'Data contoh']);
            $lahanPertama = 0;
            for ($k = 0; $k <= $n % 3 % 2; $k++) {
                $km = $urut[($n + $k * 3) % 10];
                [$hasil, $harga, $jenis] = $kom[$km];
                $luas = mt_rand(20, 140) / 100;
                $l = $tamb('lahan', ['petani_id' => $p, 'nama' => ['Sawah Kulon', 'Tegal Lor', 'Blok Wetan', 'Petak Kidul'][($n + $k) % 4], 'luas_ha' => $luas, 'jenis' => $jenis, 'kepemilikan' => ['Milik sendiri', 'Sewa', 'Milik sendiri', 'Bagi hasil'][$n % 4], 'komoditas_id' => $id('komoditas', $km), 'desa' => $desa, 'kecamatan' => $kec]
                    + ($n % 5 === 4 ? [] : ['latitude' => [-7.62, -7.65, -7.70, -7.67][$n % 4] + mt_rand(-90, 90) / 10000, 'longitude' => [110.60, 110.66, 110.62, 110.70][$n % 4] + mt_rand(-90, 90) / 10000]));
                $lahanPertama = $lahanPertama ?: $l;
                for ($h = mt_rand(5, 90); $h < 420; $h += mt_rand(118, 150)) {
                    $tamb('panen', ['lahan_id' => $l, 'petani_id' => $p, 'komoditas_id' => $id('komoditas', $km), 'tanggal_tanam' => $hari($h + 108), 'tanggal_panen' => $hari($h), 'luas_panen_ha' => $luas, 'jumlah_kg' => round($luas * $hasil * mt_rand(82, 114) * 10), 'mutu' => ['A', 'B', 'A', 'C'][mt_rand(0, 3)], 'harga_per_kg' => (int) round($harga * mt_rand(93, 107) / 100, -2)]);
                }
            }
            if ($n % 2 === 0) {
                $skema  = ['Pinjaman', 'Pinjaman', 'Bagi hasil', 'Pinjaman', 'Hibah', 'Pinjaman'][$n / 2 % 6];
                $sumber = ['Pinjaman' => ['KUR (bank penyalur)', 'Koperasi tani'][$n % 4 / 2], 'Bagi hasil' => 'Investor mitra', 'Hibah' => 'Bantuan pemerintah'][$skema];
                $status = ['Dicairkan', 'Dicairkan', 'Dicairkan', 'Diajukan', 'Dicairkan', 'Dicairkan', 'Disetujui', 'Diajukan', 'Dicairkan', 'Ditolak', 'Diajukan', 'Dicairkan'][$n / 2];
                $jumlah = mt_rand(4, 25) * 1_000_000;
                $lama   = $status === 'Dicairkan' ? 60 + $n * 14 : mt_rand(2, 12);
                $tenor  = [6, 12, 10][$n / 2 % 3];
                $m = $tamb('pemodalan', ['petani_id' => $p, 'lahan_id' => $lahanPertama, 'sumber_id' => $id('sumber_modal', $sumber), 'skema' => $skema, 'tujuan' => $tujuan[$n / 2 % 5], 'jumlah_diajukan' => $jumlah, 'persen' => ['Pinjaman' => 6, 'Bagi hasil' => 25, 'Hibah' => 0][$skema], 'tenor_bulan' => $tenor, 'tanggal_pengajuan' => $hari($lama + 10), 'status' => $status]
                    + ($status === 'Diajukan' ? [] : ['tanggal_putusan' => $hari($lama + 5)])
                    + ($status === 'Ditolak' ? ['catatan_putusan' => 'Berkas kelompok belum lengkap.'] : [])
                    + (in_array($status, ['Disetujui', 'Dicairkan'], true) ? ['jumlah_disetujui' => $jumlah] : [])
                    + ($status === 'Dicairkan' ? ['tanggal_cair' => $hari($lama), 'jatuh_tempo' => tambahBulan($hari($lama), $tenor)] : []));
                if ($status === 'Dicairkan' && $skema !== 'Hibah') {
                    for ($b = 1; $b <= min(4, intdiv($lama, 30)); $b++) {
                        $tamb('angsuran', ['pemodalan_id' => $m, 'tanggal' => $hari($lama - $b * 30), 'jumlah' => round($jumlah / $tenor, -4), 'cara' => ['Transfer', 'Tunai'][$b % 2]]);
                    }
                }
            }
            $n++;
        }
    }
}
