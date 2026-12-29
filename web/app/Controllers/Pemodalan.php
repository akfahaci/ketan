<?php

namespace App\Controllers;

use App\Libraries\Pagu;
use App\Models\AngsuranModel;
use App\Models\KasModel;
use App\Models\LahanModel;
use App\Models\MusimModel;
use App\Models\PemodalanModel;
use App\Models\PetaniModel;
use CodeIgniter\HTTP\RedirectResponse;

/** Alur: Diajukan, lalu Disetujui atau Ditolak oleh admin, lalu Dicairkan, lalu Lunas. */
class Pemodalan extends BaseController
{
    public function index()
    {
        $s     = $this->saring(['q', 'status']);
        $model = model(PemodalanModel::class)->daftar($this->batasi($s));
        if ($this->request->getGet('ekspor')) {
            $this->catat('Mengekspor', 'pemodalan', null);

            return $this->csv('pemodalan', ['Kode', 'Petani', 'Sumber modal', 'Skema', 'Tujuan', 'Tanggal pengajuan', 'Diajukan', 'Disetujui', 'Persen', 'Tenor (bulan)', 'Tanggal cair', 'Jatuh tempo', 'Status', 'Terbayar', 'Sisa'],
                array_map(fn ($m) => [kode('MDL', $m['id']), $m['petani'], $m['sumber'], $m['skema'], $m['tujuan'], $m['tanggal_pengajuan'], $m['jumlah_diajukan'], $m['jumlah_disetujui'], $this->koma($m['persen']), $m['tenor_bulan'], $m['tanggal_cair'], $m['jatuh_tempo'], $m['status'], $m['terbayar'], $m['tanggal_cair'] ? PemodalanModel::sisa($m) : ''], $model->findAll()));
        }

        return view('pemodalan/daftar', ['judul' => 'Pemodalan', 's' => $s, 'data' => $model->paginate(20), 'pager' => $model->pager]);
    }

    public function lihat(int $id)
    {
        $m     = $this->wajibAda(model(PemodalanModel::class)->daftar([])->find($id));
        $musim = $m['musim_id'] ? model(MusimModel::class)->daftar([])->find($m['musim_id']) : null;

        return view('pemodalan/lihat', [
            'musim' => $musim, 'tahap' => model(PemodalanModel::class)->tahap($id),
            'rencana' => $musim ? model(MusimModel::class)->rencana((int) $musim['id']) : [], 'terpakai' => $musim ? model(MusimModel::class)->isi($musim)['biayaTahap'] : [],
            'judul'    => 'Pemodalan ' . kode('MDL', $id), 'm' => $m, 'sisa' => PemodalanModel::sisa($m),
            'angsuran' => model(AngsuranModel::class)->select('angsuran.*, u.nama AS petugas')->join('pengguna u', 'u.id = angsuran.pengguna_id', 'left')->where('pemodalan_id', $id)->orderBy('tanggal', 'DESC')->orderBy('angsuran.id', 'DESC')->findAll(),
        ]);
    }

    public function formulir(int $id = 0)
    {
        if (! $id && ! $this->saring(['musim_id'])['musim_id']) {
            return $this->pilihMusim();
        }
        $m = $id ? $this->wajibAda(model(PemodalanModel::class)->find($id)) : ['id' => 0, 'musim_id' => (int) $this->saring(['musim_id'])['musim_id'], 'tanggal_pengajuan' => date('Y-m-d'), 'persen' => 0];
        if ($id && $m['status'] !== 'Diajukan') {
            return redirect()->to("pemodalan/{$id}")->with('gagal', 'Pengajuan yang sudah diputuskan tidak bisa diubah.');
        }
        if ($m['musim_id']) {
            return $this->formulirMusim($m);
        }

        // Pengajuan lama yang tidak terkait musim tanam.
        $p = model(PetaniModel::class)->find((int) old('petani_id', $m['petani_id']));
        $l = model(LahanModel::class)->daftar($this->batasi([]))->find((int) old('lahan_id', $m['lahan_id']));

        return view('pemodalan/formulir', [
            'judul'  => 'Ubah pengajuan modal', 'm' => $m,
            'petani' => $p ? [$p['id'] => $p['nama'] . ' (' . $p['desa'] . ')'] : [],
            'lahan'  => $l ? [$l['id'] => $l['nama'] . ' - ' . $l['petani']] : [],
        ]);
    }

