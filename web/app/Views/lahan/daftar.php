<?php $staf = saya('peran') !== 'petani' ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?>
<a class="btn" href="<?= current_url() . '?' . esc(http_build_query(array_filter($s) + ['ekspor' => 1]), 'attr') ?>"><?= ikon('download') ?>Ekspor</a>
<?php if ($staf): ?><a class="btn btn-primary" href="<?= site_url('lahan/tambah') ?>"><?= ikon('plus') ?>Tambah lahan</a><?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="card">
    <?= view('bagian/saringan', ['s' => $s, 'cari' => $staf ? 'Cari lahan, petani, atau desa' : 'Cari lahan', 'pilih' => ['jenis' => ['Semua jenis', pilihan(\App\Models\LahanModel::JENIS)], 'titik' => ['Semua titik peta', ['ada' => 'Sudah ada titik', 'belum' => 'Belum ada titik']]]]) ?>
    <?php if ($data): ?>
    <table class="table card-table table-vcenter table-mobile-md">
        <thead><tr><th>Lahan</th><th>Petani</th><th>Jenis</th><th>Komoditas utama</th><th class="text-end">Luas</th></tr></thead>
        <tbody><?php foreach ($data as $l): ?><tr>
            <td data-label="Lahan"><a class="baris" href="<?= site_url('lahan/' . $l['id']) ?>"><?= esc($l['nama']) ?></a><div class="text-secondary"><?= esc($l['desa']) ?>, <?= esc($l['kecamatan']) ?></div></td>
            <td data-label="Petani"><?= esc($l['petani']) ?></td>
            <td data-label="Jenis"><?= esc($l['jenis']) ?><div class="text-secondary"><?= esc($l['kepemilikan']) ?></div></td>
            <td data-label="Komoditas utama"><?= esc($l['komoditas'] ?? '-') ?></td>
            <td data-label="Luas" class="text-md-end"><?= desimal($l['luas_ha'], 4) ?> ha</td>
        </tr><?php endforeach ?></tbody>
    </table>
    <?= view('bagian/kaki', ['pager' => $pager]) ?>
    <?php else: ?><?= view('bagian/kosong', ['ikon' => 'map-2', 'teks' => array_filter($s) ? 'Tidak ada lahan yang cocok' : 'Belum ada lahan terdaftar', 'tautan' => $staf ? ['lahan/tambah', 'Tambah lahan'] : null]) ?><?php endif ?>
</div>
<?= $this->endSection() ?>
