<?php $staf = saya('peran') !== 'petani'; $this->setData(['kembali' => ['kegiatan', 'Kegiatan tani']]) ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?>
<?php if ($staf): ?><?= view('bagian/hapus', ['ke' => "kegiatan/{$k['id']}/hapus", 'tanya' => 'Hapus kegiatan dan fotonya?']) ?><a class="btn btn-primary" href="<?= site_url("kegiatan/{$k['id']}/ubah") ?>"><?= ikon('edit') ?>Ubah</a><?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="row row-cards">
    <div class="col-lg-4"><div class="card"><div class="card-body"><dl class="rincian">
        <?php if ($k['petani_id']): ?><dt>Petani</dt><dd><?= $staf || saya('petani_id') === (int) $k['petani_id'] ? '<a href="' . site_url('petani/' . $k['petani_id']) . '">' . esc($k['petani']) . '</a>' : esc($k['petani']) ?></dd><?php endif ?>
        <dt>Kelompok tani</dt><dd><?= esc($k['kelompok'] ?? '-') ?></dd>
        <dt>Tanggal</dt><dd><?= tanggal($k['tanggal']) ?></dd>
        <dt>Jenis</dt><dd><?= esc($k['jenis']) ?></dd>
        <dt>Lahan</dt><dd><?= esc($k['lahan'] ?? '-') ?></dd>
        <dt>Uraian</dt><dd><?= nl2br(esc($k['uraian'] ?: '-')) ?></dd>
    </dl></div></div></div>
    <div class="col-lg-8"><?= view('foto/galeri', ['foto' => $foto, 'sumber' => 'kegiatan', 'id' => $k['id'], 'nama' => $k['judul'], 'boleh' => $staf || saya('petani_id') === (int) $k['petani_id']]) ?></div>
</div>
<?= $this->endSection() ?>
