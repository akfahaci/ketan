<?php $staf = saya('peran') !== 'petani'; $this->setData(['kembali' => ['kegiatan', 'Dokumentasi kegiatan']]) ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?>
<?php if ($staf): ?><?= view('bagian/hapus', ['ke' => "kegiatan/{$k['id']}/hapus", 'tanya' => 'Hapus kegiatan dan fotonya?']) ?><a class="btn btn-primary" href="<?= site_url("kegiatan/{$k['id']}/ubah") ?>"><?= ikon('edit') ?>Ubah atau tambah foto</a><?php endif ?>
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
    <div class="col-lg-8"><div class="card"><div class="card-header"><h2 class="card-title">Foto</h2></div>
        <?php if ($foto): ?><div class="card-body galeri"><?php foreach ($foto as $i => $f): $u = site_url('kegiatan/foto/' . $f['id']) ?><figure><a href="<?= $u ?>"><img src="<?= $u ?>" alt="Foto <?= $i + 1 ?>: <?= esc($k['judul'], 'attr') ?>" loading="lazy"></a><?= view('bagian/hapus', ['ke' => "kegiatan/foto/{$f['id']}/hapus", 'tanya' => 'Hapus foto ini?', 'kecil' => true]) ?></figure><?php endforeach ?></div>
        <?php else: ?><div class="card-body text-secondary">Belum ada foto.</div><?php endif ?>
    </div></div>
</div>
<?= $this->endSection() ?>
