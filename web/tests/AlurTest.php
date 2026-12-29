<?php

use App\Filters\MasukFilter;
use App\Libraries\Foto;
use App\Libraries\Laporan;
use App\Libraries\Pagu;
use App\Models\KasModel;
use App\Models\MusimModel;
use App\Models\PenggunaModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;

/** Menguji aturan data dan hak akses lewat permintaan HTTP ke basis data MySQL sungguhan. */
final class AlurTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $refresh   = true;
    protected $namespace = 'App';
    private array $akun  = [];

    protected function setUp(): void
    {
        parent::setUp();
        config('Filters')->globals['before']               = [];
        helper('ketan');
        $_SESSION = [];
        $this->petaniA = $this->isi('petani', ['nama' => 'Ani', 'jenis_kelamin' => 'Perempuan', 'desa' => 'D', 'kecamatan' => 'K', 'kabupaten' => 'B']);
        $this->petaniB = $this->isi('petani', ['nama' => 'Budi', 'jenis_kelamin' => 'Laki-laki', 'desa' => 'D', 'kecamatan' => 'K', 'kabupaten' => 'B']);
        $this->lahanA  = $this->isi('lahan', ['petani_id' => $this->petaniA, 'nama' => 'Kulon', 'luas_ha' => 0.75, 'jenis' => 'Tegalan', 'kepemilikan' => 'Sewa', 'desa' => 'D', 'kecamatan' => 'K']);
        $this->lahanB  = $this->isi('lahan', ['petani_id' => $this->petaniB, 'nama' => 'Wetan', 'luas_ha' => 1, 'jenis' => 'Tegalan', 'kepemilikan' => 'Sewa', 'desa' => 'D', 'kecamatan' => 'K']);
        foreach (['admin' => null, 'petugas' => null, 'petani' => $this->petaniA] as $peran => $p) {
            $id = $this->isi('pengguna', ['nama' => $peran, 'email' => "{$peran}@contoh.id", 'sandi' => password_hash('rahasia-123', PASSWORD_BCRYPT, ['cost' => 4]), 'peran' => $peran, 'petani_id' => $p]);
            $this->akun[$peran] = ['saya' => MasukFilter::ringkas(model(PenggunaModel::class)->find($id))];
        }
    }

    private int $petaniA;
    private int $petaniB;
    private int $lahanA;
    private int $lahanB;

    private function isi(string $tabel, array $d): int
    {
        $this->db->table($tabel)->insert($d);

        return (int) $this->db->insertID();
    }

    private function kirim(string $peran, string $url, array $data = []): TestResponse
    {
        return $this->withSession($this->akun[$peran])->post($url, $data);
    }

    private function buka(string $peran, string $url): TestResponse
    {
        return $this->withSession($this->akun[$peran])->get($url);
    }

    private function musim(int $lahan, int $petani, array $rencana = []): int
    {
        $id = $this->isi('musim', ['lahan_id' => $lahan, 'petani_id' => $petani, 'komoditas_id' => 1, 'tanggal_mulai' => date('Y-m-d', strtotime('-60 days'))]);
        model(MusimModel::class)->simpanRencana($id, $rencana);

        return $id;
    }

    private function kas(int $jumlah): void
    {
        $this->isi('kas_modal', ['tanggal' => '2026-01-01', 'jenis' => 'Modal masuk', 'jumlah' => $jumlah]);
    }

    private function modal(array $d = []): int
    {
        return $this->isi('pemodalan', $d + ['petani_id' => $this->petaniA, 'sumber_id' => 1, 'skema' => 'Pinjaman', 'tujuan' => 'Benih', 'jumlah_diajukan' => 1_000_000, 'persen' => 6, 'tenor_bulan' => 6, 'tanggal_pengajuan' => '2026-01-01', 'status' => 'Diajukan']);
    }

    private function statusModal(int $id): string
    {
        return $this->db->table('pemodalan')->where('id', $id)->get()->getRow('status');
    }

    public function testBacaAngka(): void
    {
        foreach (['1.500.000' => '1500000', '0,75' => '0.75', '0.75' => '0.75', '1.250,5' => '1250.5', '12.5' => '12.5', '4050' => '4050', 'Rp 6.700' => '6700', '' => null, 'abc' => 'abc', '1,2,3' => '1,2,3'] as $tulis => $harap) {
            $this->assertSame($harap, bacaAngka((string) $tulis), (string) $tulis);
        }
        $this->assertSame(['Selamat malam', 'Selamat pagi', 'Selamat siang', 'Selamat sore', 'Selamat malam'], array_map('salam', [3, 4, 11, 15, 18]));
        $this->assertSame('Selasa, 29 Des 2026', hariTanggal('2026-12-29'));
        $this->assertSame('2027-02-28', tambahBulan('2027-01-31', 1));
        $this->assertSame('2028-01-31', tambahBulan('2027-01-31', 12));
    }

    public function testHarusMasuk(): void
    {
        foreach (['/', 'petani', 'lahan', 'panen', 'pemodalan', 'biaya', 'kegiatan', 'laporan/laba-rugi', 'pengguna', 'petani/cari'] as $u) {
            $this->withSession([])->get($u)->assertRedirectTo('masuk');
        }
    }

    public function testMasuk(): void
    {
        $this->withSession([])->post('masuk', ['email' => 'admin@contoh.id', 'sandi' => 'salah'])->assertSessionMissing('saya');
        $this->withSession([])->post('masuk', ['email' => 'ADMIN@contoh.id', 'sandi' => 'rahasia-123'])->assertSessionHas('saya');
        $this->db->table('pengguna')->where('peran', 'petugas')->update(['aktif' => 0]);
        $this->buka('petugas', 'petani')->assertRedirectTo('masuk');
    }

    public function testGantiSandiMengakhiriSesiLama(): void
    {
        $this->kirim('petugas', 'akun', ['sandi_lama' => 'rahasia-123', 'sandi' => 'sandi-baru-1', 'sandi_ulang' => 'sandi-baru-1']);
        $this->buka('petugas', 'petani')->assertRedirectTo('masuk');
    }

    public function testPeranDibatasi(): void
    {
        $this->buka('petani', 'petani')->assertRedirectTo('/');
        $this->buka('petani', 'petani/cari')->assertRedirectTo('/');
        $this->buka('petugas', 'pengguna')->assertRedirectTo('/');
        $this->buka('petugas', 'pembaruan')->assertRedirectTo('/');
        $this->buka('petani', 'laporan/petani')->assertRedirectTo('/');
        $this->kirim('petugas', 'pembaruan')->assertRedirectTo('/');
        $id = $this->modal();
        $this->kirim('petugas', "pemodalan/{$id}/putusan", ['putusan' => 'setuju', 'jumlah_disetujui' => '1000000', 'tenor_bulan' => '6']);
        $this->kirim('petani', "pemodalan/{$id}/angsuran", ['jumlah' => '1000', 'tanggal' => '2026-02-01', 'cara' => 'Tunai']);
        $this->assertSame('Diajukan', $this->statusModal($id));
        $this->assertSame(0, $this->db->table('angsuran')->countAllResults());
        $this->kirim('petugas', "lahan/{$this->lahanA}/hapus");
        $this->seeInDatabase('lahan', ['id' => $this->lahanA]);
    }

    public function testPetaniHanyaMelihatDatanya(): void
    {
        $this->buka('petani', "petani/{$this->petaniA}")->assertOK();
        $isi = $this->buka('petani', 'lahan');
        $isi->assertSee('Kulon');
        $isi->assertDontSee('Wetan');
        $isi = $this->buka('petani', 'lahan/cari?q=Wetan&petani_id=' . $this->petaniB);
        $this->assertSame('[]', trim($isi->getJSON()));
        $modalB = $this->modal(['petani_id' => $this->petaniB]);
        foreach (["petani/{$this->petaniB}", "lahan/{$this->lahanB}", "pemodalan/{$modalB}"] as $u) {
            try {
                $this->buka('petani', $u);
                $this->fail("{$u} seharusnya tidak bisa dibuka");
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testPetaniTidakBisaMenulisUntukOrangLain(): void
    {
        $this->kirim('petani', 'panen/simpan', ['lahan_id' => $this->lahanB, 'komoditas_id' => 1, 'tanggal_panen' => '2026-05-01', 'luas_panen_ha' => '0,5', 'jumlah_kg' => '100']);
        $this->assertSame(0, $this->db->table('panen')->countAllResults());
        $ajukan = ['petani_id' => $this->petaniB, 'sumber_id' => 1, 'skema' => 'Pinjaman', 'modal_3' => '1.000.000', 'tenor_bulan' => '6', 'persen' => '9', 'status' => 'Dicairkan'];
        $this->kirim('petani', 'pemodalan/simpan', $ajukan)->assertRedirectTo('pemodalan/tambah');
        foreach ([[$this->lahanB, $this->petaniB], [$this->lahanA, $this->petaniA]] as [$l, $p]) {
            $m = $this->musim($l, $p, [3 => 1_000_000]);
            $this->kirim('petani', 'pemodalan/simpan', ['musim_id' => $m] + $ajukan);
        }
        $this->seeInDatabase('pemodalan', ['petani_id' => $this->petaniA, 'musim_id' => $m, 'status' => 'Diajukan', 'jumlah_diajukan' => 1000000, 'persen' => 0]);
        $this->dontSeeInDatabase('pemodalan', ['petani_id' => $this->petaniB]);
    }

    public function testValidasiPetani(): void
    {
        $d = ['nama' => 'Citra', 'nik' => '3201010101010001', 'jenis_kelamin' => 'Perempuan', 'desa' => 'D', 'kecamatan' => 'K', 'kabupaten' => 'B', 'status' => 'Aktif'];
        $this->kirim('petugas', 'petani/simpan', $d);
        $id = $this->db->table('petani')->where('nama', 'Citra')->get()->getRow('id');
        $this->kirim('petugas', 'petani/simpan', ['nama' => 'Kembar'] + $d)->assertSessionHas('salah');
        $this->dontSeeInDatabase('petani', ['nama' => 'Kembar']);
        $this->kirim('petugas', 'petani/simpan', ['id' => $id, 'nama' => 'Citra Dewi'] + $d);
        $this->seeInDatabase('petani', ['id' => $id, 'nama' => 'Citra Dewi']);
        $this->kirim('petugas', 'petani/simpan', ['nama' => 'Tanpa NIK', 'nik' => ''] + $d);
        $this->kirim('petugas', 'petani/simpan', ['nama' => 'Tanpa NIK 2', 'nik' => ''] + $d);
        $this->seeInDatabase('petani', ['nama' => 'Tanpa NIK 2', 'nik' => null]);
    }

    public function testPanen(): void
    {
        $d = ['lahan_id' => $this->lahanA, 'komoditas_id' => 1, 'tanggal_tanam' => '2026-01-10', 'tanggal_panen' => '2026-05-01', 'luas_panen_ha' => '0,75', 'jumlah_kg' => '4.050', 'harga_per_kg' => '6.700'];
        foreach ([['luas_panen_ha' => '2'], ['tanggal_tanam' => '2026-06-01'], ['tanggal_panen' => date('Y-m-d', strtotime('+2 days'))], ['jumlah_kg' => '-5'], ['jumlah_kg' => 'banyak']] as $ubah) {
            $this->kirim('petugas', 'panen/simpan', $ubah + $d)->assertSessionHas('salah');
        }
        $this->assertSame(0, $this->db->table('panen')->countAllResults());
        $this->kirim('petani', 'panen/simpan', $d);
        $this->seeInDatabase('panen', ['petani_id' => $this->petaniA, 'jumlah_kg' => 4050, 'nilai' => 27135000]);
        $this->kirim('admin', "lahan/{$this->lahanA}/hapus");
        $this->seeInDatabase('lahan', ['id' => $this->lahanA]);
    }

    public function testAlurPinjamanSampaiLunas(): void
    {
        $this->kas(5_000_000);
        $id = $this->modal();
        $this->kirim('admin', "pemodalan/{$id}/cairkan", ['tanggal_cair' => '2026-01-31']);
        $this->assertSame('Diajukan', $this->statusModal($id));
        $this->kirim('admin', "pemodalan/{$id}/putusan", ['putusan' => 'setuju', 'jumlah_disetujui' => '800.000', 'persen' => '6', 'tenor_bulan' => '1']);
        $this->kirim('admin', "pemodalan/{$id}/cairkan", ['tanggal_cair' => 'kapan']);
        $this->assertSame('Disetujui', $this->statusModal($id));
        $this->kirim('admin', "pemodalan/{$id}/cairkan", ['tanggal_cair' => '2026-01-31']);
        $this->seeInDatabase('pemodalan', ['id' => $id, 'status' => 'Dicairkan', 'kewajiban' => 848000, 'jatuh_tempo' => '2026-02-28']);

        $bayar = ['tanggal' => '2026-02-10', 'cara' => 'Tunai'];
        $this->kirim('petugas', "pemodalan/{$id}/angsuran", ['jumlah' => '848.001'] + $bayar)->assertSessionHas('salah');
        $this->kirim('petugas', "pemodalan/{$id}/angsuran", ['jumlah' => '100.000', 'tanggal' => '2026-01-01'] + $bayar)->assertSessionHas('salah');
        $this->kirim('petugas', "pemodalan/{$id}/angsuran", ['jumlah' => '48.000'] + $bayar);
        $this->assertSame('Dicairkan', $this->statusModal($id));
        $this->kirim('petugas', "pemodalan/{$id}/angsuran", ['jumlah' => '800.000'] + $bayar);
        $this->assertSame('Lunas', $this->statusModal($id));
        $this->kirim('petugas', "pemodalan/{$id}/angsuran", ['jumlah' => '1.000'] + $bayar);
        $this->assertSame(2, $this->db->table('angsuran')->countAllResults());

        $a = $this->db->table('angsuran')->where('jumlah', 48000)->get()->getRow('id');
        $this->kirim('admin', "angsuran/{$a}/hapus");
        $this->assertSame('Dicairkan', $this->statusModal($id));
        $this->kirim('admin', "pemodalan/{$id}/hapus");
        $this->seeInDatabase('pemodalan', ['id' => $id]);
    }

    public function testHibahTanpaKewajiban(): void
    {
        $this->kas(5_000_000);
        $id = $this->modal(['skema' => 'Hibah', 'persen' => 0]);
        $this->kirim('admin', "pemodalan/{$id}/putusan", ['putusan' => 'setuju', 'jumlah_disetujui' => '500000', 'persen' => '9', 'tenor_bulan' => '6']);
        $this->kirim('admin', "pemodalan/{$id}/cairkan", ['tanggal_cair' => '2026-01-31']);
        $this->seeInDatabase('pemodalan', ['id' => $id, 'persen' => 0, 'kewajiban' => null]);
        $this->kirim('petugas', "pemodalan/{$id}/angsuran", ['jumlah' => '1000', 'tanggal' => '2026-02-01', 'cara' => 'Tunai']);
        $this->assertSame(0, $this->db->table('angsuran')->countAllResults());
        $this->kirim('admin', "pemodalan/{$id}/selesai");
        $this->assertSame('Lunas', $this->statusModal($id));
    }

    public function testPetaHanyaBerisiLahanYangBolehDilihat(): void
    {
        $this->db->table('lahan')->update(['latitude' => -7.5, 'longitude' => 110.5]);
        $this->isi('lahan', ['petani_id' => $this->petaniA, 'nama' => 'Tanpa titik', 'luas_ha' => 1, 'jenis' => 'Tegalan', 'kepemilikan' => 'Sewa', 'desa' => 'D', 'kecamatan' => 'K']);
        $this->assertSame(['Kulon', 'Wetan'], array_column(json_decode($this->buka('petugas', 'peta/data')->getJSON(), true), 'nama'));
        $this->assertSame(['Kulon'], array_column(json_decode($this->buka('petani', 'peta/data')->getJSON(), true), 'nama'));
        $isi = $this->buka('petugas', 'lahan?titik=belum');
        $isi->assertSee('Tanpa titik');
        $isi->assertDontSee('Wetan');
    }

    public function testAngkaLaporan(): void
    {
        $this->isi('lahan', ['petani_id' => $this->petaniA, 'nama' => 'Kidul', 'luas_ha' => 0.5, 'jenis' => 'Kebun', 'kepemilikan' => 'Sewa', 'desa' => 'E', 'kecamatan' => 'K']);
        $p = Laporan::susun('petani', 'desa', '', '');
        $this->assertCount(1, $p['baris']);
        $this->assertEquals(['petani' => 2, 'laki' => 1, 'perempuan' => 1, 'aktif' => 2, 'lahan' => 3, 'luas' => 2.25], $p['total']);
        $l = Laporan::susun('lahan', 'desa', '', '');
        $this->assertSame(['D, K', 'E, K'], array_column($l['baris'], 'label'));
        $this->assertSame(2, $l['total']['petani']);

        foreach ([[$this->lahanA, $this->petaniA, '2026-01-31', 0.5, 2000, 5000], [$this->lahanB, $this->petaniB, '2026-02-01', 1, 7000, 6000], [$this->lahanB, $this->petaniB, '2025-12-31', 1, 9999, 1]] as [$lahan, $petani, $tgl, $luas, $kg, $harga]) {
            $this->isi('panen', ['lahan_id' => $lahan, 'petani_id' => $petani, 'komoditas_id' => 1, 'tanggal_panen' => $tgl, 'luas_panen_ha' => $luas, 'jumlah_kg' => $kg, 'harga_per_kg' => $harga]);
        }
        $h = Laporan::susun('produksi', 'bulan', '2026-01-01', '2026-02-01');
        $this->assertSame(['Jan 2026', 'Feb 2026'], array_column($h['baris'], 'label'));
        $this->assertEqualsWithDelta(['panen' => 2, 'luas' => 1.5, 'ton' => 9, 'produktivitas' => 6, 'nilai' => 52000000], $h['total'], 0.0001);

        $cair = ['status' => 'Dicairkan', 'jumlah_disetujui' => 1_000_000, 'jumlah_cair' => 1_000_000, 'tanggal_cair' => '2026-01-02', 'jatuh_tempo' => '2026-07-02'];
        $a    = $this->modal($cair);
        foreach ([60_000, 200_000] as $n) {
            $this->isi('angsuran', ['pemodalan_id' => $a, 'tanggal' => '2026-02-01', 'jumlah' => $n, 'cara' => 'Tunai']);
        }
        $this->modal(['skema' => 'Hibah'] + $cair);
        $this->modal(['skema' => 'Bagi hasil'] + $cair);
        $this->modal();
        $this->modal(['tanggal_pengajuan' => '2025-06-01']);
        $m = Laporan::susun('pemodalan', 'skema', '2026-01-01', '2026-12-31')['total'];
        $this->assertEquals(['pengajuan' => 4, 'diajukan' => 4_000_000, 'dicairkan' => 3_000_000, 'terbayar' => 260_000, 'sisa' => 800_000, 'lewat' => 2], $m);
    }

    public function testLabaRugi(): void
    {
        $g = $this->isi('kelompok_tani', ['nama' => 'Makmur']);
        $this->db->table('petani')->where('id', $this->petaniA)->update(['kelompok_id' => $g]);
        $d = ['lahan_id' => $this->lahanA, 'komoditas_id' => 1, 'tanggal' => '2026-03-01', 'jenis' => 'Pupuk', 'jumlah' => '1.500.000'];
        foreach ([['jumlah' => '0'], ['jumlah' => 'banyak'], ['jenis' => 'Rokok'], ['tanggal' => date('Y-m-d', strtotime('+2 days'))]] as $ubah) {
            $this->kirim('petugas', 'biaya/simpan', $ubah + $d)->assertSessionHas('salah');
        }
        $this->kirim('petani', 'biaya/simpan', ['lahan_id' => $this->lahanB] + $d)->assertSessionHas('salah');
        $this->assertSame(0, $this->db->table('biaya')->countAllResults());
        $this->kirim('petani', 'biaya/simpan', $d);
        $this->kirim('petugas', 'biaya/simpan', ['jenis' => 'Benih', 'jumlah' => '500000', 'komoditas_id' => ''] + $d);
        $this->kirim('petugas', 'biaya/simpan', ['lahan_id' => $this->lahanB, 'jumlah' => '900.000'] + $d);
        $this->kirim('petugas', 'biaya/simpan', ['tanggal' => '2025-12-31'] + $d);
        $this->seeInDatabase('biaya', ['petani_id' => $this->petaniA, 'jumlah' => 1500000]);
        foreach ([[$this->lahanA, $this->petaniA, 1000, 6000], [$this->lahanB, $this->petaniB, 100, 5000], [$this->lahanB, $this->petaniB, 100, null]] as [$l, $p, $kg, $harga]) {
            $this->isi('panen', ['lahan_id' => $l, 'petani_id' => $p, 'komoditas_id' => 1, 'tanggal_panen' => '2026-06-01', 'luas_panen_ha' => 0.5, 'jumlah_kg' => $kg, 'harga_per_kg' => $harga]);
        }

        $r = Laporan::susun('laba-rugi', 'petani', '2026-01-01', '2026-12-31');
        $this->assertEqualsWithDelta(['pendapatan' => 6_500_000, 'biaya' => 2_900_000, 'laba' => 3_600_000, 'rasio' => 6.5 / 2.9], $r['total'], 0.0001);
        $this->assertEquals(['Ani (D)' => 4_000_000, 'Budi (D)' => -400_000], array_column($r['baris'], 'laba', 'label'));
        $this->assertEquals(['Makmur' => 4_000_000, 'Tidak tergabung' => -400_000], array_column(Laporan::susun('laba-rugi', 'kelompok', '2026-01-01', '2026-12-31')['baris'], 'laba', 'label'));
        $this->assertEquals(4_000_000, Laporan::susun('laba-rugi', 'lahan', '2026-01-01', '2026-12-31', ['kelompok_id' => $g])['total']['laba']);
        $this->assertEquals(['pendapatan' => ['Padi' => 500_000], 'biaya' => ['Pupuk' => 900_000], 'tanpaHarga' => 1], Laporan::rincianLaba('2026-01-01', '2026-12-31', ['petani_id' => $this->petaniB]));

        foreach (["petani/{$this->petaniB}" => 'petani_id=' . $this->petaniB, 'acuan/kelompok' => 'kelompok_id=' . $g] as $u => $saringan) {
            $this->assertMatchesRegularExpression('/laba-rugi\?grup=[a-z]+(&|&amp;|&#x26;)' . preg_quote($saringan, '/') . '"/', html_entity_decode($this->buka('petugas', $u)->getBody()));
        }

        // Akun petani hanya melihat angkanya sendiri, walau meminta milik orang lain.
        $isi = $this->buka('petani', "laporan/laba-rugi?grup=petani&dari=2026-01-01&sampai=2026-12-31&petani_id={$this->petaniB}");
        $isi->assertSee('Rp4.000.000');
        $isi->assertDontSee('900.000');
        $this->buka('petugas', "laporan/laba-rugi?dari=2026-01-01&sampai=2026-12-31&petani_id={$this->petaniB}")->assertSee('-Rp400.000');
    }

    public function testKegiatan(): void
    {
        $g = $this->isi('kelompok_tani', ['nama' => 'Makmur']);
        $h = $this->isi('kelompok_tani', ['nama' => 'Jaya']);
        $this->db->table('petani')->where('id', $this->petaniA)->update(['kelompok_id' => $g]);
        $d = ['judul' => 'Tanam', 'jenis' => 'Tanam', 'tanggal' => '2026-03-01'];
        $this->kirim('petugas', 'kegiatan/simpan', $d)->assertSessionHas('salah');
        $this->kirim('petugas', 'kegiatan/simpan', ['petani_id' => $this->petaniA, 'kelompok_id' => $g] + $d)->assertSessionHas('salah');
        $this->kirim('petugas', 'kegiatan/simpan', ['petani_id' => $this->petaniA, 'lahan_id' => $this->lahanB] + $d)->assertSessionHas('salah');
        $this->assertSame(0, $this->db->table('kegiatan')->countAllResults());
        $this->kirim('petani', 'kegiatan/simpan', ['petani_id' => $this->petaniB, 'judul' => 'Punya Ani'] + $d);
        $this->seeInDatabase('kegiatan', ['petani_id' => $this->petaniA, 'judul' => 'Punya Ani']);
        $this->kirim('petugas', 'kegiatan/simpan', ['petani_id' => $this->petaniB, 'judul' => 'Punya Budi'] + $d);
        $this->kirim('petugas', 'kegiatan/simpan', ['kelompok_id' => $g, 'judul' => 'Rapat Makmur'] + $d);
        $this->kirim('petugas', 'kegiatan/simpan', ['kelompok_id' => $h, 'judul' => 'Rapat Jaya'] + $d);

        foreach ([['petani', 'kegiatan'], ['petugas', "kegiatan?kelompok_id={$g}"]] as [$peran, $u]) {
            $isi = $this->buka($peran, $u);
            $isi->assertSee('Punya Ani');
            $isi->assertSee('Rapat Makmur');
            $isi->assertDontSee('Punya Budi');
            $isi->assertDontSee('Rapat Jaya');
        }

        $budi  = (int) $this->db->table('kegiatan')->where('judul', 'Punya Budi')->get()->getRow('id');
        $jpg   = WRITEPATH . 'cache/uji.jpg';
        file_put_contents($jpg, base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='));
        $this->assertNull(Foto::masalah($jpg));
        $this->assertNotNull(Foto::masalah(__FILE__));
        Foto::simpan($jpg, 'kegiatan', $budi);
        $foto = Foto::milik('kegiatan', $budi)[0];

        // Foto di catatan panen dan biaya ikut tampil di Kegiatan tani, tanpa foto tidak.
        $panen = $this->isi('panen', ['lahan_id' => $this->lahanA, 'petani_id' => $this->petaniA, 'komoditas_id' => 1, 'tanggal_panen' => '2026-06-01', 'luas_panen_ha' => 0.5, 'jumlah_kg' => 100]);
        $biaya = $this->isi('biaya', ['lahan_id' => $this->lahanB, 'petani_id' => $this->petaniB, 'tanggal' => '2026-06-01', 'jenis' => 'Pupuk', 'jumlah' => 1000]);
        $this->buka('petugas', 'kegiatan')->assertDontSee('Panen padi');
        Foto::simpan($jpg, 'panen', $panen);
        Foto::simpan($jpg, 'biaya', $biaya);
        unlink($jpg);
        $this->buka('petugas', 'kegiatan?jenis=Panen')->assertSee('Panen padi');
        $this->buka('petugas', "kegiatan?jenis=Pemupukan&lahan_id={$this->lahanB}")->assertSee('Biaya pupuk');
        $isi = $this->buka('petani', 'kegiatan');
        $isi->assertSee('Panen padi');
        $isi->assertDontSee('Biaya pupuk');
        $this->buka('petani', "panen/{$panen}")->assertSee('Simpan foto');
        $this->buka('petani', 'foto/' . Foto::milik('panen', $panen)[0]['id'])->assertOK();
        $fotoBiaya = Foto::milik('biaya', $biaya)[0];
        $this->assertFileExists(Foto::jalur($foto['berkas']));
        $this->assertStringContainsString('image/jpeg', $this->buka('petugas', "foto/{$foto['id']}")->response()->getHeaderLine('Content-Type'));
        $pdf = $this->buka('petugas', "kegiatan?unduh=pdf&petani_id={$this->petaniB}")->response();
        $this->assertStringContainsString('application/pdf', $pdf->getHeaderLine('Content-Type'));
        foreach (["kegiatan/{$budi}", "foto/{$foto['id']}", "biaya/{$biaya}", "foto/{$fotoBiaya['id']}"] as $u) {
            try {
                $this->buka('petani', $u);
                $this->fail("{$u} seharusnya tidak bisa dibuka");
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->kirim('petugas', "kegiatan/{$budi}/hapus");
        $this->seeInDatabase('kegiatan', ['id' => $budi]);
        $this->kirim('admin', "kegiatan/{$budi}/hapus");
        $this->dontSeeInDatabase('kegiatan_foto', ['id' => $foto['id']]);
        $this->assertFileDoesNotExist(Foto::jalur($foto['berkas']));
        $this->kirim('admin', "foto/{$fotoBiaya['id']}/hapus");
        $this->assertFileDoesNotExist(Foto::jalur($fotoBiaya['berkas']));
        $this->seeInDatabase('biaya', ['id' => $biaya]);
        $berkas = Foto::milik('panen', $panen)[0]['berkas'];
        $this->kirim('admin', "panen/{$panen}/hapus");
        $this->dontSeeInDatabase('panen', ['id' => $panen]);
        $this->assertFileDoesNotExist(Foto::jalur($berkas));
    }

    public function testSemuaLaporanBisaDibukaDanDiunduh(): void
    {
        $this->isi('panen', ['lahan_id' => $this->lahanA, 'petani_id' => $this->petaniA, 'komoditas_id' => 1, 'tanggal_panen' => date('Y-m-d'), 'luas_panen_ha' => 0.5, 'jumlah_kg' => 100]);
        $this->modal(['tanggal_pengajuan' => date('Y-m-d')]);
        foreach (Laporan::JENIS as $jenis => $l) {
            foreach (array_keys($l['grup']) as $g) {
                $this->buka('petugas', "laporan/{$jenis}?grup={$g}")->assertSee('Jumlah');
            }
            $pdf = $this->buka('petugas', "laporan/{$jenis}?unduh=pdf")->response();
            $this->assertStringContainsString('application/pdf', $pdf->getHeaderLine('Content-Type'));
        }
        $this->buka('petugas', 'laporan/produksi?grup=ngawur&dari=2026-02-31&sampai=x')->assertStatus(200);
    }

    public function testSemuaHalamanTerbuka(): void
    {
        $id = $this->modal(['status' => 'Dicairkan', 'jumlah_disetujui' => 1_000_000, 'jumlah_cair' => 1_000_000, 'tanggal_cair' => '2026-01-02', 'jatuh_tempo' => '2026-07-02']);
        foreach (['/', 'petani', 'petani/tambah', "petani/{$this->petaniA}", "petani/{$this->petaniA}/ubah", 'lahan', 'lahan/tambah', "lahan/{$this->lahanA}", 'panen', 'panen/tambah', 'pemodalan', 'pemodalan/tambah', "pemodalan/{$id}", 'pengguna', 'pengguna/tambah', 'riwayat', 'pembaruan', 'peta', 'laporan', 'musim', 'musim/tambah', "musim/tambah?lahan_id={$this->lahanA}", 'biaya', 'biaya/tambah', "biaya/tambah?lahan_id={$this->lahanA}", 'kegiatan', 'kegiatan/tambah', 'akun', 'kas', 'kas/tambah', 'acuan/kelompok', 'acuan/kelompok/tambah', 'acuan/komoditas/1/ubah', 'acuan/sumber-modal/tambah'] as $u) {
            $this->buka('admin', $u)->assertStatus(200);
        }
        $this->buka('admin', 'pemodalan?status=Lewat+jatuh+tempo')->assertSee('Ani');
    }

    public function testMusimTanam(): void
    {
        $hari = static fn (int $n) => date('Y-m-d', strtotime("{$n} days"));
        $d    = ['lahan_id' => $this->lahanA, 'komoditas_id' => 1, 'tanggal_mulai' => $hari(-100), 'rencana_tanam' => $hari(-80), 'rencana_panen' => $hari(20), 'target_kg' => '4.000', 'rencana_biaya' => '2.000.000'];
        $this->kirim('petani', 'musim/simpan', ['lahan_id' => $this->lahanB] + $d)->assertSessionHas('salah');
        $this->kirim('petugas', 'musim/simpan', ['rencana_panen' => $hari(-90)] + $d)->assertSessionHas('salah');
        $this->kirim('petugas', 'musim/simpan', ['tanggal_mulai' => $hari(3)] + $d)->assertSessionHas('salah');
        $this->assertSame(0, $this->db->table('musim')->countAllResults());
        $this->kirim('petani', 'musim/simpan', $d);
        $id    = (int) $this->db->table('musim')->get()->getRow('id');
        $tahap = fn () => (int) model(MusimModel::class, false)->daftar([])->find($id)['tahap'];
        $this->assertSame(1, $tahap());
        $this->kirim('petugas', 'musim/simpan', ['tanggal_mulai' => $hari(-10), 'rencana_tanam' => ''] + $d)->assertSessionHas('salah');
        $this->assertSame(1, $this->db->table('musim')->countAllResults());

        // Biaya tidak memajukan tahap, dan catatan di luar rentang atau di lahan lain tidak ikut.
        $kegiatan = fn (string $jenis, int $n, ?int $lahan = null, ?int $petani = null) => $this->isi('kegiatan', ['petani_id' => $petani ?? $this->petaniA, 'lahan_id' => $lahan ?? $this->lahanA, 'tanggal' => $hari($n), 'jenis' => $jenis, 'judul' => $jenis]);
        $this->isi('biaya', ['lahan_id' => $this->lahanA, 'petani_id' => $this->petaniA, 'tanggal' => $hari(-90), 'jenis' => 'Pupuk', 'jumlah' => 500_000]);
        $kegiatan('Panen', -101);
        $kegiatan('Panen', -50, $this->lahanB, $this->petaniB);
        $this->assertSame(1, $tahap());
        foreach ([['Olah tanah', -85, 2], ['Tanam', -80, 3], ['Penyuluhan', -70, 3], ['Penyiangan', -60, 4]] as [$j, $n, $t]) {
            $kegiatan($j, $n);
            $this->assertSame($t, $tahap(), $j);
        }
        $this->isi('panen', ['lahan_id' => $this->lahanA, 'petani_id' => $this->petaniA, 'komoditas_id' => 1, 'tanggal_panen' => $hari(-5), 'luas_panen_ha' => 0.5, 'jumlah_kg' => 3000, 'harga_per_kg' => 6000]);
        $this->assertSame(5, $tahap());
        $isi = model(MusimModel::class)->isi(['id' => $id]);
        $this->assertSame([1, 1, 2, 1, 1, 0], array_map('count', array_values($isi['tahap'])));
        $this->assertEquals([3000, 18_000_000, 500_000, $hari(-5)], [$isi['kg'], $isi['nilai'], $isi['biaya'], $isi['terakhir']]);

        $this->buka('petani', '/')->assertSee('1 musim tanam berjalan');
        $this->buka('petani', "musim/{$id}")->assertSee('Tahap 5 dari 6');
        $this->buka('petugas', 'musim?tahap=5')->assertSee('Kulon');
        $this->buka('petugas', 'musim?tahap=2')->assertDontSee('Kulon');
        $this->kirim('petani', "musim/{$id}/selesai", ['tanggal_selesai' => $hari(-6)])->assertSessionHas('salah');
        $this->kirim('petani', "musim/{$id}/selesai", ['tanggal_selesai' => $hari(-4)]);
        $this->assertSame(MusimModel::SELESAI, $tahap());
        $this->kirim('petani', 'musim/simpan', ['tanggal_mulai' => $hari(-4), 'rencana_tanam' => ''] + $d)->assertSessionHas('salah');
        $this->kirim('petani', 'musim/simpan', ['tanggal_mulai' => $hari(-3), 'rencana_tanam' => ''] + $d);
        $this->assertSame(2, $this->db->table('musim')->countAllResults());

        // Musim di lahan lain disusun dari catatan lama, tanpa mengubah catatannya.
        foreach ([-300, -170, -40] as $n) {
            $this->isi('panen', ['lahan_id' => $this->lahanB, 'petani_id' => $this->petaniB, 'komoditas_id' => 1, 'tanggal_tanam' => $hari($n - 100), 'tanggal_panen' => $hari($n), 'luas_panen_ha' => 0.5, 'jumlah_kg' => 100]);
        }
        $this->db->table('kegiatan')->where('petani_id', $this->petaniB)->delete();
        $this->kirim('petani', 'musim/susun');
        $this->assertSame(2, $this->db->table('musim')->countAllResults());
        $this->kirim('petugas', 'musim/susun');
        $this->seeInDatabase('musim', ['lahan_id' => $this->lahanB, 'tanggal_mulai' => $hari(-140), 'tanggal_selesai' => $hari(-40)]);
        $lain = (int) $this->db->table('musim')->where('lahan_id', $this->lahanB)->get()->getRow('id');
        $this->expectException(PageNotFoundException::class);
        $this->buka('petani', "musim/{$lain}");
    }

    public function testBiayaDanModalPerTahap(): void
    {
        $id = $this->musim($this->lahanA, $this->petaniA);
        $this->buka('petani', "pemodalan/tambah?musim_id={$id}")->assertRedirectTo("musim/{$id}/rencana");
        $this->kirim('petani', "musim/{$id}/rencana", ['rencana_2' => '1.500.000', 'rencana_3' => 'banyak'])->assertSessionHas('salah');
        $this->kirim('petani', "musim/{$id}/rencana", ['rencana_2' => '1.500.000', 'rencana_3' => '1.000.000', 'rencana_4' => '']);
        $this->seeInDatabase('musim', ['id' => $id, 'rencana_biaya' => 2_500_000]);
        $this->buka('petani', "musim/{$id}/rencana")->assertSee('Rencana biaya');
        $this->buka('petani', 'pemodalan/tambah')->assertSee('Kulon');
        $this->buka('petani', "pemodalan/tambah?musim_id={$id}")->assertSee('Rp1.500.000');

        // Biaya bertahap masuk ke tahapnya walau dicatat lebih awal, dan tidak memajukan musim.
        $biaya = ['lahan_id' => $this->lahanA, 'tanggal' => date('Y-m-d', strtotime('-50 days')), 'jenis' => 'Pupuk', 'musim' => $id];
        $this->kirim('petani', 'biaya/simpan', ['tahap' => '4', 'jumlah' => '300.000'] + $biaya)->assertRedirectTo("musim/{$id}");
        $this->kirim('petani', 'biaya/simpan', ['tahap' => '', 'jumlah' => '200.000'] + $biaya);
        $this->kirim('petani', 'biaya/simpan', ['tahap' => '9', 'jumlah' => '1'] + $biaya)->assertSessionHas('salah');
        $isi = model(MusimModel::class)->isi(['id' => $id])['biayaTahap'];
        $this->assertEquals([1 => 200_000, 0, 0, 300_000, 0, 0], $isi);

        $ajukan = ['musim_id' => $id, 'sumber_id' => 1, 'skema' => 'Pinjaman', 'tenor_bulan' => '6', 'persen' => '6', 'tanggal_pengajuan' => date('Y-m-d')];
        $this->kirim('petani', 'pemodalan/simpan', $ajukan)->assertSessionHas('salah');
        $this->kirim('petani', 'pemodalan/simpan', ['modal_2' => '1.500.001'] + $ajukan)->assertSessionHas('salah');
        $this->kirim('petani', 'pemodalan/simpan', ['modal_4' => '1'] + $ajukan)->assertSessionHas('salah');
        $this->assertSame(0, $this->db->table('pemodalan')->countAllResults());
        $this->kirim('petani', 'pemodalan/simpan', ['modal_2' => '1.500.000'] + $ajukan);
        $m1 = (int) $this->db->table('pemodalan')->get()->getRow('id');
        $this->seeInDatabase('pemodalan', ['id' => $m1, 'jumlah_diajukan' => 1_500_000, 'lahan_id' => $this->lahanA, 'petani_id' => $this->petaniA]);
        $this->buka('petani', "pemodalan/{$m1}")->assertSee('Olah tanah');
        $this->buka('petugas', "pemodalan/{$m1}/ubah")->assertSee('Rp1.500.000');
        $this->buka('petani', "musim/{$id}")->assertSee('Modal diajukan Rp1.500.000');
        $this->kirim('petani', "musim/{$id}/rencana", ['rencana_2' => '1.000.000'])->assertSessionHas('salah');
        $this->kirim('petani', 'pemodalan/simpan', ['modal_2' => '1'] + $ajukan)->assertSessionHas('salah');

        // Disetujui sebagian membuka sisanya untuk diajukan lagi, dan ditolak membuka semuanya.
        $this->kirim('petugas', 'pemodalan/simpan', ['id' => $m1, 'modal_2' => '1.200.000', 'modal_3' => '300.000'] + $ajukan);
        $this->kirim('admin', "pemodalan/{$m1}/putusan", ['putusan' => 'setuju', 'setuju_2' => '600.000', 'setuju_3' => '150.000', 'persen' => '6', 'tenor_bulan' => '6']);
        $this->seeInDatabase('pemodalan', ['id' => $m1, 'jumlah_disetujui' => 750_000, 'kewajiban' => 0]);
        $this->assertSame([1 => 0, 600_000, 150_000, 0, 0, 0], model(MusimModel::class)->diajukan($id));
        $this->db->table('pemodalan')->where('id', $m1)->update(['status' => 'Ditolak']);
        $this->assertSame(0, array_sum(model(MusimModel::class)->diajukan($id)));

        $this->kirim('admin', "musim/{$id}/hapus")->assertSessionHas('gagal');
        $this->kirim('petugas', 'musim/simpan', ['id' => $id, 'lahan_id' => $this->lahanB, 'komoditas_id' => 1, 'tanggal_mulai' => date('Y-m-d', strtotime('-60 days'))])->assertSessionHas('salah');
        $this->db->table('musim')->where('id', $id)->update(['tanggal_selesai' => date('Y-m-d')]);
        $this->kirim('petani', 'pemodalan/simpan', ['modal_3' => '1000'] + $ajukan)->assertRedirectTo('pemodalan/tambah');
        $this->assertSame(1, $this->db->table('pemodalan')->countAllResults());

        // Pengajuan lama tanpa musim tetap bisa dibuka dan diubah.
        $lama = $this->modal();
        $this->buka('petugas', "pemodalan/{$lama}")->assertSee('Benih');
        $this->kirim('petugas', 'pemodalan/simpan', ['id' => $lama, 'petani_id' => $this->petaniA, 'tujuan' => 'Pupuk', 'jumlah_diajukan' => '2.000.000'] + $ajukan);
        $this->seeInDatabase('pemodalan', ['id' => $lama, 'tujuan' => 'Pupuk', 'musim_id' => null]);
    }

    public function testPencairanBertahap(): void
    {
        $this->kas(10_000_000);
        $tgl   = date('Y-m-d', strtotime('-20 days'));
        $musim = $this->musim($this->lahanA, $this->petaniA, [2 => 1_000_000, 3 => 500_000, 4 => 300_000]);
        $buat  = function () use ($musim, $tgl): int {
            $id = $this->modal(['musim_id' => $musim, 'lahan_id' => $this->lahanA, 'jumlah_diajukan' => 1_800_000, 'tanggal_pengajuan' => $tgl]);
            foreach ([2 => 1_000_000, 3 => 500_000, 4 => 300_000] as $t => $j) {
                $this->isi('pemodalan_tahap', ['pemodalan_id' => $id, 'tahap' => $t, 'jumlah' => $j]);
            }
            $this->kirim('admin', "pemodalan/{$id}/putusan", ['putusan' => 'setuju', 'setuju_2' => '1.000.001', 'persen' => '10', 'tenor_bulan' => '6'])->assertSessionHas('salah');
            $this->kirim('admin', "pemodalan/{$id}/putusan", ['putusan' => 'setuju', 'setuju_2' => '1.000.000', 'setuju_3' => '500.000', 'setuju_4' => '300.000', 'persen' => '10', 'tenor_bulan' => '6']);

            return $id;
        };
        $cair = fn (int $id, string $cara, array $d = []) => $this->kirim('admin', "pemodalan/{$id}/cairkan", $d + ['cara_cair' => $cara, 'tanggal_cair' => $tgl]);
        $id   = $buat();
        $this->buka('admin', "pemodalan/{$id}")->assertSee('Pencairan bertahap');
        $cair($id, '3');
        $this->assertSame('Disetujui', $this->statusModal($id));
        $this->kirim('petugas', "pemodalan/{$id}/cairkan", ['cara_cair' => '2', 'tanggal_cair' => $tgl]);
        $this->assertSame('Disetujui', $this->statusModal($id));
        $cair($id, '2');
        $cair($id, '2');
        $this->seeInDatabase('pemodalan', ['id' => $id, 'status' => 'Dicairkan', 'jumlah_cair' => 1_000_000, 'kewajiban' => 1_100_000, 'jatuh_tempo' => tambahBulan($tgl, 6)]);

        // Tahap berikutnya menunggu pelaksanaan di lahan.
        $cair($id, '3');
        $this->seeInDatabase('pemodalan', ['id' => $id, 'jumlah_cair' => 1_000_000]);
        $this->buka('admin', "pemodalan/{$id}")->assertSee('cair sesudah tahap');
        $this->isi('kegiatan', ['petani_id' => $this->petaniA, 'lahan_id' => $this->lahanA, 'tanggal' => $tgl, 'jenis' => 'Olah tanah', 'judul' => 'Bajak']);
        $cair($id, '3', ['tanggal_cair' => date('Y-m-d', strtotime('-21 days'))])->assertSessionHas('salah');
        $cair($id, '3');
        $this->seeInDatabase('pemodalan', ['id' => $id, 'jumlah_cair' => 1_500_000, 'kewajiban' => 1_650_000]);

        // Terbayar penuh belum lunas selama masih ada tahap yang belum cair.
        $this->kirim('petugas', "pemodalan/{$id}/angsuran", ['jumlah' => '1.650.000', 'tanggal' => $tgl, 'cara' => 'Tunai']);
        $this->assertSame('Dicairkan', $this->statusModal($id));
        $this->kirim('petugas', "pemodalan/{$id}/batal-sisa");
        $this->assertSame('Dicairkan', $this->statusModal($id));
        $this->kirim('admin', "pemodalan/{$id}/batal-sisa");
        $this->seeInDatabase('pemodalan', ['id' => $id, 'status' => 'Lunas', 'jumlah_disetujui' => 1_500_000]);

        // Kebijakan khusus: sekaligus, wajib beralasan.
        $lain = $buat();
        $cair($lain, 'sekaligus')->assertSessionHas('salah');
        $this->assertSame('Disetujui', $this->statusModal($lain));
        $cair($lain, 'sekaligus', ['alasan_sekaligus' => 'Harga pupuk akan naik']);
        $this->seeInDatabase('pemodalan', ['id' => $lain, 'status' => 'Dicairkan', 'jumlah_cair' => 1_800_000, 'kewajiban' => 1_980_000, 'alasan_sekaligus' => 'Harga pupuk akan naik']);
        $this->buka('petani', "pemodalan/{$lain}")->assertSee('Harga pupuk akan naik');
        $this->assertSame(0, $this->db->table('pemodalan_tahap')->where('pemodalan_id', $lain)->where('tanggal_cair', null)->countAllResults());
    }

    public function testKasModal(): void
    {
        $catat = fn (string $peran, string $jenis, string $jumlah) => $this->kirim($peran, 'kas/simpan', ['jenis' => $jenis, 'jumlah' => $jumlah, 'tanggal' => '2026-01-01']);
        $catat('petugas', 'Modal masuk', '9.000.000')->assertRedirectTo('/');
        $this->buka('petani', 'kas')->assertRedirectTo('/');
        $catat('admin', 'Pencairan', '1000')->assertSessionHas('salah');
        $catat('admin', 'Modal keluar', '1000')->assertSessionHas('salah');
        $catat('admin', 'Modal masuk', '1.000.000');
        $this->assertSame(1_000_000, KasModel::saldo());

        // Pencairan ditolak bila saldo kurang, dan tidak meninggalkan catatan apa pun.
        $setuju = ['status' => 'Disetujui', 'sumber_id' => null];
        $besar  = $this->modal(['jumlah_disetujui' => 1_000_001] + $setuju);
        $this->kirim('admin', "pemodalan/{$besar}/cairkan", ['tanggal_cair' => '2026-01-31'])->assertSessionHas('gagal');
        $this->seeInDatabase('pemodalan', ['id' => $besar, 'status' => 'Disetujui', 'jumlah_cair' => null]);
        $this->assertSame(1, $this->db->table('kas_modal')->countAllResults());

        $id = $this->modal(['jumlah_disetujui' => 800_000] + $setuju);
        $this->kirim('admin', "pemodalan/{$id}/cairkan", ['tanggal_cair' => '2026-01-31']);
        $this->assertSame(200_000, KasModel::saldo());
        $this->kirim('petugas', "pemodalan/{$id}/angsuran", ['jumlah' => '300.000', 'tanggal' => '2026-02-01', 'cara' => 'Tunai']);
        $this->assertSame(500_000, KasModel::saldo());
        $this->buka('petugas', 'kas')->assertSee('Rp500.000');
        $this->kirim('admin', 'kas/' . $this->db->table('kas_modal')->where('jenis', 'Pencairan')->get()->getRow('id') . '/hapus');
        $this->kirim('admin', 'kas/' . $this->db->table('kas_modal')->where('jenis', 'Modal masuk')->get()->getRow('id') . '/hapus');
        $this->assertSame(500_000, KasModel::saldo());
        $this->kirim('admin', 'angsuran/' . $this->db->table('angsuran')->get()->getRow('id') . '/hapus');
        $this->assertSame(200_000, KasModel::saldo());
    }

    public function testPaguKelompok(): void
    {
        $k = $this->isi('kelompok_tani', ['nama' => 'Makmur']);
        $this->db->table('petani')->whereIn('id', [$this->petaniA, $this->petaniB])->update(['kelompok_id' => $k]);
        $putus = fn (int $id, string $jumlah) => $this->kirim('admin', "pemodalan/{$id}/putusan", ['putusan' => 'setuju', 'jumlah_disetujui' => $jumlah, 'persen' => '10', 'tenor_bulan' => '6']);
        $a     = $this->modal();
        $putus($a, '1.000.000')->assertSessionHas('gagal');
        $this->assertSame('Diajukan', $this->statusModal($a));

        $this->kirim('petugas', 'acuan/kelompok/simpan', ['id' => $k, 'nama' => 'Makmur', 'pagu' => '9.000.000']);
        $this->seeInDatabase('kelompok_tani', ['id' => $k, 'pagu' => null]);
        $this->kirim('admin', 'acuan/kelompok/simpan', ['id' => $k, 'nama' => 'Makmur', 'pagu' => '1.500.000']);
        $this->kirim('petugas', 'acuan/kelompok/simpan', ['id' => $k, 'nama' => 'Makmur', 'ketua' => 'Ani']);
        $this->seeInDatabase('kelompok_tani', ['id' => $k, 'pagu' => 1_500_000, 'ketua' => 'Ani']);

        // Pagu dipakai bersama oleh anggota, dan tersedia lagi sebesar pokok yang dibayar.
        $putus($a, '1.000.000');
        $this->assertSame('Disetujui', $this->statusModal($a));
        $b = $this->modal(['petani_id' => $this->petaniB]);
        $putus($b, '500.001')->assertSessionHas('gagal');
        $this->assertSame('Diajukan', $this->statusModal($b));
        $this->kas(1_000_000);
        $this->kirim('admin', "pemodalan/{$a}/cairkan", ['tanggal_cair' => '2026-01-31']);
        $this->assertSame(500_000, Pagu::petani($this->petaniB)['sisa']);
        $this->kirim('petugas', "pemodalan/{$a}/angsuran", ['jumlah' => '550.000', 'tanggal' => '2026-02-01', 'cara' => 'Tunai']);
        $this->assertSame(1_000_000, Pagu::petani($this->petaniB)['sisa']);
        $putus($b, '1.000.000');
        $this->assertSame('Disetujui', $this->statusModal($b));
        $this->kirim('petugas', "pemodalan/{$a}/angsuran", ['jumlah' => '550.000', 'tanggal' => '2026-02-01', 'cara' => 'Tunai']);
        $this->assertSame([$k => 1_000_000], Pagu::terpakai());
        $this->buka('admin', 'acuan/kelompok')->assertSee('Rp500.000');
        $this->db->table('petani')->where('id', $this->petaniA)->update(['kelompok_id' => null]);
        $this->assertNull(Pagu::masalah($this->petaniA, 99_000_000));
    }

    public function testPengajuModal(): void
    {
        $a      = $this->musim($this->lahanA, $this->petaniA, [2 => 500_000]);
        $b      = $this->musim($this->lahanB, $this->petaniB, [2 => 500_000]);
        $ajukan = ['skema' => 'Pinjaman', 'tenor_bulan' => '6', 'tanggal_pengajuan' => date('Y-m-d'), 'modal_2' => '500.000'];
        // Petani A punya akun, jadi petugas tidak mengajukan untuknya.
        $this->buka('petugas', "pemodalan/tambah?musim_id={$a}")->assertRedirectTo("musim/{$a}");
        $this->kirim('petugas', 'pemodalan/simpan', ['musim_id' => $a] + $ajukan);
        $this->assertSame(0, $this->db->table('pemodalan')->countAllResults());
        $this->buka('petugas', 'pemodalan/tambah')->assertDontSee('Kulon');
        $this->kirim('petugas', 'pemodalan/simpan', ['musim_id' => $b] + $ajukan);
        $this->seeInDatabase('pemodalan', ['petani_id' => $this->petaniB, 'pengaju_id' => $this->akun['petugas']['saya']['id'], 'sumber_id' => null]);
        $this->buka('admin', 'pemodalan/' . $this->db->table('pemodalan')->get()->getRow('id'))->assertSee('atas nama petani');
        $this->kirim('petani', 'pemodalan/simpan', ['musim_id' => $a] + $ajukan);
        $this->seeInDatabase('pemodalan', ['petani_id' => $this->petaniA, 'pengaju_id' => $this->akun['petani']['saya']['id']]);
    }

    public function testAkunPetaniDariHalamanPetani(): void
    {
        $this->buka('petugas', "petani/{$this->petaniB}")->assertDontSee('Akun petani');
        $this->buka('admin', "petani/{$this->petaniB}")->assertSee('Buat akun');
        $isi = $this->buka('admin', "pengguna/tambah?petani_id={$this->petaniB}");
        $isi->assertSee('Buat akun petani');
        $isi->assertSee('value="Budi"');
        $d = ['nama' => 'Budi', 'email' => 'Budi@contoh.id', 'peran' => 'petani', 'petani_id' => $this->petaniB, 'aktif' => '1', 'sandi' => 'rahasia-456', 'sandi_ulang' => 'rahasia-456'];
        $this->kirim('petugas', 'pengguna/simpan', $d);
        $this->dontSeeInDatabase('pengguna', ['email' => 'budi@contoh.id']);
        $this->kirim('admin', 'pengguna/simpan', $d)->assertRedirectTo("petani/{$this->petaniB}");
        $this->seeInDatabase('pengguna', ['email' => 'budi@contoh.id', 'peran' => 'petani', 'petani_id' => $this->petaniB]);
        $this->buka('admin', "petani/{$this->petaniB}")->assertSee('budi@contoh.id');
        $this->buka('admin', "pengguna/tambah?petani_id={$this->petaniB}")->assertRedirect();
        $this->withSession([])->post('masuk', ['email' => 'budi@contoh.id', 'sandi' => 'rahasia-456'])->assertSessionHas('saya');
    }

    public function testAlamatIkutHpHanyaDiJaringanLokal(): void
    {
        $alamat = static function (string $dasar, string $host): string {
            $_SERVER['HTTP_HOST'] = $host;
            $lama = $_ENV['app.baseURL'] ?? null;
            $_ENV['app.baseURL'] = $_SERVER['app.baseURL'] = $dasar;
            $hasil = (new \Config\App())->baseURL;
            unset($_SERVER['HTTP_HOST'], $_ENV['app.baseURL'], $_SERVER['app.baseURL']);
            if ($lama !== null) {
                $_ENV['app.baseURL'] = $lama;
            }

            return $hasil;
        };
        $sini = 'http://localhost:8082/';
        $this->assertSame('http://192.168.1.10:8082/', $alamat($sini, '192.168.1.10:8082'));
        foreach (['localhost:8082', 'jahat.com', '8.8.8.8:8082', '192.168.1.10.jahat.com', "10.0.0.1:80\n"] as $h) {
            $this->assertSame($sini, $alamat($sini, $h), $h);
        }
        $this->assertSame('https://ketan.desa.id/', $alamat('https://ketan.desa.id/', '192.168.1.10:8082'));
    }

    public function testPemasanganTertutupSetelahAdaPengguna(): void
    {
        $this->expectException(PageNotFoundException::class);
        $this->withSession([])->get('pasang');
    }
}
