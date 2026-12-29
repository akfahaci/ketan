<?= $this->extend('dasar') ?>
<?= $this->section('isi') ?>
<form class="card card-md" method="post" action="<?= site_url('masuk') ?>">
    <div class="card-body">
        <?= csrf_field() ?>
        <h1 class="h2 mb-4">Masuk ke akun Anda</h1>
        <div class="row g-3">
            <?= isian('email', 'Email', null, ['tipe' => 'email', 'wajib' => true, 'kolom' => 'col-12', 'atribut' => 'autocomplete="username" autocapitalize="none"']) ?>
            <?= isian('sandi', 'Kata sandi', null, ['tipe' => 'password', 'wajib' => true, 'kolom' => 'col-12', 'atribut' => 'autocomplete="current-password"']) ?>
        </div>
        <button class="btn btn-primary w-100 mt-4" type="submit">Masuk</button>
        <p class="text-secondary mt-3 mb-0">Belum punya akun atau lupa kata sandi? Hubungi admin KETAN di wilayah Anda.</p>
    </div>
</form>
<?= $this->endSection() ?>
