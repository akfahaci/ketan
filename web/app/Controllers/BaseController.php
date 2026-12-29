<?php

namespace App\Controllers;

use App\Libraries\Foto;
use App\Models\ModelDasar;
use CodeIgniter\Controller;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

abstract class BaseController extends Controller
{
    protected function petani(): bool
    {
        return saya('peran') === 'petani';
    }

    /** Memaksa saringan ke data milik sendiri untuk akun petani. */
    protected function batasi(array $saring): array
    {
        if ($this->petani()) {
            // Akun petani yang belum ditautkan memakai -1 sehingga tidak melihat data siapa pun.
            $saring['petani_id'] = saya('petani_id') ?: -1;
        }

        return $saring;
    }

    protected function milikSaya(int $petaniId): bool
    {
        return ! $this->petani() || saya('petani_id') === $petaniId;
    }

    /** Mengambil baris atau menampilkan 404, juga bila baris itu milik petani lain. */
    protected function wajibAda(?array $baris, string $kolomPetani = 'petani_id'): array
    {
        if (! $baris || (isset($baris[$kolomPetani]) && ! $this->milikSaya((int) $baris[$kolomPetani]))) {
            throw PageNotFoundException::forPageNotFound('Data tidak ditemukan.');
        }

        return $baris;
    }

    protected function saring(array $kolom): array
    {
        $s = [];
        foreach ($kolom as $k) {
            $v     = $this->request->getGet($k);
            $s[$k] = is_string($v) ? trim($v) : '';
        }

        return $s;
    }

    /** Membaca isian POST. Isian kosong menjadi null, isian angka dibaca dengan gaya Indonesia. */
    protected function ambil(array $kolom, array $angka = []): array
    {
        $data = [];
        foreach ([...$kolom, ...$angka] as $k) {
            $v        = $this->request->getPost($k);
            $v        = is_string($v) ? trim($v) : '';
            $data[$k] = in_array($k, $angka, true) ? bacaAngka($v) : ($v === '' ? null : $v);
        }

        return $data;
    }

    protected function idPost(): int
    {
        return (int) $this->request->getPost('id');
    }

    /** Menyimpan lewat model. Hasilnya ID baris, atau null bila validasi gagal. */
    protected function rekam(ModelDasar $model, array $data, int $id, string $objek, string $ket = ''): ?int
    {
        if ($id) {
            $data['id'] = $id;
        }
        if (! $model->save($data)) {
            return null;
        }
        $hasil = $id ?: (int) $model->getInsertID();
        $this->catat($id ? 'Mengubah' : 'Menambah', $objek, $hasil, $ket);

        return $hasil;
    }

    protected function salah(array $salah): RedirectResponse
    {
        return redirect()->back()->withInput()->with('salah', $salah)->with('gagal', 'Belum tersimpan. Periksa isian yang ditandai.');
    }

    /** Baris yang masih dipakai data lain ditolak oleh kunci asing di basis data. */
    protected function buang(ModelDasar $model, int $id, string $objek, string $ket, string $dipakai, string $kembali): RedirectResponse
    {
        try {
            $model->delete($id);
        } catch (DatabaseException $e) {
            if ($e->getCode() !== 1451) {
                throw $e;
            }

            return redirect()->back()->with('gagal', $dipakai);
        }
        $this->catat('Menghapus', $objek, $id, $ket);

        return redirect()->to($kembali)->with('sukses', ucfirst($objek) . ' sudah dihapus.');
    }

    /** Foto dari formulir: daftar berkas sementara, atau alasan bila ada yang ditolak. */
    protected function fotoKiriman(int $sudahAda = 0): array|string
    {
        $foto = [];
        foreach ($this->request->getFileMultiple('foto') ?? [] as $f) {
            if ($f->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $masalah = $f->isValid() ? Foto::masalah($f->getTempName()) : 'Foto gagal dikirim, mungkin karena terlalu besar. Coba lagi.';
            if ($masalah) {
                return $masalah;
            }
            $foto[] = $f->getTempName();
        }

        return count($foto) + $sudahAda > Foto::MAKS ? 'Satu catatan memuat paling banyak ' . Foto::MAKS . ' foto.' : $foto;
    }

    protected function tempelFoto(array $foto, string $sumber, int $id): void
    {
        foreach ($foto as $f) {
            Foto::simpan($f, $sumber, $id);
        }
    }

    /** Menghapus catatan beserta berkas fotonya. Baris fotonya ikut terhapus oleh basis data. */
    protected function buangBerfoto(ModelDasar $model, string $sumber, int $id, string $ket): RedirectResponse
    {
        $foto  = Foto::milik($sumber, $id);
        $hasil = $this->buang($model, $id, $sumber, $ket, '', $sumber);
        array_map([Foto::class, 'buangBerkas'], array_column($foto, 'berkas'));

        return $hasil;
    }

    /** Tujuan sesudah menyimpan: kembali ke musim tanam bila formulirnya dibuka dari sana. */
    protected function atauMusim(string $bawaan): string
    {
        $musim = (int) $this->request->getPost('musim');

        return $musim ? "musim/{$musim}" : $bawaan;
    }

    protected function catat(string $aksi, string $objek, ?int $id, string $ket = ''): void
    {
        db_connect()->table('riwayat')->insert([
            'pengguna_id' => saya('id'), 'aksi' => $aksi, 'objek' => $objek, 'objek_id' => $id,
            'keterangan' => mb_substr($ket, 0, 200), 'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** CSV bertitik koma dengan BOM, langsung terbaca di Excel berbahasa Indonesia. */
    protected function csv(string $nama, array $kepala, iterable $baris): ResponseInterface
    {
        $sel = static function ($v): string {
            $v = (string) $v;
            // Sel yang diawali tanda rumus diberi petik supaya tidak dijalankan Excel.
            if ($v !== '' && str_contains("=+-@\t\r", $v[0]) && ! is_numeric(str_replace(',', '.', $v))) {
                $v = "'" . $v;
            }
            // Angka panjang seperti NIK dan nomor HP dijaga tetap teks.
            if (preg_match('/^(0\d+|\+\d+|\d{12,})$/', $v)) {
                return "\"=\"\"{$v}\"\"\"";
            }

            return '"' . str_replace('"', '""', $v) . '"';
        };
        $isi = "\u{FEFF}" . implode(';', array_map($sel, $kepala)) . "\r\n";
        foreach ($baris as $b) {
            $isi .= implode(';', array_map($sel, $b)) . "\r\n";
        }

        return $this->response->download($nama . '-' . date('Y-m-d') . '.csv', $isi)->setContentType('text/csv');
    }

    protected function koma($n): string
    {
        return $n === null ? '' : str_replace('.', ',', (string) (float) $n);
    }
}
