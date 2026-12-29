<?php $this->setData(['kembali' => ['panen', 'Hasil panen']]) ?>
<?= $this->extend('kerangka') ?>
<?php if ($h['id']): ?><?= $this->section('aksi') ?><?= view('bagian/hapus', ['ke' => "panen/{$h['id']}/hapus", 'tanya' => 'Hapus catatan panen ini?']) ?><?= $this->endSection() ?><?php endif ?>
<?= $this->section('isi') ?>
<form class="card" method="post" action="<?= site_url('panen/simpan') ?>" enctype="multipart/form-data">
    <div class="card-body"><?= csrf_field() ?><?= view('musim/asal') ?><input type="hidden" name="id" value="<?= $h['id'] ?: '' ?>"><div class="row g-3">
        <?= isian('lahan_id', 'Lahan', $h['lahan_id'] ?? '', ['wajib' => true, 'cari' => 'lahan/cari', 'pilihan' => $lahan, 'kosong' => 'Ketik nama lahan atau petani']) ?>
        <?= isian('komoditas_id', 'Komoditas', $h['komoditas_id'] ?? '', ['wajib' => true, 'pilihan' => $komoditas]) ?>
        <?= isian('tanggal_tanam', 'Tanggal tanam', $h['tanggal_tanam'] ?? '', ['tipe' => 'date', 'kolom' => 'col-md-4', 'atribut' => 'max="' . date('Y-m-d') . '"']) ?>
        <?= isian('tanggal_panen', 'Tanggal panen', $h['tanggal_panen'], ['tipe' => 'date', 'wajib' => true, 'kolom' => 'col-md-4', 'atribut' => 'max="' . date('Y-m-d') . '"']) ?>
        <?= isian('luas_panen_ha', 'Luas yang dipanen (hektare)', untukIsian($h['luas_panen_ha'] ?? null), ['wajib' => true, 'kolom' => 'col-md-4', 'angka' => 'ha']) ?>
        <?= isian('jumlah_kg', 'Jumlah hasil (kg)', untukIsian($h['jumlah_kg'] ?? null, 2), ['wajib' => true, 'kolom' => 'col-md-4', 'angka' => 'kg']) ?>
        <?= isian('mutu', 'Mutu', $h['mutu'] ?? '', ['kolom' => 'col-md-4', 'pilihan' => pilihan(\App\Models\PanenModel::MUTU), 'kosong' => 'Belum dinilai']) ?>
        <?= isian('harga_per_kg', 'Harga jual per kg (Rp)', untukIsian($h['harga_per_kg'] ?? null, 0), ['kolom' => 'col-md-4', 'angka' => 'rp']) ?>
        <?= isian('catatan', 'Catatan', $h['catatan'] ?? '', ['tipe' => 'textarea', 'kolom' => 'col-12']) ?>
        <?= view('foto/isian', ['ada' => $foto]) ?>
    </div></div>
    <?= view('bagian/tombol', ['batal' => 'panen']) ?>
</form>
<?= $this->endSection() ?>
