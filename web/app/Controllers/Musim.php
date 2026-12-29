<?php

namespace App\Controllers;

use App\Models\AcuanModel;
use App\Models\LahanModel;
use App\Models\MusimModel;

/** Musim tanam: pelaksanaan pertanian di satu lahan dari perencanaan sampai pascapanen. */
class Musim extends BaseController
{
    public function index()
    {
        $s     = $this->saring(['q', 'tahap', 'komoditas_id', 'lahan_id']);
        $model = model(MusimModel::class)->daftar($this->batasi($s));
        $data  = $model->paginate(12);

        return view('musim/daftar', [
            'judul' => 'Musim tanam', 's' => $s, 'data' => $data, 'pager' => $model->pager, 'komoditas' => AcuanModel::pilihan('komoditas'),
            'bisaSusun' => ! $this->petani() ? count($this->belumBermusim()) : 0,
        ]);
    }

    public function lihat(int $id)
    {
        $m = $this->wajibAda(model(MusimModel::class)->daftar([])->find($id));

        return view('musim/lihat', ['judul' => $m['komoditas'] . ', ' . $m['lahan'], 'm' => $m, 'isi' => model(MusimModel::class)->isi($m)]);
    }

    public function formulir(int $id = 0)
    {
        $model = model(MusimModel::class);
        $m     = $id ? $this->wajibAda($model->find($id)) : ['id' => 0, 'lahan_id' => $this->saring(['lahan_id'])['lahan_id'], 'tanggal_mulai' => date('Y-m-d')];
        $lahan = model(LahanModel::class)->daftar($this->batasi([]))->find((int) old('lahan_id', $m['lahan_id']));
        $dari  = null;
        if (! $id && $lahan) {
            $dari = $model->dariCatatan($lahan);
            $dari = $dari && ! $dari['selesai'] ? $dari['mulai'] : null;
            $m    = ['tanggal_mulai' => $dari ?? $m['tanggal_mulai'], 'komoditas_id' => $lahan['komoditas_id']] + $m;
        }

        return view('musim/formulir', [
            'judul'     => $id ? 'Ubah musim tanam' : 'Mulai musim tanam', 'm' => $m, 'dari' => $dari,
            'lahan'     => $lahan ? [$lahan['id'] => $lahan['nama'] . ' - ' . $lahan['petani'] . ' (' . desimal($lahan['luas_ha'], 4) . ' ha)'] : [],
            'komoditas' => AcuanModel::pilihan('komoditas'),
        ]);
    }

    public function simpan()
    {
        $model = model(MusimModel::class);
        $id    = $this->idPost();
        if ($id && $this->petani()) {
            return redirect()->to("musim/{$id}")->with('gagal', 'Rencana yang sudah tersimpan hanya bisa diubah petugas.');
        }
        $lama  = $id ? $this->wajibAda($model->find($id)) : null;
        $data  = $this->ambil(['lahan_id', 'komoditas_id', 'tanggal_mulai', 'rencana_tanam', 'rencana_panen', 'tanggal_selesai', 'catatan'], ['target_kg', 'rencana_biaya']);
        $lahan = $data['lahan_id'] ? model(LahanModel::class)->find((int) $data['lahan_id']) : null;
        if (! $lahan || ! $this->milikSaya((int) $lahan['petani_id'])) {
            return $this->salah(['lahan_id' => 'Pilih lahan dari daftar.']);
        }
        $data['petani_id'] = $lama && $lama['lahan_id'] === $lahan['id'] ? $lama['petani_id'] : $lahan['petani_id'];
        if (! $model->validate($data + ['id' => $id ?: null])) {
            return $this->salah($model->errors());
        }
        foreach (['rencana_tanam' => 'tanggal_mulai', 'rencana_panen' => $data['rencana_tanam'] ? 'rencana_tanam' : 'tanggal_mulai', 'tanggal_selesai' => 'tanggal_mulai'] as $k => $sebelum) {
            if ($data[$k] && $data[$k] < $data[$sebelum]) {
                return $this->salah([$k => 'Tanggal ini tidak boleh sebelum ' . tanggal($data[$sebelum]) . '.']);
            }
        }
        if ($lain = $model->bertumpuk((int) $lahan['id'], $data['tanggal_mulai'], $data['tanggal_selesai'], $id)) {
            return $this->salah($lain['tanggal_selesai']
                ? ['tanggal_mulai' => 'Bertumpuk dengan musim sebelumnya di lahan ini, yang selesai ' . tanggal($lain['tanggal_selesai']) . '.']
                : ['lahan_id' => 'Lahan ini masih punya musim tanam yang berjalan. Selesaikan musim itu dulu.']);
        }
        $baru = $this->rekam($model, $data, $id, 'musim tanam', $lahan['nama']);

        return $baru ? redirect()->to("musim/{$baru}")->with('sukses', $id ? 'Musim tanam tersimpan.' : 'Musim tanam dimulai. Catat kegiatannya di setiap tahap.') : $this->salah($model->errors());
    }

