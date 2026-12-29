<?php

namespace App\Controllers;

use App\Models\AcuanModel;
use App\Models\AngsuranModel;
use App\Models\LahanModel;
use App\Models\PemodalanModel;
use App\Models\PetaniModel;
use CodeIgniter\HTTP\RedirectResponse;

/** Alur: Diajukan, lalu Disetujui atau Ditolak oleh admin, lalu Dicairkan, lalu Lunas. */
class Pemodalan extends BaseController
{
    public function index()
    {
        $s     = $this->saring(['q', 'status', 'sumber_id']);
        $model = model(PemodalanModel::class)->daftar($this->batasi($s));
        if ($this->request->getGet('ekspor')) {
            $this->catat('Mengekspor', 'pemodalan', null);

            return $this->csv('pemodalan', ['Kode', 'Petani', 'Sumber modal', 'Skema', 'Tujuan', 'Tanggal pengajuan', 'Diajukan', 'Disetujui', 'Persen', 'Tenor (bulan)', 'Tanggal cair', 'Jatuh tempo', 'Status', 'Terbayar', 'Sisa'],
                array_map(fn ($m) => [kode('MDL', $m['id']), $m['petani'], $m['sumber'], $m['skema'], $m['tujuan'], $m['tanggal_pengajuan'], $m['jumlah_diajukan'], $m['jumlah_disetujui'], $this->koma($m['persen']), $m['tenor_bulan'], $m['tanggal_cair'], $m['jatuh_tempo'], $m['status'], $m['terbayar'], $m['tanggal_cair'] ? PemodalanModel::sisa($m) : ''], $model->findAll()));
        }

        return view('pemodalan/daftar', ['judul' => 'Pemodalan', 's' => $s, 'data' => $model->paginate(20), 'pager' => $model->pager, 'sumber' => AcuanModel::pilihan('sumber-modal')]);
    }

    public function lihat(int $id)
    {
        $m = $this->wajibAda(model(PemodalanModel::class)->daftar([])->find($id));

        return view('pemodalan/lihat', [
            'judul'    => 'Pemodalan ' . kode('MDL', $id), 'm' => $m, 'sisa' => PemodalanModel::sisa($m),
            'angsuran' => model(AngsuranModel::class)->select('angsuran.*, u.nama AS petugas')->join('pengguna u', 'u.id = angsuran.pengguna_id', 'left')->where('pemodalan_id', $id)->orderBy('tanggal', 'DESC')->orderBy('angsuran.id', 'DESC')->findAll(),
        ]);
    }

    public function formulir(int $id = 0)
    {
        $m = $id ? $this->wajibAda(model(PemodalanModel::class)->find($id)) : ['id' => 0, 'petani_id' => $this->batasi($this->saring(['petani_id']))['petani_id'], 'lahan_id' => null, 'tanggal_pengajuan' => date('Y-m-d'), 'persen' => 0];
        if ($id && $m['status'] !== 'Diajukan') {
            return redirect()->to("pemodalan/{$id}")->with('gagal', 'Pengajuan yang sudah diputuskan tidak bisa diubah.');
        }
        $p = model(PetaniModel::class)->find((int) old('petani_id', $m['petani_id']));
        $l = model(LahanModel::class)->daftar($this->batasi([]))->find((int) old('lahan_id', $m['lahan_id']));

        return view('pemodalan/formulir', [
            'judul'  => $id ? 'Ubah pengajuan modal' : 'Ajukan modal', 'm' => $m,
            'petani' => $p ? [$p['id'] => $p['nama'] . ' (' . $p['desa'] . ')'] : [],
            'lahan'  => $l ? [$l['id'] => $l['nama'] . ' - ' . $l['petani']] : [],
            'sumber' => AcuanModel::pilihan('sumber-modal'),
        ]);
    }

