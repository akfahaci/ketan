<?php use Config\Versi; $ada = $rilis && version_compare($rilis['versi'], Versi::VERSI, '>') ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('isi') ?>
<div class="card sempit">
    <div class="card-body">
        <div class="text-secondary">Versi terpasang</div>
        <div class="versi"><?= Versi::VERSI ?></div>
        <p class="text-secondary mb-0">Pembaruan diambil dari <a href="https://github.com/<?= Versi::REPO ?>/releases" target="_blank" rel="noopener">github.com/<?= Versi::REPO ?></a>.</p>
        <?php if ($masalah): ?><div class="alert alert-danger mt-3 mb-0" role="alert"><?= esc($masalah) ?></div>
        <?php elseif ($diperiksa && ! $ada): ?><div class="alert alert-success mt-3 mb-0" role="status"><?= $rilis ? 'KETAN sudah memakai versi terbaru.' : 'Belum ada rilis di GitHub.' ?></div><?php endif ?>
    </div>
    <?php if ($ada): ?>
    <div class="card-body">
        <h2 class="card-title mb-1">Versi <?= esc($rilis['versi']) ?> tersedia</h2>
        <div class="text-secondary mb-2">Terbit <?= tanggal($rilis['tanggal']) ?></div>
        <?php if ($rilis['catatan']): ?><div class="mb-3"><?= nl2br(esc($rilis['catatan'])) ?></div><?php endif ?>
        <p class="mb-0">Data, akun, dan pengaturan Anda tidak diubah. Sebaiknya cadangkan dulu basis datanya lewat menu Ekspor di phpMyAdmin, dan jangan menutup halaman selama pembaruan berjalan.</p>
    </div>
    <?php endif ?>
    <?php if ($halangan): ?><div class="card-body text-secondary"><?= esc($halangan) ?></div><?php endif ?>
    <div class="card-footer d-flex flex-wrap gap-2 justify-content-end">
        <a class="btn<?= $ada ? '' : ' btn-primary' ?>" href="<?= site_url('pembaruan?periksa=1') ?>"><?= ikon('refresh') ?>Periksa pembaruan</a>
        <?php if ($ada && ! $halangan): ?><form method="post" action="<?= site_url('pembaruan') ?>" data-tunggu="Memperbarui, tunggu sebentar..."><?= csrf_field() ?><button class="btn btn-primary" type="submit"><?= ikon('download') ?>Perbarui ke <?= esc($rilis['versi']) ?></button></form><?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>