    public function selesai(int $id)
    {
        $model = model(MusimModel::class);
        $m     = $this->wajibAda($model->find($id));
        $tgl   = (string) $this->request->getPost('tanggal_selesai');
        $akhir = max($m['tanggal_mulai'], $model->isi($m)['terakhir'] ?? '');
        if ($m['tanggal_selesai']) {
            return redirect()->to("musim/{$id}");
        }
        if (! service('validation')->check($tgl, 'required|valid_date[Y-m-d]|tidakMasaDepan') || $tgl < $akhir) {
            return $this->salah(['tanggal_selesai' => 'Pilih tanggal dari ' . tanggal($akhir) . ' sampai hari ini.']);
        }
        $this->rekam($model, ['tanggal_selesai' => $tgl], $id, 'musim tanam', 'Selesai ' . $tgl);

        return redirect()->to("musim/{$id}")->with('sukses', 'Musim tanam ini sudah selesai.');
    }

    /** Lahan yang punya catatan tetapi belum punya musim tanam. */
    private function belumBermusim(): array
    {
        return db_connect()->query('SELECT l.id, l.petani_id, l.nama, l.komoditas_id FROM lahan l WHERE NOT EXISTS (SELECT 1 FROM musim m WHERE m.lahan_id = l.id)
            AND (EXISTS (SELECT 1 FROM panen x WHERE x.lahan_id = l.id AND x.petani_id = l.petani_id) OR EXISTS (SELECT 1 FROM kegiatan x WHERE x.lahan_id = l.id AND x.petani_id = l.petani_id) OR EXISTS (SELECT 1 FROM biaya x WHERE x.lahan_id = l.id AND x.petani_id = l.petani_id))')->getResultArray();
    }

    /** Membuat musim terakhir setiap lahan dari catatan yang sudah ada. */
    public function susun()
    {
        $model = model(MusimModel::class);
        $n     = 0;
        foreach ($this->belumBermusim() as $l) {
            $d         = $model->dariCatatan($l);
            $komoditas = $d['komoditas_id'] ?? $l['komoditas_id'];
            if ($d && $komoditas && $this->rekam($model, ['lahan_id' => $l['id'], 'petani_id' => $l['petani_id'], 'komoditas_id' => $komoditas, 'tanggal_mulai' => $d['mulai'], 'tanggal_selesai' => $d['selesai']], 0, 'musim tanam', $l['nama'] . ', dari catatan')) {
                $n++;
            }
        }

        return redirect()->to('musim')->with($n ? 'sukses' : 'gagal', $n ? "{$n} musim tanam disusun dari catatan yang ada. Periksa tanggalnya dan lengkapi rencananya." : 'Tidak ada musim yang bisa disusun. Isi dulu komoditas utama di data lahannya.');
    }

    public function hapus(int $id)
    {
        $model = model(MusimModel::class);
        $m     = $this->wajibAda($model->find($id));

        return $this->buang($model, $id, 'musim tanam', $m['tanggal_mulai'], '', 'musim');
    }
}
