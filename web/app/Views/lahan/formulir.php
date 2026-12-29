<?php $batal = $l['id'] ? 'lahan/' . $l['id'] : 'lahan'; $this->setData(['kembali' => [$batal, $l['id'] ? 'Data lahan' : 'Lahan']]) ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('isi') ?>
<form class="card" method="post" action="<?= site_url('lahan/simpan') ?>">
    <div class="card-body"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $l['id'] ?: '' ?>"><div class="row g-3">
        <?= isian('petani_id', 'Petani', $l['petani_id'] ?? '', ['wajib' => true, 'cari' => 'petani/cari', 'pilihan' => $petani, 'kosong' => 'Ketik nama petani']) ?>
        <?= isian('nama', 'Nama lahan', $l['nama'] ?? '', ['wajib' => true, 'petunjuk' => 'Nama yang biasa dipakai, misalnya Sawah Kulon.']) ?>
        <?= isian('luas_ha', 'Luas (hektare)', untukIsian($l['luas_ha'] ?? null), ['wajib' => true, 'kolom' => 'col-md-4', 'angka' => 'ha']) ?>
        <?= isian('jenis', 'Jenis lahan', $l['jenis'] ?? '', ['wajib' => true, 'kolom' => 'col-md-4', 'pilihan' => pilihan(\App\Models\LahanModel::JENIS)]) ?>
        <?= isian('kepemilikan', 'Status kepemilikan', $l['kepemilikan'] ?? '', ['wajib' => true, 'kolom' => 'col-md-4', 'pilihan' => pilihan(\App\Models\LahanModel::KEPEMILIKAN)]) ?>
        <?= isian('komoditas_id', 'Komoditas utama', $l['komoditas_id'] ?? '', ['kolom' => 'col-md-4', 'pilihan' => $komoditas]) ?>
        <?= isian('desa', 'Desa atau kelurahan', $l['desa'] ?? '', ['wajib' => true, 'kolom' => 'col-md-4']) ?>
        <?= isian('kecamatan', 'Kecamatan', $l['kecamatan'] ?? '', ['wajib' => true, 'kolom' => 'col-md-4']) ?>
        <?= isian('latitude', 'Lintang', untukIsian($l['latitude'] ?? null, 7), ['kolom' => 'col-6 col-md-4', 'atribut' => 'autocomplete="off"']) ?>
        <?= isian('longitude', 'Bujur', untukIsian($l['longitude'] ?? null, 7), ['kolom' => 'col-6 col-md-4', 'atribut' => 'autocomplete="off"']) ?>
        <div class="col-md-4 d-flex flex-column justify-content-end"><button class="btn w-100" type="button" data-lokasi hidden><?= ikon('current-location') ?>Pakai lokasi HP saya</button><div class="form-hint" data-lokasi-pesan role="status">Koordinat boleh dikosongkan.</div></div>
        <div class="col-12"><div class="form-label" id="peta-label">Titik di peta</div><div id="peta-titik" class="peta peta-kecil" role="region" aria-labelledby="peta-label" data-pusat="<?= esc(json_encode($pusat), 'attr') ?>"></div><div class="form-hint">Ketuk peta untuk menaruh titik lahan. Lintang dan bujur terisi sendiri.</div></div>
        <?= isian('catatan', 'Catatan', $l['catatan'] ?? '', ['tipe' => 'textarea', 'kolom' => 'col-12']) ?>
    </div></div>
    <?= view('bagian/tombol', ['batal' => $batal]) ?>
</form>
<?= $this->endSection() ?>
<?= $this->section('skrip') ?><?= view('bagian/skrip-peta') ?><?= $this->endSection() ?>
