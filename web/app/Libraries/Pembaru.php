<?php

namespace App\Libraries;

use Composer\CaBundle\CaBundle;
use Config\Versi;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

/**
 * Memperbarui aplikasi dari rilis GitHub: unduh, cocokkan sidik SHA-256, cadangkan, lalu ganti berkas.
 * .env, folder writable, .htaccess di folder utama, dan jalankan-ketan.bat tidak pernah disentuh.
 */
class Pembaru
{
    /** Folder yang isinya disamakan persis dengan rilis, termasuk membuang berkas yang sudah tidak ada. */
    private const SAMAKAN = ['app', 'vendor'];

    /** Berkas dan folder yang ditimpa tanpa membuang apa pun. */
    private const TIMPA = ['public', 'composer.json', 'composer.lock', 'spark', 'preload.php', 'env-contoh.txt', 'basis-data.sql', 'PANDUAN.txt'];

    private string $kerja;

    public function __construct(private string $akar = ROOTPATH, ?string $kerja = null)
    {
        $this->akar  = rtrim($akar, '/\\') . '/';
        $this->kerja = rtrim($kerja ?? WRITEPATH . 'pembaruan', '/\\') . '/';
    }

    /** Alasan pembaruan otomatis tidak bisa dijalankan di sini, atau null bila bisa. */
    public function halangan(): ?string
    {
        if (is_dir($this->akar . '.git') || is_dir($this->akar . '../.git')) {
            return 'Aplikasi ini berjalan dari salinan kode Git. Perbarui dengan git pull.';
        }
        if (! class_exists(ZipArchive::class)) {
            return 'Ekstensi zip pada PHP belum aktif. Aktifkan dulu, lalu coba lagi.';
        }
        foreach (['app', 'vendor', 'public', 'writable'] as $f) {
            if (! is_writable($this->akar . $f)) {
                return "Folder {$f} tidak bisa ditulis oleh server. Perbaiki izin foldernya, atau perbarui secara manual.";
            }
        }

        return null;
    }

    /**
     * Rilis terbaru di GitHub.
     *
     * @return array{versi: string, tanggal: string, catatan: string, url: string, sidik: string}|null null bila belum ada rilis
     */
    public function terbaru(): ?array
    {
        [$status, $isi] = $this->ambil('https://api.github.com/repos/' . Versi::REPO . '/releases/latest');
        if ($status === 404) {
            return null;
        }
        if ($status !== 200) {
            throw new RuntimeException($status === 403 || $status === 429 ? 'GitHub membatasi pemeriksaan untuk sementara. Coba lagi satu jam lagi.' : 'GitHub tidak bisa dihubungi. Periksa sambungan internet.');
        }

        return self::baca(json_decode($isi, true) ?: []);
    }

    /** Memilih paket dari jawaban GitHub. Rilis tanpa paket atau tanpa sidik SHA-256 ditolak. */
    public static function baca(array $rilis): array
    {
        $versi = ltrim((string) ($rilis['tag_name'] ?? ''), 'v');
        foreach ($rilis['assets'] ?? [] as $a) {
            if ($a['name'] === "ketan-{$versi}.zip" && preg_match('/^sha256:([0-9a-f]{64})$/', (string) ($a['digest'] ?? ''), $c)
                && str_starts_with($a['browser_download_url'], 'https://github.com/' . Versi::REPO . '/releases/download/')) {
                return ['versi' => $versi, 'tanggal' => (string) $rilis['published_at'], 'catatan' => trim((string) ($rilis['body'] ?? '')), 'url' => $a['browser_download_url'], 'sidik' => $c[1]];
            }
        }

        throw new RuntimeException('Rilis terbaru di GitHub belum lengkap. Coba lagi beberapa menit lagi.');
    }

    public function pasang(array $rilis): void
    {
        $kunci = $this->kunci();
        [$status, $isi] = $this->ambil($rilis['url'], 300);
        if ($status !== 200) {
            throw new RuntimeException('Paket pembaruan gagal diunduh. Coba lagi.');
        }
        if (! hash_equals($rilis['sidik'], hash('sha256', $isi))) {
            throw new RuntimeException('Paket yang terunduh tidak utuh, jadi tidak dipasang. Coba lagi.');
        }
        file_put_contents($this->kerja . 'paket.zip', $isi);
        unset($isi);
        $this->terapkan($this->kerja . 'paket.zip', $rilis['versi']);
        unlink($this->kerja . 'paket.zip');
        fclose($kunci);
    }

