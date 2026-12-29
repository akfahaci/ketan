<?php

namespace App\Controllers;

use App\Libraries\Foto as Album;
use App\Models\BiayaModel;
use App\Models\KegiatanModel;
use App\Models\PanenModel;

/** Menampilkan, menambah, dan menghapus foto sebuah catatan. */
class Foto extends BaseController
{
    /** Mengambil catatan pemilik foto, atau 404 bila tidak boleh dilihat. */
    private function catatan(string $sumber, int $id): array
    {
        return $this->wajibAda(match ($sumber) {
            'panen'    => model(PanenModel::class)->find($id),
            'biaya'    => model(BiayaModel::class)->find($id),
            'kegiatan' => model(KegiatanModel::class)->terlihat($this->petani() ? (saya('petani_id') ?: -1) : null)->find($id),
            default    => null,
        }, $sumber === 'kegiatan' ? '' : 'petani_id');
    }

    private function baris(int $id): array
    {
        return $this->wajibAda(db_connect()->table('kegiatan_foto')->where('id', $id)->get()->getRowArray());
    }

    public function tampil(int $id)
    {
        $f = $this->baris($id);
        $this->catatan(...Album::pemilik($f));
        $jalur = Album::jalur($f['berkas']);
        if (! is_file($jalur)) {
            return $this->response->setStatusCode(404);
        }

        return $this->response->setContentType('image/jpeg')->setHeader('X-Content-Type-Options', 'nosniff')->setBody(file_get_contents($jalur));
    }

    public function tambah(string $sumber, int $id)
    {
        $c = $this->catatan($sumber, $id);
        // Petani boleh menambah foto di catatannya sendiri, bukan di kegiatan kelompok.
        if (! $this->milikSaya((int) $c['petani_id'])) {
            return redirect()->to("{$sumber}/{$id}")->with('gagal', 'Foto kegiatan kelompok ditambahkan oleh petugas.');
        }
        $foto = $this->fotoKiriman(count(Album::milik($sumber, $id)));
        if (! $foto || is_string($foto)) {
            return $this->salah(['foto' => $foto ?: 'Pilih foto dulu.']);
        }
        $this->tempelFoto($foto, $sumber, $id);
        $this->catat('Menambah', 'foto ' . $sumber, $id, count($foto) . ' foto');

        return redirect()->to("{$sumber}/{$id}")->with('sukses', count($foto) . ' foto tersimpan.');
    }

    public function hapus(int $id)
    {
        $f             = $this->baris($id);
        [$sumber, $ke] = Album::pemilik($f);
        db_connect()->table('kegiatan_foto')->where('id', $id)->delete();
        Album::buangBerkas($f['berkas']);
        $this->catat('Menghapus', 'foto ' . $sumber, $ke);

        return redirect()->to("{$sumber}/{$ke}")->with('sukses', 'Foto sudah dihapus.');
    }
}
