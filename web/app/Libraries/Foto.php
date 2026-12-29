<?php

namespace App\Libraries;

/**
 * Foto yang menempel pada satu catatan: kegiatan, panen, atau biaya.
 * Berkasnya di writable/uploads/kegiatan, di luar jangkauan browser.
 * Browser mengecilkan foto dan mengubahnya menjadi JPEG sebelum dikirim, jadi server tidak butuh ekstensi GD.
 */
class Foto
{
    public const SUMBER     = ['kegiatan', 'panen', 'biaya'];
    public const MAKS       = 12;
    private const MAKS_BYTE = 5 * 1024 * 1024;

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

    public static function simpan(string $jalur, string $sumber, int $id): void
    {
        $berkas = $sumber . '-' . $id . '-' . bin2hex(random_bytes(12)) . '.jpg';
        $tujuan = self::jalur($berkas);
        is_dir(dirname($tujuan)) || mkdir(dirname($tujuan), 0755, true);
        copy($jalur, $tujuan);
        db_connect()->table('kegiatan_foto')->insert([self::kolom($sumber) => $id, 'berkas' => $berkas, 'created_at' => date('Y-m-d H:i:s')]);
    }

    /** @return list<array{id: int, berkas: string}> */
    public static function milik(string $sumber, int $id): array
    {
        return db_connect()->table('kegiatan_foto')->select('id, berkas')->where(self::kolom($sumber), $id)->orderBy('id')->get()->getResultArray();
    }

    /** Catatan pemilik sebuah baris foto: [sumber, id]. */
    public static function pemilik(array $foto): array
    {
        foreach (self::SUMBER as $s) {
            if ($foto[$s . '_id'] !== null) {
                return [$s, (int) $foto[$s . '_id']];
            }
        }

        return ['', 0];
    }

    public static function buangBerkas(string $berkas): void
    {
        @unlink(self::jalur($berkas));
    }

    private static function kolom(string $sumber): string
    {
        return in_array($sumber, self::SUMBER, true) ? $sumber . '_id' : throw new \InvalidArgumentException($sumber);
    }
}
