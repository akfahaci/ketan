<?php use App\Models\MusimModel; ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?><a class="btn btn-primary" href="<?= site_url('musim/tambah') ?>"><?= ikon('plus') ?>Mulai musim tanam</a><?= $this->endSection() ?>
<?= $this->section('isi') ?>
<?php if ($bisaSusun): ?>
<form class="card mb-3" method="post" action="<?= site_url('musim/susun') ?>"><div class="card-body susun"><?= csrf_field() ?><div><b><?= $bisaSusun ?> lahan sudah punya catatan tetapi belum punya musim tanam.</b><div class="text-secondary">KETAN bisa menyusun musim terakhirnya dari tanggal panen, biaya, dan kegiatan yang sudah ada. Catatannya tidak berubah.</div></div><button class="btn" type="submit">Susun dari catatan</button></div></form>
<?php endif ?>
<div class="card">
    <?= view('bagian/saringan', ['s' => $s, 'cari' => 'Cari petani, lahan, atau desa', 'pilih' => ['tahap' => ['Semua tahap', MusimModel::TAHAP + [MusimModel::SELESAI => 'Selesai']], 'komoditas_id' => ['Semua komoditas', $komoditas]]]) ?>
    <?php if ($data): ?><?= view('musim/baris', ['data' => $data]) ?><?= view('bagian/kaki', ['pager' => $pager]) ?>
    <?php else: ?><?= view('bagian/kosong', ['ikon' => 'calendar', 'teks' => array_filter($s) ? 'Tidak ada musim tanam yang cocok' : 'Belum ada musim tanam', 'tautan' => ['musim/tambah', 'Mulai musim tanam']]) ?><?php endif ?>
</div>
<?= $this->endSection() ?>
