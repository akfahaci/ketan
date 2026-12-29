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
            $kelompok[] = $tamb('kelompok_tani', ['nama' => $n . ' (contoh)', 'ketua' => ['Darsono', 'Suryati', 'Wagimin', 'Rohman'][$i], 'desa' => $wilayah[$i][0], 'kecamatan' => $wilayah[$i][1], 'pagu' => 100_000_000]);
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
                $status = ['Dicairkan', 'Dicairkan', 'Dicairkan', 'Diajukan', 'Dicairkan', 'Dicairkan', 'Disetujui', 'Diajukan', 'Dicairkan', 'Ditolak', 'Diajukan', 'Dicairkan'][$n / 2];
                $jumlah = mt_rand(4, 25) * 1_000_000;
                $lama   = $status === 'Dicairkan' ? 60 + $n * 14 : mt_rand(2, 12);
                $tenor  = [6, 12, 10][$n / 2 % 3];
                $m = $tamb('pemodalan', ['petani_id' => $p, 'lahan_id' => $lahanPertama, 'skema' => $skema, 'tujuan' => $tujuan[$n / 2 % 5], 'jumlah_diajukan' => $jumlah, 'persen' => ['Pinjaman' => 6, 'Bagi hasil' => 25, 'Hibah' => 0][$skema], 'tenor_bulan' => $tenor, 'tanggal_pengajuan' => $hari($lama + 10), 'status' => $status]
                    + ($status === 'Diajukan' ? [] : ['tanggal_putusan' => $hari($lama + 5)])
                    + ($status === 'Ditolak' ? ['catatan_putusan' => 'Berkas kelompok belum lengkap.'] : [])
                    + (in_array($status, ['Disetujui', 'Dicairkan'], true) ? ['jumlah_disetujui' => $jumlah] : [])
                    + ($status === 'Dicairkan' ? ['jumlah_cair' => $jumlah, 'tanggal_cair' => $hari($lama), 'jatuh_tempo' => tambahBulan($hari($lama), $tenor)] : []));
                if ($status === 'Dicairkan' && $skema !== 'Hibah') {
                    for ($b = 1; $b <= min(4, intdiv($lama, 30)); $b++) {
                        $tamb('angsuran', ['pemodalan_id' => $m, 'tanggal' => $hari($lama - $b * 30), 'jumlah' => round($jumlah / $tenor, -4), 'cara' => ['Transfer', 'Tunai'][$b % 2]]);
                    }
                }
            }
            $n++;
        }

        // Kegiatan tanpa foto. Fotonya diunggah sendiri.
        $orang = $db->table('petani')->orderBy('id')->limit(4)->get()->getResultArray();
        foreach ([['Pertemuan', 'Musyawarah jadwal tanam', 'Menyepakati tanam serempak dan giliran air.'], ['Penyuluhan', 'Penyuluhan pemupukan berimbang', 'Bersama penyuluh lapangan.'], ['Pengairan', 'Kerja bakti saluran irigasi', null], ['Pertemuan', 'Rapat anggota', null]] as $i => [$jenis, $judul, $uraian]) {
            $tamb('kegiatan', ['kelompok_id' => $kelompok[$i], 'tanggal' => $hari(12 + $i * 9), 'jenis' => $jenis, 'judul' => $judul, 'uraian' => $uraian]);
            $tamb('kegiatan', ['petani_id' => $orang[$i]['id'], 'tanggal' => $hari(5 + $i * 11), 'jenis' => ['Tanam', 'Pemupukan', 'Olah tanah', 'Pengendalian hama'][$i], 'judul' => ['Tanam padi', 'Pemupukan pertama', 'Bajak sawah', 'Semprot wereng'][$i]]);
        }

        // Biaya setiap musim tanam: [jenis, bagian dari nilai panen dalam persen, hari sebelum panen, catatan].
        $pos = [['Benih', 6, 108, 'Benih satu musim'], ['Pupuk', 14, 85, 'Urea dan NPK'], ['Pestisida', 5, 60, null], ['Tenaga kerja', 24, 100, 'Upah olah tanah dan tanam'], ['Alat dan mesin', 7, 109, 'Sewa traktor'], ['Angkutan', 3, 0, null]];
        foreach ($db->table('panen')->get()->getResultArray() as $h) {
            foreach ($pos as [$jenis, $persen, $mundur, $ket]) {
                $tamb('biaya', ['lahan_id' => $h['lahan_id'], 'petani_id' => $h['petani_id'], 'komoditas_id' => $h['komoditas_id'], 'tanggal' => date('Y-m-d', strtotime("{$h['tanggal_panen']} -{$mundur} days")), 'jenis' => $jenis, 'jumlah' => round($h['nilai'] * $persen * mt_rand(60, 210) / 10000, -4), 'catatan' => $ket]);
            }
        }

        // Musim tanam: yang terakhir panen sudah selesai, dan separuh lahan sudah memulai musim berikutnya.
        $geser = static fn (string $t, int $n) => date('Y-m-d', strtotime("{$t} {$n} days"));
        foreach ($db->query('SELECT lahan_id, petani_id, komoditas_id, MAX(tanggal_panen) AS t, MAX(jumlah_kg) AS kg FROM panen GROUP BY lahan_id, petani_id, komoditas_id ORDER BY lahan_id')->getResultArray() as $i => $h) {
            $milik = ['lahan_id' => $h['lahan_id'], 'petani_id' => $h['petani_id']];
            $tamb('musim', $milik + ['komoditas_id' => $h['komoditas_id'], 'tanggal_mulai' => $geser($h['t'], -116), 'rencana_tanam' => $geser($h['t'], -108), 'rencana_panen' => $geser($h['t'], -2), 'target_kg' => round($h['kg'], -2), 'tanggal_selesai' => $geser($h['t'], 1)]);
            foreach ([['Olah tanah', -109], ['Tanam', -108], ['Pemupukan', -85]] as [$jenis, $n]) {
                $tamb('kegiatan', $milik + ['tanggal' => $geser($h['t'], $n), 'jenis' => $jenis, 'judul' => $jenis]);
            }
            $mulai = $geser($h['t'], 4);
            if ($i % 2 || $mulai > date('Y-m-d')) {
                continue;
            }
            $mt = $tamb('musim', $milik + ['komoditas_id' => $h['komoditas_id'], 'tanggal_mulai' => $mulai, 'rencana_tanam' => $geser($mulai, 16), 'rencana_panen' => $geser($mulai, 124), 'target_kg' => round($h['kg'] * 1.05, -2), 'rencana_biaya' => 9_000_000]);
            foreach ([['Olah tanah', 9], ['Tanam', 16], ['Pemupukan', 32], ['Penyiangan', 45]] as [$jenis, $n]) {
                if ($geser($mulai, $n) <= date('Y-m-d')) {
                    $tamb('kegiatan', $milik + ['tanggal' => $geser($mulai, $n), 'jenis' => $jenis, 'judul' => $jenis]);
                }
            }
            // Rencana dan kenyataan biaya per tahap, lalu modal untuk olah tanah sampai perawatan.
            $rencana = [1 => 1_000_000, 1_800_000, 1_500_000, 2_700_000, 1_400_000, 600_000];
            foreach ($rencana as $t => $jumlah) {
                $db->table('musim_rencana')->insert(['musim_id' => $mt, 'tahap' => $t, 'jumlah' => $jumlah]);
            }
            foreach ([['Alat dan mesin', 2, 9, 1_750_000], ['Benih', 3, 15, 620_000], ['Tenaga kerja', 3, 16, 950_000], ['Pupuk', 4, 32, 1_100_000]] as [$jenis, $t, $n, $jumlah]) {
                if ($geser($mulai, $n) <= date('Y-m-d')) {
                    $tamb('biaya', $milik + ['komoditas_id' => $h['komoditas_id'], 'tanggal' => $geser($mulai, $n), 'jenis' => $jenis, 'tahap' => $t, 'jumlah' => $jumlah]);
                }
            }
            if ($i % 4 === 0) {
                $m = $tamb('pemodalan', $milik + ['musim_id' => $mt, 'skema' => 'Pinjaman', 'tujuan' => 'Olah tanah, Tanam, Perawatan', 'jumlah_diajukan' => 6_000_000, 'persen' => 6, 'tenor_bulan' => 6, 'tanggal_pengajuan' => $mulai]
                    + ($i % 8 ? ['status' => 'Diajukan'] : ['status' => 'Dicairkan', 'tanggal_putusan' => $mulai, 'jumlah_disetujui' => 6_000_000, 'jumlah_cair' => 1_800_000, 'tanggal_cair' => $mulai, 'jatuh_tempo' => tambahBulan($mulai, 6)]));
                foreach ([2, 3, 4] as $t) {
                    $db->table('pemodalan_tahap')->insert(['pemodalan_id' => $m, 'tahap' => $t, 'jumlah' => $rencana[$t]] + ($i % 8 ? [] : ['disetujui' => $rencana[$t], 'tanggal_cair' => $t === 2 ? $mulai : null]));
                }
            }
        }

        // Kas modal: modal awal, lalu semua pencairan dan pembayaran di atas.
        $tamb('kas_modal', ['tanggal' => $hari(500), 'jenis' => 'Modal masuk', 'jumlah' => 250_000_000, 'keterangan' => 'Modal awal']);
        $db->query("INSERT INTO kas_modal (tanggal, jenis, jumlah, keterangan, pemodalan_id, created_at) SELECT tanggal_cair, 'Pencairan', jumlah_cair, IF(musim_id IS NULL, tujuan, 'Olah tanah'), id, created_at FROM pemodalan WHERE jumlah_cair > 0 ORDER BY tanggal_cair");
        $db->query("INSERT INTO kas_modal (tanggal, jenis, jumlah, pemodalan_id, angsuran_id, created_at) SELECT tanggal, 'Pembayaran', jumlah, pemodalan_id, id, created_at FROM angsuran ORDER BY tanggal");
    }
}
