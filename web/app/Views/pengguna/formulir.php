<?php $this->setData(['kembali' => ['pengguna', 'Pengguna']]) ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('isi') ?>
<form class="card" method="post" action="<?= site_url('pengguna/simpan') ?>">
    <div class="card-body"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?: '' ?>"><div class="row g-3">
        <?= isian('nama', 'Nama', $u['nama'] ?? '', ['wajib' => true]) ?>
        <?= isian('email', 'Email', $u['email'] ?? '', ['tipe' => 'email', 'wajib' => true, 'atribut' => 'autocomplete="off"']) ?>
        <?= isian('peran', 'Peran', $u['peran'], ['wajib' => true, 'pilihan' => \App\Models\PenggunaModel::PERAN, 'petunjuk' => 'Petugas mengisi data. Admin juga memutuskan modal, menghapus, dan mengatur pengguna. Petani hanya melihat datanya sendiri.']) ?>
        <?= isian('petani_id', 'Data petani', $u['petani_id'] ?? '', ['cari' => 'petani/cari', 'pilihan' => $petani, 'kosong' => 'Ketik nama petani', 'petunjuk' => 'Hanya untuk peran petani.']) ?>
        <?= isian('sandi', $u['id'] ? 'Kata sandi baru' : 'Kata sandi', null, ['tipe' => 'password', 'wajib' => ! $u['id'], 'petunjuk' => $u['id'] ? 'Kosongkan bila tidak diganti.' : 'Minimal 8 karakter.', 'atribut' => 'autocomplete="new-password"']) ?>
        <?= isian('sandi_ulang', 'Ulangi kata sandi', null, ['tipe' => 'password', 'wajib' => ! $u['id'], 'atribut' => 'autocomplete="new-password"']) ?>
        <?= isian('aktif', 'Status', $u['aktif'], ['wajib' => true, 'pilihan' => ['1' => 'Aktif', '0' => 'Nonaktif, tidak bisa masuk']]) ?>
    </div></div>
    <?= view('bagian/tombol', ['batal' => 'pengguna']) ?>
</form>
<?= $this->endSection() ?>