    private function pilihMusim()
    {
        $s     = $this->batasi($this->saring(['q', 'petani_id']));
        $model = model(MusimModel::class)->daftar($s + ['berjalan' => 1, 'tanpa_akun' => $this->petani() ? '' : 1]);

        return view('pemodalan/pilih', ['judul' => 'Ajukan modal', 's' => ['q' => $s['q']], 'data' => $model->paginate(12), 'pager' => $model->pager]);
    }

    /** Petugas hanya mengajukan atas nama petani yang belum punya akun. */
    private function harusPetani(int $petaniId): bool
    {
        return ! $this->petani() && PetaniModel::punyaAkun($petaniId);
    }

    private function formulirMusim(array $m)
    {
        $model = model(MusimModel::class);
        $musim = $this->wajibAda($model->daftar([])->find($m['musim_id']));
        if (! $m['id'] && $musim['tanggal_selesai']) {
            return redirect()->to('musim/' . $musim['id'])->with('gagal', 'Musim ini sudah selesai, jadi modal tidak bisa diajukan lagi.');
        }
        if (! $m['id'] && $this->harusPetani((int) $musim['petani_id'])) {
            return redirect()->to('musim/' . $musim['id'])->with('gagal', $musim['petani'] . ' punya akun KETAN, jadi pengajuan modalnya dikirim dari akun itu.');
        }
        $rencana = $model->rencana((int) $musim['id']);
        if (! array_sum($rencana)) {
            return redirect()->to("musim/{$musim['id']}/rencana")->with('gagal', 'Isi dulu rencana biaya setiap tahap, lalu ajukan modalnya.');
        }
        $diajukan = $model->diajukan((int) $musim['id'], (int) $m['id']);
        $sisa     = array_map(static fn ($r, $d) => max(0, $r - $d), $rencana, $diajukan);
        $sisa     = array_combine(array_keys($rencana), $sisa);
        if (! array_sum($sisa)) {
            return redirect()->to('musim/' . $musim['id'])->with('gagal', 'Seluruh rencana biaya musim ini sudah diajukan modalnya.');
        }
        if (! $m['id'] && $musim['rencana_panen'] > date('Y-m-d')) {
            // Jangka waktu usulan sampai sebulan sesudah rencana panen.
            $jarak            = date_create()->diff(date_create($musim['rencana_panen']));
            $m['tenor_bulan'] = $jarak->y * 12 + $jarak->m + 1 + ($jarak->d ? 1 : 0);
        }

        return view('pemodalan/musim', [
            'judul' => $m['id'] ? 'Ubah pengajuan modal' : 'Ajukan modal', 'm' => $m, 'musim' => $musim, 'rencana' => $rencana, 'diajukan' => $diajukan, 'sisa' => $sisa,
            'isi'   => $m['id'] ? array_column(model(PemodalanModel::class)->tahap((int) $m['id']), 'jumlah', 'tahap') : $sisa,
        ]);
    }

    /** Jumlah setiap tahap yang diajukan, dibatasi sisa rencana biayanya. */
    private function tahapKiriman(int $musimId, int $id): array
    {
        $model    = model(MusimModel::class);
        $rencana  = $model->rencana($musimId);
        $diajukan = $model->diajukan($musimId, $id);
        $kiriman  = $this->ambil([], array_map(static fn ($i) => "modal_{$i}", array_keys(MusimModel::TAHAP)));
        $tahap    = $salah = [];
        foreach (MusimModel::TAHAP as $i => $nama) {
            $v    = $kiriman["modal_{$i}"] ?? '0';
            $sisa = max(0, $rencana[$i] - $diajukan[$i]);
            if (! ctype_digit($v)) {
                $salah["modal_{$i}"] = 'Isi dengan angka rupiah tanpa koma.';
            } elseif ((float) $v > $sisa) {
                $salah["modal_{$i}"] = 'Paling banyak ' . rupiah($sisa) . ' menurut rencana biaya.';
            } elseif ((int) $v) {
                $tahap[$i] = (int) $v;
            }
        }
        if (! $tahap && ! $salah) {
            $salah['modal_1'] = 'Isi jumlah modal di salah satu tahap.';
        }

        return [$tahap, $salah];
    }

