<?php $this->setData(['kembali' => ['kas', 'Kas modal']]) ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('isi') ?>
<form class="card sempit" method="post" action="<?= site_url('kas/simpan') ?>">
    <div class="card-body"><?= csrf_field() ?><p class="text-secondary">Saldo sekarang <?= rupiah($saldo) ?>. Pencairan dan pembayaran petani tercatat sendiri dari halaman pemodalan.</p><div class="row g-3">
        <?= isian('jenis', 'Jenis', 'Modal masuk', ['wajib' => true, 'pilihan' => pilihan(\App\Models\KasModel::JENIS), 'petunjuk' => 'Modal keluar untuk uang kas yang ditarik kembali, bukan pencairan ke petani.']) ?>
        <?= isian('tanggal', 'Tanggal', date('Y-m-d'), ['tipe' => 'date', 'wajib' => true, 'atribut' => 'max="' . date('Y-m-d') . '"']) ?>
        <?= isian('jumlah', 'Jumlah (Rp)', '', ['wajib' => true, 'kolom' => 'col-12', 'angka' => 'rp']) ?>
        <?= isian('keterangan', 'Keterangan', '', ['kolom' => 'col-12', 'atribut' => 'maxlength="200"']) ?>
    </div></div>
    <?= view('bagian/tombol', ['batal' => 'kas']) ?>
</form>
<?= $this->endSection() ?>
