<?php $tahun = []; for ($t = (int) date('Y'); $t > date('Y') - 6; $t--) { $tahun[$t] = $t; } ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?>
<a class="btn" href="<?= current_url() . '?' . esc(http_build_query(array_filter($s) + ['ekspor' => 1]), 'attr') ?>"><?= ikon('download') ?>Ekspor</a>
<a class="btn btn-primary" href="<?= site_url('panen/tambah') ?>"><?= ikon('plus') ?>Catat panen</a>
<?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="card">
    <?= view('bagian/saringan', ['s' => $s, 'cari' => 'Cari petani, lahan, atau desa', 'pilih' => ['komoditas_id' => ['Semua komoditas', $komoditas], 'tahun' => ['Semua tahun', $tahun]]]) ?>
    <?php if ($data): ?><?= view('panen/tabel', ['data' => $data]) ?><?= view('bagian/kaki', ['pager' => $pager]) ?>
    <?php else: ?><?= view('bagian/kosong', ['ikon' => 'basket', 'teks' => array_filter($s) ? 'Tidak ada panen yang cocok' : 'Belum ada hasil panen', 'tautan' => ['panen/tambah', 'Catat panen']]) ?><?php endif ?>
</div>
<?= $this->endSection() ?>
