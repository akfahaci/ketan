<?php

/** Data pengguna yang sedang masuk. Diperbarui MasukFilter pada setiap permintaan. */
function saya(string $kunci)
{
    return session('saya')[$kunci] ?? null;
}

function ikon(string $nama, string $kelas = 'icon'): string
{
    return '<svg class="' . $kelas . '" aria-hidden="true"><use href="' . base_url('aset/ikon-set.svg') . '?v=' . \Config\Versi::VERSI . '#' . $nama . '"/></svg>';
}

function kode(string $awalan, $id): string
{
    return $awalan . '-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

function rupiah($n): string
{
    return $n === null ? '-' : ($n < 0 ? '-' : '') . 'Rp' . number_format(abs((float) $n), 0, ',', '.');
}

/** Angka gaya Indonesia tanpa nol berlebih di belakang koma. */
function desimal($n, int $digit = 2): string
{
    if ($n === null || $n === '') {
        return '-';
    }
    $s = number_format((float) $n, $digit, ',', '.');

    return $digit > 0 ? rtrim(rtrim($s, '0'), ',') : $s;
}

function berat($kg): string
{
    return (float) $kg >= 1000 ? desimal($kg / 1000) . ' ton' : desimal($kg) . ' kg';
}

function tanggal(?string $t): string
{
    if (! $t) {
        return '-';
    }
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $w     = strtotime($t);

    return date('j ', $w) . $bulan[date('n', $w) - 1] . date(' Y', $w);
}

/** Salam menurut jam setempat. */
function salam(?int $jam = null): string
{
    $jam ??= (int) date('G');

    return 'Selamat ' . match (true) {
        $jam >= 4 && $jam < 11  => 'pagi',
        $jam >= 11 && $jam < 15 => 'siang',
        $jam >= 15 && $jam < 18 => 'sore',
        default                 => 'malam',
    };
}

/** Senin, 29 Des 2026. */
function hariTanggal(string $t): string
{
    return ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][date('w', strtotime($t))] . ', ' . tanggal($t);
}

/** 3201******0001: NIK ditampilkan sebagian di daftar. */
function nikSamar(?string $nik): string
{
    return $nik ? substr($nik, 0, 4) . '********' . substr($nik, -4) : '-';
}

/**
 * Membaca angka yang diketik dengan gaya Indonesia: 1.500.000 atau 0,75.
 * Titik tunggal yang bukan pemisah ribuan (0.75 atau 12.5) dibaca sebagai koma desimal.
 * Isian yang bukan angka dikembalikan apa adanya supaya ditolak oleh validasi.
 */
function bacaAngka($s): ?string
{
    $s = trim(str_replace([' ', 'Rp'], '', (string) $s));
    if ($s === '') {
        return null;
    }
    if (preg_match('/^[1-9]\d{0,2}(\.\d{3})+(,\d+)?$/', $s) || preg_match('/^\d+,\d+$/', $s)) {
        return str_replace(['.', ','], ['', '.'], $s);
    }

    return $s;
}

/** Menambah bulan tanpa meloncat ke bulan berikutnya: 31 Jan + 1 bulan = 28 Feb. */
function tambahBulan(string $tanggal, int $bulan): string
{
    $d    = new DateTimeImmutable($tanggal);
    $awal = $d->modify('first day of this month')->modify("+{$bulan} months");

    return $awal->setDate((int) $awal->format('Y'), (int) $awal->format('n'), min((int) $d->format('j'), (int) $awal->format('t')))->format('Y-m-d');
}

function lencana(string $status): string
{
    $warna = [
        'Aktif' => 'green', 'Lunas' => 'green', 'Dicairkan' => 'blue', 'Disetujui' => 'cyan',
        'Diajukan' => 'yellow', 'Ditolak' => 'red', 'Lewat jatuh tempo' => 'red',
    ][$status] ?? 'secondary';

    return '<span class="badge bg-' . $warna . '-lt">' . esc($status) . '</span>';
}

/**
 * Satu isian formulir lengkap dengan label, petunjuk, dan pesan salahnya.
 * Opsi: tipe, wajib, pilihan, petunjuk, cari (alamat pencarian), terpilih, atribut, kolom, kosong, angka.
 */
function isian(string $nama, string $label, $nilai = null, array $o = []): string
{
    $nilai   = old($nama, $nilai, false);
    $salah   = session('salah')[$nama] ?? null;
    $wajib   = $o['wajib'] ?? false;
    $tipe    = $o['tipe'] ?? 'text';
    $bantu   = array_filter([isset($o['petunjuk']) ? "{$nama}-petunjuk" : '', $salah ? "{$nama}-salah" : '']);
    $atribut = 'id="' . $nama . '" name="' . $nama . '"' . ($wajib ? ' required' : '') . ($salah ? ' aria-invalid="true"' : '')
        . ($bantu ? ' aria-describedby="' . implode(' ', $bantu) . '"' : '') . ' ' . ($o['atribut'] ?? '');
    $kelas = $salah ? ' is-invalid' : '';

    if (isset($o['pilihan']) || isset($o['cari'])) {
        $isi = $wajib && $nilai && ! isset($o['cari']) ? '' : '<option value="">' . esc($o['kosong'] ?? 'Pilih') . '</option>';
        foreach ($o['pilihan'] ?? [] as $k => $v) {
            $isi .= '<option value="' . esc($k, 'attr') . '"' . ((string) $k === (string) $nilai ? ' selected' : '') . '>' . esc($v) . '</option>';
        }
        $cari  = isset($o['cari']) ? ' data-cari="' . esc(site_url($o['cari']), 'attr') . '"' : '';
        $input = "<select class=\"form-select{$kelas}\" {$atribut}{$cari}>{$isi}</select>";
    } elseif ($tipe === 'textarea') {
        $input = "<textarea class=\"form-control{$kelas}\" rows=\"3\" {$atribut}>" . esc($nilai) . '</textarea>';
    } else {
        // data-angka menampilkan bacaan angka di bawah isian, supaya salah ketik nol segera terlihat.
        $angka = isset($o['angka']) ? ' inputmode="decimal" autocomplete="off" data-angka="' . $o['angka'] . '"' : '';
        $input = "<input type=\"{$tipe}\" class=\"form-control{$kelas}\" value=\"" . esc($tipe === 'password' ? '' : $nilai, 'attr') . "\" {$atribut}{$angka}>";
        $input .= isset($o['angka']) ? '<div class="form-hint" data-bacaan aria-live="polite"></div>' : '';
    }

    return '<div class="' . ($o['kolom'] ?? 'col-md-6') . '"><label class="form-label' . ($wajib ? ' required' : '') . "\" for=\"{$nama}\">" . esc($label) . "</label>{$input}"
        . (isset($o['petunjuk']) ? "<div class=\"form-hint\" id=\"{$nama}-petunjuk\">" . esc($o['petunjuk']) . '</div>' : '')
        . ($salah ? "<div class=\"invalid-feedback d-block\" id=\"{$nama}-salah\">" . esc($salah) . '</div>' : '') . '</div>';
}

/** Nilai angka dari basis data untuk ditaruh kembali di isian: 0.7500 menjadi 0,75. */
function untukIsian($n, int $digit = 4): string
{
    return $n === null || $n === '' ? '' : desimal($n, $digit);
}

function pilihan(array $daftar): array
{
    return array_combine($daftar, $daftar);
}
