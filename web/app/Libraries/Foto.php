<?php

namespace App\Libraries;

/**
 * Foto kegiatan di writable/uploads/kegiatan, di luar jangkauan browser.
 * Browser mengecilkan foto dan mengubahnya menjadi JPEG sebelum dikirim, jadi server tidak butuh ekstensi GD.
 */
class Foto
{
    public const MAKS_KEGIATAN = 12;
    private const MAKS_BYTE    = 5 * 1024 * 1024;

    public static function jalur(string $berkas): string
    {
        return WRITEPATH . 'uploads/kegiatan/' . basename($berkas);
    }

    /** Alasan foto ditolak, atau null bila bisa dipakai. */
    public static function masalah(string $jalur): ?string
    {
        if (filesize($jalur) > self::MAKS_BYTE) {
            return 'Ukuran satu foto paling besar 5 MB.';
        }
        $u = @getimagesize($jalur);

        return $u && $u[2] === IMAGETYPE_JPEG ? null : 'Foto harus berupa berkas JPG.';
    }

    public static function simpan(string $jalur, int $kegiatanId): void
    {
        $berkas = $kegiatanId . '-' . bin2hex(random_bytes(12)) . '.jpg';
        $tujuan = self::jalur($berkas);
        is_dir(dirname($tujuan)) || mkdir(dirname($tujuan), 0755, true);
        copy($jalur, $tujuan);
        db_connect()->table('kegiatan_foto')->insert(['kegiatan_id' => $kegiatanId, 'berkas' => $berkas, 'created_at' => date('Y-m-d H:i:s')]);
    }

    /** @return list<array{id: int, berkas: string}> */
    public static function milik(int $kegiatanId): array
    {
        return db_connect()->table('kegiatan_foto')->select('id, berkas')->where('kegiatan_id', $kegiatanId)->orderBy('id')->get()->getResultArray();
    }

    public static function buangBerkas(string $berkas): void
    {
        @unlink(self::jalur($berkas));
    }
}
