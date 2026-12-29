<?php
$staf  = saya('peran') !== 'petani';
$menu  = $staf ? [['', 'home', 'Dasbor'], ['petani', 'users', 'Petani'], ['lahan', 'map-2', 'Lahan'], ['panen', 'basket', 'Panen'], ['pemodalan', 'coin', 'Pemodalan']]
    : [['', 'home', 'Dasbor'], ['petani/' . saya('petani_id'), 'user', 'Profil'], ['lahan', 'map-2', 'Lahan'], ['panen', 'basket', 'Panen'], ['pemodalan', 'coin', 'Pemodalan']];
$grup  = $staf ? [
    'Petani dan lahan' => [['petani', 'users', 'Petani'], ['acuan/kelompok', 'users-group', 'Kelompok tani'], ['lahan', 'map-2', 'Lahan']],
    'Produksi'         => [['musim', 'calendar', 'Musim tanam'], ['kegiatan', 'camera', 'Kegiatan tani'], ['panen', 'basket', 'Hasil panen'], ['biaya', 'cash', 'Biaya usaha tani'], ['acuan/komoditas', 'plant-2', 'Komoditas']],
    'Peta dan laporan' => [['peta', 'map-pin', 'Peta lahan'], ['laporan', 'file-invoice', 'Laporan']],
    'Permodalan'       => [['pemodalan', 'coin', 'Pemodalan'], ['acuan/sumber-modal', 'cash', 'Sumber modal']],
] : ['Data saya' => [...array_slice($menu, 1), ['musim', 'calendar', 'Musim tanam'], ['biaya', 'cash', 'Biaya usaha tani'], ['peta', 'map-pin', 'Peta lahan'], ['kegiatan', 'camera', 'Kegiatan tani'], ['laporan/laba-rugi', 'file-invoice', 'Laba rugi']]];
if (saya('peran') === 'admin') {
    $grup['Sistem'] = [['pengguna', 'user-cog', 'Pengguna'], ['riwayat', 'history', 'Riwayat perubahan'], ['pembaruan', 'refresh', 'Pembaruan aplikasi']];
}
$kini  = trim(uri_string(), '/');
$aktif = static fn (string $u) => $u === '' ? $kini === '' : ($kini === $u || str_starts_with($kini, $u . '/'));
$butir = static function (array $daftar) use ($aktif) {
    foreach ($daftar as [$u, $i, $n]) {
        $a = $aktif($u);
        echo '<li class="nav-item' . ($a ? ' active' : '') . '"><a class="nav-link" href="' . site_url($u) . '"' . ($a ? ' aria-current="page"' : '') . '><span class="nav-link-icon">' . ikon($i) . '</span><span class="nav-link-title">' . $n . '</span></a></li>';
    }
};
?>
<!doctype html>
<html lang="id">
<head><?= view('bagian/kepala', ['judul' => $judul]) ?></head>
<body>
<a class="lewati" href="#isi">Langsung ke isi</a>
<div class="page">
    <aside class="navbar navbar-vertical navbar-expand-lg" data-bs-theme="dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?= site_url('/') ?>"><img src="<?= base_url('aset/ikon.svg') ?>" alt="" width="36" height="36"><span><b>KETAN</b><small>Ketahanan Pangan</small></span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Buka menu"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="menu">
                <ul class="navbar-nav"><?php $butir([$menu[0]]) ?></ul>
                <?php foreach ($grup as $nama => $isi): ?>
                <details class="nav-grup" open data-grup="<?= esc($nama, 'attr') ?>">
                    <summary><?= $nama ?><?= ikon('chevron-down') ?></summary>
                    <ul class="navbar-nav"><?php $butir($isi) ?></ul>
                </details>
                <?php endforeach ?>
                <ul class="navbar-nav nav-akun">
                    <?php $butir([['akun', 'lock', 'Akun saya']]) ?>
                    <li class="nav-item"><form method="post" action="<?= site_url('keluar') ?>"><?= csrf_field() ?><button class="nav-link" type="submit"><span class="nav-link-icon"><?= ikon('logout') ?></span><span class="nav-link-title">Keluar</span></button></form></li>
                </ul>
                <div class="nav-siapa"><?= esc(saya('nama')) ?><small><?= \App\Models\PenggunaModel::PERAN[saya('peran')] ?></small></div>
            </div>
        </div>
    </aside>
    <div class="page-wrapper">
        <header class="page-header">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <?php if (isset($kembali)): ?><a class="kembali" href="<?= site_url($kembali[0]) ?>"><?= ikon('arrow-left') ?><?= esc($kembali[1]) ?></a><?php endif ?>
                        <h1 class="page-title"><?= esc($judul) ?></h1>
                    </div>
                    <div class="col-auto btn-list"><?= $this->renderSection('aksi') ?></div>
                </div>
            </div>
        </header>
        <main class="page-body" id="isi"><div class="container-xl"><?= view('bagian/pesan') ?><?= $this->renderSection('isi') ?></div></main>
    </div>
    <nav class="nav-bawah" aria-label="Menu utama">
        <?php foreach ($menu as [$u, $i, $n]): ?><a href="<?= site_url($u) ?>"<?= $aktif($u) ? ' aria-current="page"' : '' ?>><?= ikon($i) ?><?= $n ?></a><?php endforeach ?>
    </nav>
</div>
<script src="<?= base_url('aset/tabler.min.js') ?>" defer></script>
<script src="<?= base_url('aset/tom-select.base.min.js') ?>" defer></script>
<?= $this->renderSection('skrip') ?>
<script src="<?= base_url('aset/ketan.js') ?>?v=<?= \Config\Versi::VERSI ?>" defer></script>
</body>
</html>