    /** Mengekstrak paket, memeriksanya, mencadangkan versi sekarang, lalu mengganti berkas. */
    public function terapkan(string $zip, string $versi): void
    {
        $baru    = $this->kerja . 'baru/';
        $cadang  = $this->kerja . 'cadangan/';
        $semua   = [...self::SAMAKAN, ...self::TIMPA];
        $this->hapus($baru);

        $z = new ZipArchive();
        if ($z->open($zip) !== true || ! $z->extractTo($baru)) {
            throw new RuntimeException('Paket pembaruan tidak bisa dibuka.');
        }
        $z->close();
        $sumber = $baru . 'ketan/';
        $isi    = @file_get_contents($sumber . 'app/Config/Versi.php') ?: '';
        if (! str_contains($isi, "VERSI = '{$versi}'") || ! is_file($sumber . 'vendor/autoload.php') || ! is_file($sumber . 'public/index.php')) {
            $this->hapus($baru);

            throw new RuntimeException('Isi paket pembaruan tidak lengkap, jadi tidak dipasang.');
        }

        $this->hapus($cadang);
        foreach ($semua as $f) {
            $this->salin($this->akar . $f, $cadang . $f);
        }

        try {
            $this->ganti($sumber, $semua);
        } catch (RuntimeException $e) {
            $this->ganti($cadang, $semua);

            throw new RuntimeException('Pembaruan gagal dan versi lama sudah dikembalikan. ' . $e->getMessage(), 0, $e);
        } finally {
            $this->hapus($baru);
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    private function ganti(string $sumber, array $semua): void
    {
        foreach ($semua as $f) {
            $this->salin($sumber . $f, $this->akar . $f);
        }
        foreach (self::SAMAKAN as $f) {
            foreach ($this->isi($this->akar . $f) as $jalur => $folder) {
                if (! file_exists($sumber . $f . '/' . $jalur)) {
                    $folder ? @rmdir($this->akar . $f . '/' . $jalur) : @unlink($this->akar . $f . '/' . $jalur);
                }
            }
        }
    }

    private function salin(string $dari, string $ke): void
    {
        if (is_file($dari)) {
            $this->salinBerkas($dari, $ke);

            return;
        }
        if (! is_dir($dari)) {
            return;
        }
        foreach ($this->isi($dari) as $jalur => $folder) {
            if (! $folder) {
                $this->salinBerkas("{$dari}/{$jalur}", "{$ke}/{$jalur}");
            }
        }
    }

    private function salinBerkas(string $dari, string $ke): void
    {
        if (! is_dir(dirname($ke)) && ! @mkdir(dirname($ke), 0755, true) && ! is_dir(dirname($ke))) {
            throw new RuntimeException('Folder ' . basename(dirname($ke)) . ' tidak bisa dibuat.');
        }
        if (! @copy($dari, $ke)) {
            throw new RuntimeException('Berkas ' . basename($ke) . ' tidak bisa ditulis.');
        }
    }

    /** @return array<string, bool> jalur relatif => apakah folder; isi folder disebut lebih dulu daripada foldernya */
    private function isi(string $folder): array
    {
        $hasil = [];
        if (is_dir($folder)) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($it as $b) {
                $hasil[str_replace('\\', '/', $it->getSubPathname())] = $b->isDir() && ! $b->isLink();
            }
        }

        return $hasil;
    }

    private function hapus(string $folder): void
    {
        foreach ($this->isi($folder) as $jalur => $f) {
            $f ? @rmdir($folder . $jalur) : @unlink($folder . $jalur);
        }
        @rmdir($folder);
    }

    /** @return resource */
    private function kunci()
    {
        if (! is_dir($this->kerja) && ! @mkdir($this->kerja, 0755, true)) {
            throw new RuntimeException('Folder writable tidak bisa ditulis.');
        }
        $k = fopen($this->kerja . 'kunci', 'c');
        if (! $k || ! flock($k, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Pembaruan lain sedang berjalan. Tunggu sebentar.');
        }

        return $k;
    }

    /** @return array{int, string} kode HTTP dan isinya; kode 0 berarti tidak tersambung */
    private function ambil(string $url, int $batas = 15): array
    {
        $ca = CaBundle::getSystemCaRootBundlePath();
        if (function_exists('curl_init')) {
            $c = curl_init($url);
            curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => $batas, CURLOPT_USERAGENT => 'KETAN', is_dir($ca) ? CURLOPT_CAPATH : CURLOPT_CAINFO => $ca]);
            $isi = curl_exec($c);

            return [(int) curl_getinfo($c, CURLINFO_RESPONSE_CODE), (string) $isi];
        }
        $isi = @file_get_contents($url, false, stream_context_create([
            'http' => ['user_agent' => 'KETAN', 'timeout' => $batas, 'ignore_errors' => true, 'follow_location' => 1, 'max_redirects' => 5],
            'ssl'  => ['verify_peer' => true, 'verify_peer_name' => true, is_dir($ca) ? 'capath' : 'cafile' => $ca],
        ]));
        $status = 0;
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('#^HTTP/\S+ (\d{3})#', $h, $m)) {
                $status = (int) $m[1];
            }
        }

        return [$isi === false ? 0 : $status, (string) $isi];
    }
}
