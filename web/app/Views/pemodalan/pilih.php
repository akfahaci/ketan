<?php $this->setData(['kembali' => ['pemodalan', 'Pemodalan']]) ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?><a class="btn" href="<?= site_url('musim/tambah') ?>"><?= ikon('plus') ?>Mulai musim tanam</a><?= $this->endSection() ?>
<?= $this->section('isi') ?>
<p>Modal diajukan untuk musim tanam yang sedang berjalan, menurut rencana biaya tahapnya. Pilih musimnya.<?= saya('peran') !== 'petani' ? ' Daftar ini hanya berisi petani yang belum punya akun. Petani yang punya akun mengajukan sendiri.' : '' ?></p>
<div class="card">
    <?= view('bagian/saringan', ['s' => $s, 'cari' => 'Cari petani, lahan, atau desa', 'pilih' => []]) ?>
    <?php if ($data): ?><?= view('musim/baris', ['data' => $data, 'ke' => 'pemodalan/tambah?musim_id=']) ?><?= view('bagian/kaki', ['pager' => $pager]) ?>
    <?php else: ?><?= view('bagian/kosong', ['ikon' => 'calendar', 'teks' => 'Tidak ada musim tanam berjalan', 'tautan' => ['musim/tambah', 'Mulai musim tanam']]) ?><?php endif ?>
</div>
<?= $this->endSection() ?>
