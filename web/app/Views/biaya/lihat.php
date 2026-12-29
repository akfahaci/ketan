<?php $staf = saya('peran') !== 'petani'; $this->setData(['kembali' => ['biaya', 'Biaya usaha tani']]) ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?><?php if ($staf): ?><a class="btn" href="<?= site_url("biaya/{$b['id']}/ubah") ?>"><?= ikon('edit') ?>Ubah</a><?php endif ?><?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="row row-cards">
    <div class="col-lg-4"><div class="card"><div class="card-body"><dl class="rincian">
        <dt>Petani</dt><dd><a href="<?= site_url('petani/' . $b['petani_id']) ?>"><?= esc($b['petani']) ?></a></dd>
        <dt>Lahan</dt><dd><a href="<?= site_url('lahan/' . $b['lahan_id']) ?>"><?= esc($b['lahan']) ?></a></dd>
        <dt>Tanggal</dt><dd><?= tanggal($b['tanggal']) ?></dd>
        <dt>Komoditas</dt><dd><?= esc($b['komoditas'] ?? '-') ?></dd>
        <?php if ($b['tahap']): ?><dt>Tahap</dt><dd><?= \App\Models\MusimModel::TAHAP[$b['tahap']] ?></dd><?php endif ?>
        <dt>Jumlah</dt><dd><?= rupiah($b['jumlah']) ?></dd>
        <dt>Catatan</dt><dd><?= esc($b['catatan'] ?: '-') ?></dd>
    </dl></div></div></div>
    <div class="col-lg-8"><?= view('foto/galeri', ['foto' => $foto, 'sumber' => 'biaya', 'id' => $b['id'], 'nama' => $judul, 'boleh' => true]) ?></div>
</div>
<?= $this->endSection() ?>
