<?php $this->setData(['kembali' => ['biaya', 'Biaya usaha tani']]) ?>
<?= $this->extend('kerangka') ?>
<?php if ($b['id']): ?><?= $this->section('aksi') ?><?= view('bagian/hapus', ['ke' => "biaya/{$b['id']}/hapus", 'tanya' => 'Hapus catatan biaya ini?']) ?><?= $this->endSection() ?><?php endif ?>
<?= $this->section('isi') ?>
<form class="card" method="post" action="<?= site_url('biaya/simpan') ?>" enctype="multipart/form-data">
    <div class="card-body"><?= csrf_field() ?><?= view('musim/asal') ?><input type="hidden" name="id" value="<?= $b['id'] ?: '' ?>"><div class="row g-3">
        <?= isian('lahan_id', 'Lahan', $b['lahan_id'] ?? '', ['wajib' => true, 'cari' => 'lahan/cari', 'pilihan' => $lahan, 'kosong' => 'Ketik nama lahan atau petani']) ?>
        <?= isian('komoditas_id', 'Untuk komoditas', $b['komoditas_id'] ?? '', ['pilihan' => $komoditas, 'kosong' => 'Tidak untuk komoditas tertentu']) ?>
        <?= isian('jenis', 'Jenis biaya', $b['jenis'] ?? '', ['wajib' => true, 'kolom' => 'col-md-4', 'pilihan' => pilihan(\App\Models\BiayaModel::JENIS)]) ?>
        <?= isian('jumlah', 'Jumlah (Rp)', untukIsian($b['jumlah'] ?? null, 0), ['wajib' => true, 'kolom' => 'col-md-4', 'angka' => 'rp']) ?>
        <?= isian('tanggal', 'Tanggal', $b['tanggal'], ['tipe' => 'date', 'wajib' => true, 'kolom' => 'col-md-4', 'atribut' => 'max="' . date('Y-m-d') . '"']) ?>
        <?= isian('tahap', 'Tahap pertanian', $b['tahap'] ?? '', ['pilihan' => \App\Models\MusimModel::TAHAP, 'kosong' => 'Menurut tanggalnya']) ?>
        <?= isian('catatan', 'Catatan', $b['catatan'] ?? '', [ 'atribut' => 'maxlength="200" placeholder="Misalnya: urea 3 sak"']) ?>
        <?= view('foto/isian', ['ada' => $foto]) ?>
    </div></div>
    <?= view('bagian/tombol', ['batal' => 'biaya', 'lagi' => ! $b['id']]) ?>
</form>
<?= $this->endSection() ?>
