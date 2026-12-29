<?php

use App\Libraries\Pembaru;
use CodeIgniter\Test\CIUnitTestCase;

/** Menguji penggantian berkas di folder sementara, bukan di aplikasi yang sedang diuji. */
final class PembaruTest extends CIUnitTestCase
{
    private string $akar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->akar = sys_get_temp_dir() . '/ketan-uji-' . bin2hex(random_bytes(4)) . '/';
        $this->tulis($this->akar, ['app/Config/Versi.php' => "VERSI = '1.0.0'", 'app/Lama/Usang.php' => 'usang', 'vendor/autoload.php' => 'v1', 'public/index.php' => 'v1', 'public/milik-saya.txt' => 'tetap', '.env' => 'rahasia', '.htaccess' => 'khusus', 'writable/session/a' => 'sesi']);
    }

    private function tulis(string $di, array $berkas): void
    {
        foreach ($berkas as $j => $isi) {
            is_dir(dirname($di . $j)) || mkdir(dirname($di . $j), 0755, true);
            file_put_contents($di . $j, $isi);
        }
    }

    private function paket(array $berkas): string
    {
        $z = new ZipArchive();
        $f = $this->akar . 'writable/paket.zip';
        $z->open($f, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($berkas as $j => $isi) {
            $z->addFromString('ketan/' . $j, $isi);
        }
        $z->close();

        return $f;
    }

    private const BARU = ['app/Config/Versi.php' => "VERSI = '1.2.0'", 'app/Baru/Fitur.php' => 'baru', 'vendor/autoload.php' => 'v2', 'public/index.php' => 'v2', '.env' => 'jahat', '.htaccess' => 'bawaan', 'writable/session/a' => 'jahat'];

    private function baca(string $j): ?string
    {
        return is_file($this->akar . $j) ? file_get_contents($this->akar . $j) : null;
    }

    public function testMenggantiKodeTanpaMenyentuhDataDanPengaturan(): void
    {
        (new Pembaru($this->akar, $this->akar . 'writable/pembaruan'))->terapkan($this->paket(self::BARU), '1.2.0');
        $this->assertSame("VERSI = '1.2.0'", $this->baca('app/Config/Versi.php'));
        $this->assertSame('baru', $this->baca('app/Baru/Fitur.php'));
        $this->assertSame('v2', $this->baca('vendor/autoload.php'));
        $this->assertNull($this->baca('app/Lama/Usang.php'));
        $this->assertDirectoryDoesNotExist($this->akar . 'app/Lama');
        foreach (['.env' => 'rahasia', '.htaccess' => 'khusus', 'writable/session/a' => 'sesi', 'public/milik-saya.txt' => 'tetap', 'writable/pembaruan/cadangan/app/Lama/Usang.php' => 'usang'] as $j => $isi) {
            $this->assertSame($isi, $this->baca($j), $j);
        }
    }

    public function testPaketSalahDitolakSebelumMengubahApaPun(): void
    {
        foreach ([[['vendor/autoload.php' => null], '1.2.0'], [[], '1.3.0']] as [$ubah, $versi]) {
            try {
                (new Pembaru($this->akar, $this->akar . 'writable/pembaruan'))->terapkan($this->paket(array_filter($ubah + self::BARU, 'is_string')), $versi);
                $this->fail('Paket seharusnya ditolak');
            } catch (RuntimeException) {
                $this->assertSame('v1', $this->baca('public/index.php'));
            }
        }
    }

    public function testGagalDiTengahMengembalikanVersiLama(): void
    {
        // Folder bernama sama dengan berkas baru membuat penyalinan gagal, juga saat uji dijalankan sebagai root.
        mkdir($this->akar . 'public/zz.txt');
        try {
            (new Pembaru($this->akar, $this->akar . 'writable/pembaruan'))->terapkan($this->paket(self::BARU + ['public/zz.txt' => 'x']), '1.2.0');
            $this->fail('Seharusnya gagal');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('versi lama sudah dikembalikan', $e->getMessage());
        }
        $this->assertSame("VERSI = '1.0.0'", $this->baca('app/Config/Versi.php'));
        $this->assertSame('usang', $this->baca('app/Lama/Usang.php'));
        $this->assertNull($this->baca('app/Baru/Fitur.php'));
        $this->assertSame('v1', $this->baca('vendor/autoload.php'));
    }

    public function testAlamatYangTidakTersambungTidakMembuatGalat(): void
    {
        $ambil = new ReflectionMethod(Pembaru::class, 'ambil');
        $this->assertSame(0, $ambil->invoke(new Pembaru($this->akar, $this->akar . 'writable/pembaruan'), 'https://127.0.0.1:1/', 3)[0]);
    }

    public function testMembacaRilisGithub(): void
    {
        $r = ['tag_name' => 'v1.2.0', 'published_at' => '2026-12-29T00:00:00Z', 'body' => 'Isi', 'assets' => [['name' => 'ketan-1.2.0.zip', 'digest' => 'sha256:' . str_repeat('a', 64), 'browser_download_url' => 'https://github.com/akfahaci/ketan/releases/download/v1.2.0/ketan-1.2.0.zip']]];
        $this->assertSame('1.2.0', Pembaru::baca($r)['versi']);
        foreach (['digest' => null, 'name' => 'lain.zip', 'browser_download_url' => 'https://contoh.id/ketan-1.2.0.zip'] as $k => $v) {
            $x                    = $r;
            $x['assets'][0][$k] = $v;
            try {
                Pembaru::baca($x);
                $this->fail("Rilis dengan {$k} salah seharusnya ditolak");
            } catch (RuntimeException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
