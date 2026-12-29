<?php $tahun = []; for ($t = (int) date('Y'); $t > date('Y') - 6; $t--) { $tahun[$t] = $t; } ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?>
<a class="btn" href="<?= current_url() . '?' . esc(http_build_query(array_filter($s) + ['ekspor' => 1]), 'attr') ?>"><?= ikon('download') ?>Ekspor</a>
<a class="btn btn-primary" href="<?= site_url('biaya/tambah') ?>"><?= ikon('plus') ?>Catat biaya</a>
<?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="card">
    <?= view('bagian/saringan', ['s' => $s, 'cari' => 'Cari petani, lahan, atau catatan', 'pilih' => ['jenis' => ['Semua jenis', pilihan(\App\Models\BiayaModel::JENIS)], 'tahun' => ['Semua tahun', $tahun]]]) ?>
    <?php if ($data): ?><?= view('biaya/tabel', ['data' => $data]) ?><?= view('bagian/kaki', ['pager' => $pager]) ?>
    <?php else: ?><?= view('bagian/kosong', ['ikon' => 'cash', 'teks' => array_filter($s) ? 'Tidak ada biaya yang cocok' : 'Belum ada biaya usaha tani', 'tautan' => ['biaya/tambah', 'Catat biaya']]) ?><?php endif ?>
</div>
<?= $this->endSection() ?>
