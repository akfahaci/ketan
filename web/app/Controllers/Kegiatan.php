<?php

namespace App\Controllers;

use App\Libraries\Foto;
use App\Libraries\Pdf;
use App\Models\AcuanModel;
use App\Models\KegiatanModel;
use App\Models\LahanModel;
use App\Models\PetaniModel;

/** Dokumentasi kegiatan berfoto, per petani dan per kelompok tani. */
class Kegiatan extends BaseController
{
    private const BATAS_PDF = 25;

    private function terlihat(array $s = []): KegiatanModel
    {
        return model(KegiatanModel::class)->daftar($s + ($this->petani() ? ['pemirsa' => saya('petani_id') ?: -1] : []));
    }

    public function index()
    {
        $s     = $this->saring(['q', 'jenis', 'kelompok_id', 'petani_id', 'tahun']);
        $model = $this->terlihat($s);
        if ($this->request->getGet('unduh') === 'pdf') {
            $data = $model->findAll(self::BATAS_PDF + 1);
            if (! $data || count($data) > self::BATAS_PDF) {
                return redirect()->to('kegiatan?' . http_build_query(array_filter($s)))->with('gagal', 'PDF memuat 1 sampai ' . self::BATAS_PDF . ' kegiatan. Persempit dulu dengan saringan petani, kelompok, jenis, atau tahun.');
            }
            $this->catat('Mengunduh', 'kegiatan', null, 'Dokumentasi kegiatan (PDF)');

            return $this->response->download('dokumentasi-kegiatan-' . date('Y-m-d') . '.pdf', Pdf::buat(view('kegiatan/pdf', ['data' => $data, 'untuk' => $this->untuk($s), 'instansi' => (string) env('ketan.instansi')])))->setContentType('application/pdf');
        }

        return view('kegiatan/daftar', [
            'judul' => 'Dokumentasi kegiatan', 's' => $s, 'data' => $model->paginate(12), 'pager' => $model->pager,
            'untuk' => $s['petani_id'] ? $this->untuk($s) : '', 'kelompok' => AcuanModel::pilihan('kelompok'),
        ]);
    }

    /** Nama petani atau kelompok yang sedang disaring. */
    private function untuk(array $s): string
    {
        if ($s['petani_id'] && $this->milikSaya((int) $s['petani_id'])) {
            return (string) (model(PetaniModel::class)->find((int) $s['petani_id'])['nama'] ?? '');
        }

        return $s['kelompok_id'] ? 'Kelompok tani ' . (AcuanModel::pilihan('kelompok')[$s['kelompok_id']] ?? '') : '';
    }

    public function lihat(int $id)
    {
        $k = $this->ada($id);

        return view('kegiatan/lihat', ['judul' => $k['judul'], 'k' => $k, 'foto' => Foto::milik($id)]);
    }

    private function ada(int $id): array
    {
        // Kegiatan kelompok juga boleh dilihat anggotanya, jadi haknya diperiksa oleh saringan pemirsa.
        return $this->terlihat()->find($id) ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Data tidak ditemukan.');
    }

    public function foto(int $id)
    {
        $f = $this->wajibAda(db_connect()->table('kegiatan_foto')->where('id', $id)->get()->getRowArray());
        $this->ada((int) $f['kegiatan_id']);
        $jalur = Foto::jalur($f['berkas']);
        if (! is_file($jalur)) {
            return $this->response->setStatusCode(404);
        }

        return $this->response->setContentType('image/jpeg')->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=604800')->setBody(file_get_contents($jalur));
    }

    public function formulir(int $id = 0)
    {
        $awal  = $this->saring(['petani_id', 'kelompok_id', 'lahan_id']);
        $k     = $id ? $this->ada($id) : ['id' => 0, 'tanggal' => date('Y-m-d'), 'jumlah_foto' => 0] + $awal;
        $p     = model(PetaniModel::class)->find((int) old('petani_id', $k['petani_id']));
        $lahan = model(LahanModel::class)->daftar($this->batasi([]))->find((int) old('lahan_id', $k['lahan_id']));

        return view('kegiatan/formulir', [
            'judul'    => $id ? 'Ubah kegiatan' : 'Tambah kegiatan', 'k' => $k, 'staf' => ! $this->petani(),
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
        $lama = $id ? $this->ada($id) : null;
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

        $foto = [];
        foreach ($this->request->getFileMultiple('foto') ?? [] as $f) {
            if ($f->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $masalah = $f->isValid() ? Foto::masalah($f->getTempName()) : 'Foto gagal dikirim, mungkin karena terlalu besar. Coba lagi.';
            if ($masalah) {
                return $this->salah(['foto' => $masalah]);
            }
            $foto[] = $f->getTempName();
        }
        if (count($foto) + ($lama['jumlah_foto'] ?? 0) > Foto::MAKS_KEGIATAN) {
            return $this->salah(['foto' => 'Satu kegiatan memuat paling banyak ' . Foto::MAKS_KEGIATAN . ' foto.']);
        }

        $baru = $this->rekam($model, $data + ($id ? [] : ['pengguna_id' => saya('id')]), $id, 'kegiatan', (string) $data['judul']);
        if (! $baru) {
            return $this->salah($model->errors());
        }
        foreach ($foto as $f) {
            Foto::simpan($f, $baru);
        }

        return redirect()->to("kegiatan/{$baru}")->with('sukses', 'Kegiatan tersimpan' . ($foto ? ' dengan ' . count($foto) . ' foto baru.' : '.'));
    }

    public function hapus(int $id)
    {
        $k     = $this->ada($id);
        $foto  = Foto::milik($id);
        $hasil = $this->buang(model(KegiatanModel::class), $id, 'kegiatan', $k['judul'], '', 'kegiatan');
        array_map([Foto::class, 'buangBerkas'], array_column($foto, 'berkas'));

        return $hasil;
    }

    public function hapusFoto(int $id)
    {
        $t = db_connect()->table('kegiatan_foto');
        $f = $this->wajibAda((clone $t)->where('id', $id)->get()->getRowArray());
        $t->where('id', $id)->delete();
        Foto::buangBerkas($f['berkas']);
        $this->catat('Menghapus', 'foto kegiatan', (int) $f['kegiatan_id']);

        return redirect()->to('kegiatan/' . $f['kegiatan_id'])->with('sukses', 'Foto sudah dihapus.');
    }
}
