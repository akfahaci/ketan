<?php $staf = saya('peran') !== 'petani'; $this->setData(['kembali' => ['lahan', 'Lahan']]) ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?>
<?php if ($staf): ?><?= view('bagian/hapus', ['ke' => "lahan/{$l['id']}/hapus", 'tanya' => 'Hapus data lahan ini?']) ?><a class="btn" href="<?= site_url("lahan/{$l['id']}/ubah") ?>"><?= ikon('edit') ?>Ubah</a><?php endif ?>
<a class="btn" href="<?= site_url('biaya/tambah?lahan_id=' . $l['id']) ?>"><?= ikon('plus') ?>Catat biaya</a>
<a class="btn btn-primary" href="<?= site_url('panen/tambah?lahan_id=' . $l['id']) ?>"><?= ikon('plus') ?>Catat panen</a>
<?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="row row-cards">
    <div class="col-lg-4"><div class="card"><div class="card-body"><dl class="rincian">
        <dt>Kode</dt><dd><?= kode('LHN', $l['id']) ?></dd>
        <dt>Petani</dt><dd><a href="<?= site_url('petani/' . $l['petani_id']) ?>"><?= esc($l['petani']) ?></a></dd>
        <dt>Luas</dt><dd><?= desimal($l['luas_ha'], 4) ?> ha (<?= desimal($l['luas_ha'] * 10000, 0) ?> m&sup2;)</dd>
        <dt>Jenis</dt><dd><?= esc($l['jenis']) ?></dd>
        <dt>Kepemilikan</dt><dd><?= esc($l['kepemilikan']) ?></dd>
        <dt>Komoditas utama</dt><dd><?= esc($l['komoditas'] ?? '-') ?></dd>
        <dt>Lokasi</dt><dd><?= esc($l['desa']) ?>, <?= esc($l['kecamatan']) ?></dd>
        <dt>Titik peta</dt><dd><?php if ($l['latitude'] !== null): ?><a href="https://www.google.com/maps/search/?api=1&amp;query=<?= (float) $l['latitude'] ?>,<?= (float) $l['longitude'] ?>" target="_blank" rel="noopener"><?= ikon('map-pin') ?>Buka di Google Maps</a><?php else: ?>Belum diisi<?php endif ?></dd>
        <dt>Catatan</dt><dd><?= nl2br(esc($l['catatan'] ?: '-')) ?></dd>
    </dl></div></div></div>
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-header"><h2 class="card-title">Musim tanam</h2><div class="card-actions btn-list"><?php if (count($musim) > 2): ?><a class="btn btn-sm" href="<?= site_url('musim?lahan_id=' . $l['id']) ?>">Lihat semua</a><?php endif ?><?php if (! $musim || $musim[0]['tanggal_selesai']): ?><a class="btn btn-sm" href="<?= site_url('musim/tambah?lahan_id=' . $l['id']) ?>"><?= ikon('plus') ?>Mulai musim tanam</a><?php endif ?></div></div><?php if ($musim): ?><?= view('musim/baris', ['data' => $musim]) ?><?php else: ?><div class="card-body text-secondary">Belum ada musim tanam.</div><?php endif ?></div>
        <?php $masuk = array_sum(array_column($panen, 'nilai')); $keluar = array_sum(array_column($biaya, 'jumlah')); if ($masuk || $keluar): ?>
        <div class="card mb-3"><div class="card-body untung"><div><span class="text-secondary">Nilai panen</span><b><?= rupiah($masuk) ?></b></div><div><span class="text-secondary">Biaya</span><b><?= rupiah($keluar) ?></b></div><div><span class="text-secondary"><?= $masuk < $keluar ? 'Rugi' : 'Laba' ?></span><b<?= $masuk < $keluar ? ' class="text-danger"' : '' ?>><?= rupiah(abs($masuk - $keluar)) ?></b></div></div></div>
        <?php endif ?>
        <?php if ($l['latitude'] !== null): ?><div class="card mb-3"><div id="peta-titik" class="peta peta-kecil" role="region" aria-label="Peta titik lahan" data-titik="<?= esc(json_encode([(float) $l['latitude'], (float) $l['longitude']]), 'attr') ?>"></div></div><?php endif ?><div class="card"><div class="card-header"><h2 class="card-title">Riwayat panen</h2></div><?= view('panen/tabel', ['data' => $panen, 'ringkas' => true]) ?></div><div class="card mt-3"><div class="card-header"><h2 class="card-title">Kegiatan tani</h2><div class="card-actions btn-list"><?php if ($kegiatan): ?><a class="btn btn-sm" href="<?= site_url('kegiatan?lahan_id=' . $l['id']) ?>">Lihat semua</a><?php endif ?><a class="btn btn-sm" href="<?= esc(site_url("kegiatan/tambah?petani_id={$l['petani_id']}&lahan_id={$l['id']}"), 'attr') ?>"><?= ikon('plus') ?>Tambah</a></div></div><div class="card-body"><?php if ($kegiatan): ?><?= view('kegiatan/kartu', ['data' => $kegiatan]) ?><?php else: ?><span class="text-secondary">Belum ada kegiatan.</span><?php endif ?></div></div><div class="card mt-3"><div class="card-header"><h2 class="card-title">Biaya usaha tani</h2></div><?= view('biaya/tabel', ['data' => $biaya, 'ringkas' => true]) ?></div></div>
</div>
<?= $this->endSection() ?>
<?php if ($l['latitude'] !== null): ?><?= $this->section('skrip') ?><?= view('bagian/skrip-peta') ?><?= $this->endSection() ?><?php endif ?>