    public function simpan()
    {
        $model = model(PemodalanModel::class);
        $id    = $this->idPost();
        $lama  = $id ? $this->wajibAda($model->find($id)) : null;
        $musim = (int) ($lama ? $lama['musim_id'] : $this->request->getPost('musim_id'));
        if (! $id && ! $musim) {
            return redirect()->to('pemodalan/tambah')->with('gagal', 'Pilih musim tanam yang akan dimodali.');
        }
        if ($id) {
            if ($this->petani()) {
                return redirect()->to("pemodalan/{$id}")->with('gagal', 'Pengajuan yang sudah terkirim hanya bisa diubah petugas.');
            }
            if ($lama['status'] !== 'Diajukan') {
                return $this->basi($id);
            }
        }
        $data = $this->ambil(['petani_id', 'lahan_id', 'skema', 'tujuan', 'tanggal_pengajuan'], ['jumlah_diajukan', 'persen', 'tenor_bulan']);
        if ($this->petani()) {
            // Syarat bunga atau bagi hasil diisi petugas saat memeriksa pengajuan.
            $data = ['petani_id' => saya('petani_id') ?: null, 'persen' => 0, 'tanggal_pengajuan' => date('Y-m-d')] + $data;
        }
        $data['persen'] = $data['skema'] === 'Hibah' ? 0 : ($data['persen'] ?? 0);
        if ($musim) {
            return $this->simpanMusim($model, $data, $id, $musim);
        }
        if ($data['lahan_id']) {
            $l = model(LahanModel::class)->find((int) $data['lahan_id']);
            if (! $l || (int) $l['petani_id'] !== (int) $data['petani_id']) {
                return $this->salah(['lahan_id' => 'Lahan ini bukan milik petani yang dipilih.']);
            }
        }
        $id = $this->rekam($model, $data, $id, 'pemodalan', (string) $data['tujuan']);

        return $id ? redirect()->to("pemodalan/{$id}")->with('sukses', 'Pengajuan modal tersimpan.') : $this->salah($model->errors());
    }

    private function simpanMusim(PemodalanModel $model, array $data, int $id, int $musimId): RedirectResponse
    {
        $db = db_connect();
        $db->transBegin();
        // Dikunci supaya dua pengajuan bersamaan tidak melampaui rencana biaya.
        $db->query('SELECT id FROM musim WHERE id = ? FOR UPDATE', [$musimId]);
        $m = model(MusimModel::class)->daftar([])->find($musimId);
        if (! $m || ! $this->milikSaya((int) $m['petani_id']) || (! $id && ($m['tanggal_selesai'] || $this->harusPetani((int) $m['petani_id'])))) {
            $db->transRollback();

            return redirect()->to('pemodalan/tambah')->with('gagal', 'Pilih musim tanam yang sedang berjalan. Petani yang punya akun mengajukan dari akunnya sendiri.');
        }
        [$tahap, $salah] = $this->tahapKiriman($musimId, $id);
        $nama            = array_intersect_key(MusimModel::TAHAP, $tahap);
        $data            = [
            'musim_id' => $musimId, 'petani_id' => $m['petani_id'], 'lahan_id' => $m['lahan_id'], 'jumlah_diajukan' => array_sum($tahap) ?: 1,
            'tujuan'   => mb_substr((count($nama) === count(MusimModel::TAHAP) ? 'Semua tahap' : implode(', ', $nama)) . ' untuk ' . mb_strtolower($m['komoditas']) . ' di ' . $m['lahan'], 0, 200),
        ] + ($id ? [] : ['pengaju_id' => saya('id')]) + $data;
        $baru = $salah ? null : $this->rekam($model, $data, $id, 'pemodalan', $data['tujuan']);
        if (! $baru) {
            $db->transRollback();
            $model->validate($data);

            return $this->salah($salah + $model->errors());
        }
        $db->table('pemodalan_tahap')->where('pemodalan_id', $baru)->delete();
        foreach ($tahap as $t => $jumlah) {
            $db->table('pemodalan_tahap')->insert(['pemodalan_id' => $baru, 'tahap' => $t, 'jumlah' => $jumlah]);
        }
        $db->transCommit();

        return redirect()->to("pemodalan/{$baru}")->with('sukses', 'Pengajuan modal tersimpan.');
    }

