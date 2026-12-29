<?php /** Kerangka tanpa menu, untuk halaman masuk dan pemasangan. */ ?>
<!doctype html>
<html lang="id">
<head><?= view('bagian/kepala', ['judul' => $judul]) ?></head>
<body class="sampul">
<main class="sampul-isi">
    <div class="sampul-merek">
        <img src="<?= base_url('aset/ikon.svg') ?>" alt="" width="56" height="56">
        <div><div class="merek">KETAN</div><div class="text-secondary">Sistem Informasi Ketahanan Pangan</div></div>
    </div>
    <?= view('bagian/pesan') ?>
    <?= $this->renderSection('isi') ?>
</main>
<script src="<?= base_url('aset/ketan.js') ?>?v=<?= \Config\Versi::VERSI ?>" defer></script>
</body>
</html>
