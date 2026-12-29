<?php

namespace App\Controllers;

use App\Libraries\Foto;
use App\Libraries\KegiatanTani;
use App\Libraries\Pdf;
use App\Models\AcuanModel;
use App\Models\KegiatanModel;
use App\Models\LahanModel;
use App\Models\PetaniModel;

/** Kegiatan tani per petani dan per kelompok, lengkap dengan fotonya. */
class Kegiatan extends BaseController
{
    private const BATAS_PDF = 25;

    public function index()
    {
        $s = $this->saring(['q', 'jenis', 'kelompok_id', 'petani_id', 'lahan_id', 'tahun']);
        $t = $s + ($this->petani() ? ['pemirsa' => saya('petani_id') ?: -1] : []);
        if ($this->request->getGet('unduh') === 'pdf') {
            $data = KegiatanTani::ambil($t, self::BATAS_PDF + 1);
            if (! $data || count($data) > self::BATAS_PDF) {
                return redirect()->to('kegiatan?' . http_build_query(array_filter($s)))->with('gagal', 'PDF memuat 1 sampai ' . self::BATAS_PDF . ' kegiatan. Persempit dulu dengan saringan petani, kelompok, jenis, atau tahun.');
            }
            $this->catat('Mengunduh', 'kegiatan', null, 'Kegiatan tani (PDF)');

            return $this->response->download('kegiatan-tani-' . date('Y-m-d') . '.pdf', Pdf::buat(view('kegiatan/pdf', ['data' => $data, 'untuk' => $this->untuk($s), 'instansi' => (string) env('ketan.instansi')])))->setContentType('application/pdf');
        }
        $hal   = max(1, (int) $this->saring(['page'])['page']);
        $pager = service('pager');
        $pager->store('default', $hal, 12, KegiatanTani::hitung($t));

        return view('kegiatan/daftar', [
            'judul' => 'Kegiatan tani', 's' => $s, 'data' => KegiatanTani::ambil($t, 12, ($hal - 1) * 12), 'pager' => $pager,
            'untuk' => $s['petani_id'] || $s['lahan_id'] ? $this->untuk($s) : '', 'kelompok' => AcuanModel::pilihan('kelompok'),
        ]);
    }

    /** Nama petani atau kelompok yang sedang disaring. */
    private function untuk(array $s): string
    {
        if ($s['petani_id'] && $this->milikSaya((int) $s['petani_id'])) {
            return (string) (model(PetaniModel::class)->find((int) $s['petani_id'])['nama'] ?? '');
        }

        if ($s['lahan_id'] && ($l = model(LahanModel::class)->find((int) $s['lahan_id'])) && $this->milikSaya((int) $l['petani_id'])) {
            return 'Lahan ' . $l['nama'];
        }

        return $s['kelompok_id'] ? 'Kelompok tani ' . (AcuanModel::pilihan('kelompok')[$s['kelompok_id']] ?? '') : '';
    }

    public function lihat(int $id)
    {
        $k = $this->ada($id);

        return view('kegiatan/lihat', ['judul' => $k['judul'], 'k' => $k, 'foto' => Foto::milik('kegiatan', $id)]);
    }

    private function ada(int $id): array
    {
        // Kegiatan kelompok juga boleh dilihat anggotanya, jadi haknya diperiksa oleh model.
        return $this->wajibAda(model(KegiatanModel::class)->terlihat($this->petani() ? (saya('petani_id') ?: -1) : null)->find($id), '');
    }

    public function formulir(int $id = 0)
    {
        $awal  = $this->saring(['petani_id', 'kelompok_id', 'lahan_id', 'jenis']);
        $awal['judul'] = in_array($awal['jenis'], KegiatanModel::JENIS, true) ? $awal['jenis'] : '';
        $k     = $id ? $this->ada($id) : ['id' => 0, 'tanggal' => date('Y-m-d')] + $awal;
        $p     = model(PetaniModel::class)->find((int) old('petani_id', $k['petani_id']));
        $lahan = model(LahanModel::class)->daftar($this->batasi([]))->find((int) old('lahan_id', $k['lahan_id']));

        return view('kegiatan/formulir', [
            'judul'    => $id ? 'Ubah kegiatan' : 'Tambah kegiatan', 'k' => $k, 'staf' => ! $this->petani(), 'foto' => $id ? count(Foto::milik('kegiatan', $id)) : 0,
            'petani'   => $p ? [$p['id'] => $p['nama'] . ' (' . $p['desa'] . ')'] : [],
            'lahan'    => $lahan ? [$lahan['id'] => $lahan['nama'] . ' - ' . $lahan['petani']] : [],
            'kelompok' => AcuanModel::pilihan('kelompok'),
        ]);
    }

    public function simpan()
    {
        $model = model(KegiatanModel::class);
        $id    = $this->idPost();
        if ($id && $this->petani()) {
            return redirect()->to('kegiatan')->with('gagal', 'Kegiatan yang sudah tersimpan hanya bisa diubah petugas.');
        }
        if ($id) {
            $this->ada($id);
        }
        $data = $this->ambil(['petani_id', 'kelompok_id', 'lahan_id', 'tanggal', 'jenis', 'judul', 'uraian']);
        if ($this->petani()) {
            $data['petani_id']   = saya('petani_id');
            $data['kelompok_id'] = null;
        }
        if (! $data['petani_id'] === ! $data['kelompok_id']) {
            return $this->salah(['petani_id' => 'Isi salah satu: petani atau kelompok tani.']);
        }
        if ($data['lahan_id']) {
            $l = model(LahanModel::class)->find((int) $data['lahan_id']);
            if (! $l || ($data['petani_id'] && (int) $l['petani_id'] !== (int) $data['petani_id'])) {
                return $this->salah(['lahan_id' => 'Lahan ini bukan milik petani yang dipilih.']);
            }
        }

        $foto = $this->fotoKiriman($id ? count(Foto::milik('kegiatan', $id)) : 0);
        if (is_string($foto)) {
            return $this->salah(['foto' => $foto]);
        }

        $baru = $this->rekam($model, $data + ($id ? [] : ['pengguna_id' => saya('id')]), $id, 'kegiatan', (string) $data['judul']);
        if (! $baru) {
            return $this->salah($model->errors());
        }
        $this->tempelFoto($foto, 'kegiatan', $baru);

        return redirect()->to($this->atauMusim("kegiatan/{$baru}"))->with('sukses', 'Kegiatan tersimpan' . ($foto ? ' dengan ' . count($foto) . ' foto baru.' : '.'));
    }

    public function hapus(int $id)
    {
        $k = $this->ada($id);

        return $this->buangBerfoto(model(KegiatanModel::class), 'kegiatan', $id, $k['judul']);
    }
}