    public function putusan(int $id)
    {
        $setuju = $this->request->getPost('putusan') === 'setuju';
        $data   = $this->ambil(['catatan_putusan']) + ['tanggal_putusan' => date('Y-m-d'), 'status' => $setuju ? 'Disetujui' : 'Ditolak'];
        if (! $setuju && ! $data['catatan_putusan']) {
            return $this->salah(['catatan_putusan' => 'Tulis alasan penolakan.']);
        }
        $tahap = model(PemodalanModel::class)->tahap($id);
        if ($setuju) {
            $data += $this->ambil([], ['jumlah_disetujui', 'persen', 'tenor_bulan']);
            $data['persen'] ??= 0;
            if ($tahap) {
                $kiriman = $this->ambil([], array_map(static fn ($t) => "setuju_{$t}", array_keys($tahap)));
                $salah   = [];
                foreach ($tahap as $t => $b) {
                    $v = $kiriman["setuju_{$t}"] ?? '0';
                    if (! ctype_digit($v) || (float) $v > (float) $b['jumlah']) {
                        $salah["setuju_{$t}"] = 'Isi dengan angka, paling banyak ' . rupiah($b['jumlah']) . '.';
                    }
                    $tahap[$t]['disetujui'] = (int) $v;
                }
                $data['jumlah_disetujui'] = array_sum(array_column($tahap, 'disetujui'));
                if (! $salah && ! $data['jumlah_disetujui']) {
                    $salah['setuju_' . array_key_first($tahap)] = 'Isi jumlah yang disetujui, atau tekan Tolak.';
                }
                if ($salah) {
                    return $this->salah($salah);
                }
            }
            if (! $data['jumlah_disetujui']) {
                return $this->salah(['jumlah_disetujui' => 'Jumlah disetujui wajib diisi.']);
            }
        }

        return $this->pindah($id, ['Diajukan'], static function (array $m) use ($data, $setuju, $tahap, $id) {
            if ($m['skema'] === 'Hibah' && isset($data['persen'])) {
                $data['persen'] = 0;
            }
            if ($setuju && ($masalah = Pagu::masalah((int) $m['petani_id'], (int) $data['jumlah_disetujui']))) {
                return $masalah;
            }
            foreach ($setuju ? $tahap : [] as $t => $b) {
                db_connect()->table('pemodalan_tahap')->where(['pemodalan_id' => $id, 'tahap' => $t])->update(['disetujui' => $b['disetujui']]);
            }

            return $data;
        }, $setuju ? 'Menyetujui' : 'Menolak', 'Putusan tersimpan.');
    }

    public function cairkan(int $id)
    {
        $tgl = $this->ambil(['tanggal_cair'])['tanggal_cair'];
        if (! $tgl) {
            return $this->salah(['tanggal_cair' => 'Tanggal cair wajib diisi.']);
        }

        if (! service('validation')->check($tgl, 'valid_date[Y-m-d]|tidakMasaDepan')) {
            return $this->salah(['tanggal_cair' => 'Isi tanggal yang benar, paling lambat hari ini.']);
        }
        if (model(PemodalanModel::class)->tahap($id)) {
            return $this->cairkanTahap($id, $tgl);
        }

        return $this->pindah($id, ['Disetujui'], static fn (array $m) => KasModel::cairkan($id, (int) $m['jumlah_disetujui'], $tgl, $m['tujuan']) ?? [
            'status' => 'Dicairkan', 'jumlah_cair' => $m['jumlah_disetujui'], 'tanggal_cair' => $tgl,
            'jatuh_tempo' => tambahBulan($tgl, (int) $m['tenor_bulan']),
        ], 'Mencairkan', 'Pencairan tercatat.');
    }

