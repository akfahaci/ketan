<?php

namespace App\Controllers;

use App\Models\KasModel;

/** Kas modal: satu-satunya sumber pemodalan petani. */
class Kas extends BaseController
{
    public function index()
    {
        $s     = $this->saring(['q', 'jenis']);
        $model = model(KasModel::class)->daftar($s);
        if ($this->request->getGet('ekspor')) {
            $this->catat('Mengekspor', 'kas modal', null);
            $masuk = ['Modal masuk', 'Pembayaran'];

            return $this->csv('kas-modal', ['Tanggal', 'Jenis', 'Petani', 'Keterangan', 'Masuk', 'Keluar', 'Dicatat oleh'], array_map(
                static fn ($k) => [$k['tanggal'], $k['jenis'], $k['petani'], $k['keterangan'], in_array($k['jenis'], $masuk, true) ? $k['jumlah'] : '', in_array($k['jenis'], $masuk, true) ? '' : $k['jumlah'], $k['petugas']],
                $model->findAll()
            ));
        }

        return view('kas/daftar', [
            'judul' => 'Kas modal', 's' => $s, 'data' => $model->paginate(20), 'pager' => $model->pager, 'saldo' => KasModel::saldo(), 'jumlah' => KasModel::ringkas(),
            // Modal yang sudah disetujui tetapi belum cair akan mengurangi saldo nanti.
            'belumCair' => (int) db_connect()->query("SELECT COALESCE(SUM(CAST(jumlah_disetujui AS SIGNED) - COALESCE(jumlah_cair, 0)), 0) AS n FROM pemodalan WHERE status IN ('Disetujui', 'Dicairkan')")->getRow('n'),
        ]);
    }

    public function formulir()
    {
        return view('kas/formulir', ['judul' => 'Catat kas modal', 'saldo' => KasModel::saldo()]);
    }

    public function simpan()
    {
        $model = model(KasModel::class);
        $data  = $this->ambil(['jenis', 'tanggal', 'keterangan'], ['jumlah']) + ['pengguna_id' => saya('id')];
        if (! in_array($data['jenis'], KasModel::JENIS, true)) {
            return $this->salah(['jenis' => 'Pilih modal masuk atau modal keluar.']);
        }
        if (! $model->validate($data)) {
            return $this->salah($model->errors());
        }
        $db = db_connect();
        $db->transBegin();
        $saldo = KasModel::saldo(true);
        if ($data['jenis'] === 'Modal keluar' && (int) $data['jumlah'] > $saldo) {
            $db->transRollback();

            return $this->salah(['jumlah' => 'Melebihi saldo kas ' . rupiah($saldo) . '.']);
        }
        $this->rekam($model, $data, 0, 'kas modal', $data['jenis'] . ' ' . rupiah($data['jumlah']));
        $db->transCommit();

        return redirect()->to('kas')->with('sukses', $data['jenis'] . ' tersimpan.');
    }

    public function hapus(int $id)
    {
        $model = model(KasModel::class);
        $k     = $this->wajibAda($model->find($id));
        $db    = db_connect();
        $db->transBegin();
        $alasan = match (true) {
            ! in_array($k['jenis'], KasModel::JENIS, true) => 'Pencairan dan pembayaran dicatat dari halaman pemodalannya, jadi tidak bisa dihapus di sini.',
            $k['jenis'] === 'Modal masuk' && $k['jumlah'] > KasModel::saldo(true) => 'Modal masuk ini sudah terpakai, jadi tidak bisa dihapus.',
            default => null,
        };
        if ($alasan) {
            $db->transRollback();

            return redirect()->to('kas')->with('gagal', $alasan);
        }
        $hasil = $this->buang($model, $id, 'kas modal', $k['jenis'] . ' ' . rupiah($k['jumlah']) . ', ' . $k['tanggal'], '', 'kas');
        $db->transCommit();

        return $hasil;
    }
}
