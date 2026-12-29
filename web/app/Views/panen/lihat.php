<?php $staf = saya('peran') !== 'petani'; $this->setData(['kembali' => ['panen', 'Hasil panen']]) ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?><?php if ($staf): ?><a class="btn" href="<?= site_url("panen/{$h['id']}/ubah") ?>"><?= ikon('edit') ?>Ubah</a><?php endif ?><?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="row row-cards">
    <div class="col-lg-4"><div class="card"><div class="card-body"><dl class="rincian">
        <dt>Petani</dt><dd><a href="<?= site_url('petani/' . $h['petani_id']) ?>"><?= esc($h['petani']) ?></a></dd>
        <dt>Lahan</dt><dd><a href="<?= site_url('lahan/' . $h['lahan_id']) ?>"><?= esc($h['lahan']) ?></a></dd>
        <dt>Tanggal tanam</dt><dd><?= tanggal($h['tanggal_tanam']) ?></dd>
        <dt>Tanggal panen</dt><dd><?= tanggal($h['tanggal_panen']) ?></dd>
        <dt>Luas panen</dt><dd><?= desimal($h['luas_panen_ha'], 4) ?> ha</dd>
        <dt>Hasil</dt><dd><?= desimal($h['jumlah_kg']) ?> kg (<?= desimal($h['jumlah_kg'] / 1000 / $h['luas_panen_ha']) ?> ton/ha)</dd>
        <dt>Mutu</dt><dd><?= esc($h['mutu'] ?? '-') ?></dd>
        <dt>Harga per kg</dt><dd><?= rupiah($h['harga_per_kg']) ?></dd>
        <dt>Nilai</dt><dd><?= $h['harga_per_kg'] ? rupiah($h['nilai']) : '-' ?></dd>
        <dt>Catatan</dt><dd><?= nl2br(esc($h['catatan'] ?: '-')) ?></dd>
    </dl></div></div></div>
    <div class="col-lg-8"><?= view('foto/galeri', ['foto' => $foto, 'sumber' => 'panen', 'id' => $h['id'], 'nama' => $judul, 'boleh' => true]) ?></div>
</div>
<?= $this->endSection() ?>
