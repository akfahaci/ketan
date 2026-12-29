<?php

namespace App\Validation;

class AturanTanggal
{
    public function tidakMasaDepan(?string $nilai, ?string &$error = null): bool
    {
        $error = 'Tanggal tidak boleh melewati hari ini.';

        return ! $nilai || $nilai <= date('Y-m-d');
    }

    public function tidakSesudah(?string $nilai, string $kolom, array $data, ?string &$error = null): bool
    {
        $error = 'Tanggal ini tidak boleh sesudah tanggal panen.';

        return ! $nilai || empty($data[$kolom]) || $nilai <= $data[$kolom];
    }
}