    /** Pencairan mengikuti tahap musim satu per satu. Mencairkan semua sisanya sekaligus adalah kebijakan khusus dan wajib beralasan. */
    private function cairkanTahap(int $id, string $tgl): RedirectResponse
    {
        $sekaligus = $this->request->getPost('cara_cair') === 'sekaligus';
        $alasan    = $this->ambil(['alasan_sekaligus'])['alasan_sekaligus'];
        if ($sekaligus && ! $alasan) {
            return $this->salah(['alasan_sekaligus' => 'Tulis alasan kebijakan khusus ini.']);
        }
        $awal = $this->wajibAda(model(PemodalanModel::class)->find($id))['tanggal_cair'];
        if ($awal && $tgl < $awal) {
            return $this->salah(['tanggal_cair' => 'Tidak boleh sebelum pencairan pertama, ' . tanggal($awal) . '.']);
        }

        return $this->pindah($id, ['Disetujui', 'Dicairkan'], function (array $m) use ($id, $tgl, $sekaligus, $alasan) {
            $belum = PemodalanModel::belumCair(model(PemodalanModel::class)->tahap($id));
            $t     = array_key_first($belum);
            // Tahap yang dikirim dicocokkan supaya tekan dua kali tidak mencairkan tahap berikutnya.
            if (! $belum || (! $sekaligus && ((string) $t !== $this->request->getPost('cara_cair') || ! PemodalanModel::sudahWaktunya($t, model(MusimModel::class)->daftar([])->find($m['musim_id']))))) {
                return null;
            }
            $cair   = $sekaligus ? $belum : [$t => $belum[$t]];
            $jumlah = array_sum(array_column($cair, 'disetujui'));
            if ($masalah = KasModel::cairkan($id, $jumlah, $tgl, implode(', ', array_intersect_key(MusimModel::TAHAP, $cair)))) {
                return $masalah;
            }
            db_connect()->table('pemodalan_tahap')->where('pemodalan_id', $id)->whereIn('tahap', array_keys($cair))->update(['tanggal_cair' => $tgl]);

            return ['status' => 'Dicairkan', 'jumlah_cair' => (int) $m['jumlah_cair'] + $jumlah]
                + ($m['tanggal_cair'] ? [] : ['tanggal_cair' => $tgl, 'jatuh_tempo' => tambahBulan($tgl, (int) $m['tenor_bulan'])])
                + ($sekaligus ? ['alasan_sekaligus' => $alasan] : []);
        }, $sekaligus ? 'Mencairkan sekaligus' : 'Mencairkan', 'Pencairan tercatat.');
    }

    /** Menutup tahap yang tidak jadi dicairkan, supaya rencananya bisa diajukan lagi dan pinjamannya bisa lunas. */
    public function batalSisa(int $id)
    {
        return $this->pindah($id, ['Dicairkan'], static function (array $m) use ($id) {
            $belum = PemodalanModel::belumCair(model(PemodalanModel::class)->tahap($id));
            if (! $belum) {
                return null;
            }
            db_connect()->table('pemodalan_tahap')->where('pemodalan_id', $id)->whereIn('tahap', array_keys($belum))->update(['disetujui' => 0]);

            return ['jumlah_disetujui' => $m['jumlah_cair']] + (PemodalanModel::sisa($m) === 0 ? ['status' => 'Lunas'] : []);
        }, 'Membatalkan sisa pencairan', 'Sisa pencairan dibatalkan.');
    }

    /** Bagi hasil dan hibah ditutup manual. Pinjaman lunas sendiri saat kewajibannya terbayar. */
    public function selesai(int $id)
    {
        return $this->pindah($id, ['Dicairkan'], static fn (array $m) => $m['skema'] === 'Pinjaman' || PemodalanModel::belumCair(model(PemodalanModel::class)->tahap($id)) ? null : ['status' => 'Lunas'], 'Menyelesaikan', 'Pemodalan ditandai selesai.');
    }

