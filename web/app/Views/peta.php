<?php $staf = saya('peran') !== 'petani' ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('isi') ?>
<div class="card">
    <div class="card-header saringan">
        <div class="input-icon"><span class="input-icon-addon"><?= ikon('search') ?></span><input type="search" class="form-control" id="peta-cari" placeholder="Cari lahan, petani, atau desa" aria-label="Cari lahan, petani, atau desa"></div>
        <select class="form-select" id="peta-komoditas" aria-label="Komoditas"><option value="">Semua komoditas</option><?php foreach ($komoditas as $k => $n): ?><option value="<?= $k ?>"><?= esc($n) ?></option><?php endforeach ?></select>
        <select class="form-select" id="peta-jenis" aria-label="Jenis lahan"><option value="">Semua jenis</option><?php foreach (\App\Models\LahanModel::JENIS as $j): ?><option><?= $j ?></option><?php endforeach ?></select>
    </div>
    <div id="peta" class="peta" data-sumber="<?= site_url('peta/data') ?>" data-lahan="<?= site_url('lahan') ?>"></div>
    <div class="card-footer d-flex flex-wrap gap-2 justify-content-between text-secondary">
        <span id="peta-ringkas" role="status">Memuat lahan...</span>
        <?php if ($tanpaTitik): ?><a href="<?= site_url('lahan?titik=belum') ?>"><?= $tanpaTitik ?> lahan belum punya titik peta</a><?php endif ?>
    </div>
</div>
<?php if ($staf && $tanpaTitik): ?><p class="text-secondary mt-3">Titik diisi di halaman Ubah lahan, dengan mengetuk peta atau memakai GPS HP saat berada di lahan.</p><?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('skrip') ?><?= view('bagian/skrip-peta') ?><?= $this->endSection() ?>
