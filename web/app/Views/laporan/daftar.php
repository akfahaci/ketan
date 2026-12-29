<?= $this->extend('kerangka') ?>
<?= $this->section('isi') ?>
<div class="row row-cards">
    <?php foreach (\App\Libraries\Laporan::JENIS as $jenis => $l): ?>
    <div class="col-md-6"><a class="card card-link h-100" href="<?= site_url("laporan/{$jenis}") ?>"><div class="card-body d-flex gap-3"><?= ikon($l['ikon']) ?><div><h2 class="card-title mb-1"><?= $l['judul'] ?></h2><div class="text-secondary"><?= $l['isi'] ?></div></div></div></a></div>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