    public function simpan()
    {
        $model = model(PemodalanModel::class);
        $id    = $this->idPost();
        if ($id) {
            if ($this->petani()) {
                return redirect()->to("pemodalan/{$id}")->with('gagal', 'Pengajuan yang sudah terkirim hanya bisa diubah petugas.');
            }
            if ($this->wajibAda($model->find($id))['status'] !== 'Diajukan') {
                return $this->basi($id);
            }
        }
        $data = $this->ambil(['petani_id', 'lahan_id', 'sumber_id', 'skema', 'tujuan', 'tanggal_pengajuan'], ['jumlah_diajukan', 'persen', 'tenor_bulan']);
        if ($this->petani()) {
            // Syarat bunga atau bagi hasil diisi petugas saat memeriksa pengajuan.
            $data = ['petani_id' => saya('petani_id') ?: null, 'persen' => 0, 'tanggal_pengajuan' => date('Y-m-d')] + $data;
        }
        $data['persen'] = $data['skema'] === 'Hibah' ? 0 : ($data['persen'] ?? 0);
        if ($data['lahan_id']) {
            $l = model(LahanModel::class)->find((int) $data['lahan_id']);
            if (! $l || (int) $l['petani_id'] !== (int) $data['petani_id']) {
                return $this->salah(['lahan_id' => 'Lahan ini bukan milik petani yang dipilih.']);
            }
        }
        $id = $this->rekam($model, $data, $id, 'pemodalan', (string) $data['tujuan']);

        return $id ? redirect()->to("pemodalan/{$id}")->with('sukses', 'Pengajuan modal tersimpan.') : $this->salah($model->errors());
    }

    public function putusan(int $id)
    {
        $setuju = $this->request->getPost('putusan') === 'setuju';
        $data   = $this->ambil(['catatan_putusan']) + ['tanggal_putusan' => date('Y-m-d'), 'status' => $setuju ? 'Disetujui' : 'Ditolak'];
        if (! $setuju && ! $data['catatan_putusan']) {
            return $this->salah(['catatan_putusan' => 'Tulis alasan penolakan.']);
        }
        if ($setuju) {
            $data += $this->ambil([], ['jumlah_disetujui', 'persen', 'tenor_bulan']);
            $data['persen'] ??= 0;
            if (! $data['jumlah_disetujui']) {
                return $this->salah(['jumlah_disetujui' => 'Jumlah disetujui wajib diisi.']);
            }
        }

        return $this->pindah($id, ['Diajukan'], static function (array $m) use ($data) {
            if ($m['skema'] === 'Hibah' && isset($data['persen'])) {
                $data['persen'] = 0;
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

        return $this->pindah($id, ['Disetujui'], static fn (array $m) => [
            'status' => 'Dicairkan', 'tanggal_cair' => $tgl,
            // Tanggal yang salah bentuk ditolak validasi model sebelum tersimpan.
            'jatuh_tempo' => preg_match('/^\d{4}-\d\d-\d\d$/', $tgl) && strtotime($tgl) ? tambahBulan($tgl, (int) $m['tenor_bulan']) : null,
        ], 'Mencairkan', 'Pencairan tercatat.');
    }

    /** Bagi hasil dan hibah ditutup manual. Pinjaman lunas sendiri saat kewajibannya terbayar. */
    public function selesai(int $id)
    {
        return $this->pindah($id, ['Dicairkan'], static fn (array $m) => $m['skema'] === 'Pinjaman' ? null : ['status' => 'Lunas'], 'Menyelesaikan', 'Pemodalan ditandai selesai.');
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
        if (! $this->rekam($bayar, $data, 0, 'angsuran', kode('MDL', $id) . ', ' . rupiah($data['jumlah']))) {
            $db->transRollback();

            return $this->salah($bayar->errors());
        }
        $lunas = $sisa !== null && (int) $data['jumlah'] === $sisa;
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

    /** Memindahkan status bila status sekarang masih sesuai. */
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