    public function angsuran(int $id)
    {
        $data  = $this->ambil(['tanggal', 'cara', 'catatan'], ['jumlah']) + ['pemodalan_id' => $id, 'pengguna_id' => saya('id')];
        $bayar = model(AngsuranModel::class);
        $db    = db_connect();
        $db->transBegin();
        $m = $this->kunci($id);
        if ($m['status'] !== 'Dicairkan' || $m['skema'] === 'Hibah') {
            $db->transRollback();

            return $this->basi($id);
        }
        $sisa = PemodalanModel::sisa($m);
        if ($sisa !== null && ctype_digit((string) $data['jumlah']) && (int) $data['jumlah'] > $sisa) {
            $db->transRollback();

            return $this->salah(['jumlah' => 'Melebihi sisa kewajiban ' . rupiah($sisa) . '.']);
        }
        if ($data['tanggal'] && $data['tanggal'] < $m['tanggal_cair']) {
            $db->transRollback();

            return $this->salah(['tanggal' => 'Tanggal bayar tidak boleh sebelum tanggal cair.']);
        }
        $bayarId = $this->rekam($bayar, $data, 0, 'angsuran', kode('MDL', $id) . ', ' . rupiah($data['jumlah']));
        if (! $bayarId) {
            $db->transRollback();

            return $this->salah($bayar->errors());
        }
        KasModel::bukukan('Pembayaran', (int) $data['jumlah'], $data['tanggal'], ['pemodalan_id' => $id, 'angsuran_id' => $bayarId, 'keterangan' => $data['catatan']]);
        $lunas = $sisa !== null && (int) $data['jumlah'] === $sisa && ! PemodalanModel::belumCair(model(PemodalanModel::class)->tahap($id));
        if ($lunas) {
            model(PemodalanModel::class)->update($id, ['status' => 'Lunas']);
        }
        $db->transCommit();

        return redirect()->to("pemodalan/{$id}")->with('sukses', $lunas ? 'Pembayaran tercatat dan pinjaman sudah lunas.' : 'Pembayaran tercatat.');
    }

    public function hapusAngsuran(int $id)
    {
        $model = model(AngsuranModel::class);
        $a     = $this->wajibAda($model->find($id));
        $db    = db_connect();
        $db->transBegin();
        $m = $this->kunci((int) $a['pemodalan_id']);
        $model->delete($id);
        if ($m['status'] === 'Lunas') {
            model(PemodalanModel::class)->update($m['id'], ['status' => 'Dicairkan']);
        }
        $this->catat('Menghapus', 'angsuran', $id, kode('MDL', $m['id']) . ', ' . rupiah($a['jumlah']));
        $db->transCommit();

        return redirect()->to('pemodalan/' . $m['id'])->with('sukses', 'Pembayaran dihapus.');
    }

    public function hapus(int $id)
    {
        $model = model(PemodalanModel::class);
        $m     = $this->wajibAda($model->find($id));
        if (! in_array($m['status'], ['Diajukan', 'Ditolak'], true)) {
            return redirect()->back()->with('gagal', 'Pemodalan yang sudah disetujui atau dicairkan tidak bisa dihapus.');
        }

        return $this->buang($model, $id, 'pemodalan', $m['tujuan'], '', 'pemodalan');
    }

    /** Mengunci baris sampai transaksi selesai, supaya dua petugas tidak mencatat bersamaan. */
    private function kunci(int $id): array
    {
        db_connect()->query('SELECT id FROM ' . db_connect()->prefixTable('pemodalan') . ' WHERE id = ? FOR UPDATE', [$id]);

        return $this->wajibAda(model(PemodalanModel::class)->daftar([])->find($id));
    }

    /** Memindahkan status bila status sekarang masih sesuai. $data mengembalikan isian baru, atau alasan penolakan sebagai teks. */
    private function pindah(int $id, array $dari, callable $data, string $aksi, string $pesan): RedirectResponse
    {
        $db = db_connect();
        $db->transBegin();
        $m    = $this->kunci($id);
        $baru = in_array($m['status'], $dari, true) ? $data($m) : null;
        if (! $baru) {
            $db->transRollback();

            return $this->basi($id);
        }
        if (is_string($baru)) {
            $db->transRollback();

            return redirect()->back()->withInput()->with('gagal', $baru);
        }
        $model = model(PemodalanModel::class);
        if (! $model->update($id, $baru)) {
            $db->transRollback();

            return $this->salah($model->errors());
        }
        $this->catat($aksi, 'pemodalan', $id, $m['petani']);
        $db->transCommit();

        return redirect()->to("pemodalan/{$id}")->with('sukses', $pesan);
    }

    private function basi(int $id): RedirectResponse
    {
        return redirect()->to("pemodalan/{$id}")->with('gagal', 'Langkah itu tidak berlaku untuk status pemodalan sekarang.');
    }
}
