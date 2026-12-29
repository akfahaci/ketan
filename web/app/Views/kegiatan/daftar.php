<?php $tahun = []; for ($t = (int) date('Y'); $t > date('Y') - 6; $t--) { $tahun[$t] = $t; } ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?>
<?php if ($data): ?><a class="btn" href="<?= current_url() . '?' . esc(http_build_query(array_filter($s) + ['unduh' => 'pdf']), 'attr') ?>"><?= ikon('file-invoice') ?>PDF</a><?php endif ?>
<a class="btn btn-primary" href="<?= site_url('kegiatan/tambah' . ($s['petani_id'] ? '?petani_id=' . (int) $s['petani_id'] : '')) ?>"><?= ikon('plus') ?>Tambah kegiatan</a>
<?= $this->endSection() ?>
<?= $this->section('isi') ?>
<?php if ($untuk): ?><p>Kegiatan <b><?= esc($untuk) ?></b>. <a href="<?= site_url('kegiatan') ?>">Tampilkan semua</a></p><?php endif ?>
<div class="card">
    <?= view('bagian/saringan', ['s' => $s, 'cari' => 'Cari kegiatan, petani, atau kelompok', 'pilih' => ['kelompok_id' => ['Semua kelompok', $kelompok], 'jenis' => ['Semua jenis', pilihan(\App\Models\KegiatanModel::JENIS)], 'tahun' => ['Semua tahun', $tahun]]]) ?>
    <?php if ($data): ?><div class="card-body"><?= view('kegiatan/kartu', ['data' => $data]) ?></div><?= view('bagian/kaki', ['pager' => $pager]) ?>
    <?php else: ?><?= view('bagian/kosong', ['ikon' => 'camera', 'teks' => array_filter($s) ? 'Tidak ada kegiatan yang cocok' : 'Belum ada kegiatan', 'tautan' => ['kegiatan/tambah', 'Tambah kegiatan']]) ?><?php endif ?>
</div>
<?= $this->endSection() ?>
