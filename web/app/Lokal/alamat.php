<?php

/**
 * Dipanggil jalankan-ketan-hp.bat untuk menampilkan alamat KETAN bagi HP di Wi-Fi yang sama.
 * Berdiri sendiri, tanpa CodeIgniter.
 */
$lokal = static fn (string $ip): bool => (bool) preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/', $ip);
$semua = [];

// Alamat yang dipakai komputer ini untuk keluar ke internet. UDP hanya memilih jalur, tidak ada data yang dikirim.
if ($s = @stream_socket_client('udp://8.8.8.8:53')) {
    $semua[] = explode(':', (string) stream_socket_get_name($s, false))[0];
}
foreach (function_exists('net_get_interfaces') ? (@net_get_interfaces() ?: []) : [] as $i) {
    foreach (($i['up'] ?? true) ? ($i['unicast'] ?? []) : [] as $u) {
        $semua[] = (string) ($u['address'] ?? '');
    }
}
$semua[] = gethostbyname((string) gethostname());
$semua   = array_values(array_unique(array_filter($semua, $lokal)));

echo "KETAN di komputer ini: http://localhost:8082\r\n\r\n";
if (! $semua) {
    echo "Alamat untuk HP belum ada, karena komputer ini belum tersambung ke Wi-Fi atau kabel jaringan.\r\n"
        . "Sambungkan dulu, tutup jendela ini, lalu jalankan lagi.\r\n"
        . "Kalau sudah tersambung, cari IPv4 Address lewat perintah ipconfig, lalu ketik di HP dengan tambahan :8082\r\n";

    return;
}
echo "ALAMAT SERVER UNTUK HP:  {$semua[0]}:8082\r\n\r\n"
    . "1. Sambungkan HP ke Wi-Fi yang sama dengan komputer ini.\r\n"
    . "2. Buka aplikasi KETAN di HP, lalu ketik alamat di atas.\r\n"
    . "3. Bila Windows menanyakan izin jaringan untuk PHP, centang Private networks, lalu pilih Allow access.\r\n";
if (count($semua) > 1) {
    echo "\r\nBila tidak tersambung, coba alamat ini: " . implode(' atau ', array_map(static fn ($a) => $a . ':8082', array_slice($semua, 1, 3))) . "\r\n";
}
