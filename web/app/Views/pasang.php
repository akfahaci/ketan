<?= $this->extend('dasar') ?>
<?= $this->section('isi') ?>
<form class="card card-md" method="post" action="<?= site_url('pasang') ?>">
    <div class="card-body">
        <?= csrf_field() ?>
        <h1 class="h2">Pemasangan pertama</h1>
        <p class="text-secondary">Langkah ini membuat tabel basis data dan akun admin. Halaman ini tertutup sendiri setelah selesai.</p>
        <?php if ($masalah): ?><div class="alert alert-danger" role="alert"><?= esc($masalah) ?></div><?php endif ?>
        <?php if (! $adaKode): ?><div class="alert alert-warning" role="alert">Isi dulu <code>ketan.kodePasang</code> di berkas .env, lalu muat ulang halaman ini.</div><?php endif ?>
        <div class="row g-3">
            <?= isian('kode', 'Kode pemasangan', null, ['wajib' => true, 'kolom' => 'col-12', 'petunjuk' => 'Sama dengan ketan.kodePasang di berkas .env.', 'atribut' => 'autocomplete="off" autocapitalize="none"']) ?>
            <?= isian('nama', 'Nama admin', null, ['wajib' => true, 'kolom' => 'col-12', 'atribut' => 'autocomplete="name"']) ?>
            <?= isian('email', 'Email admin', null, ['tipe' => 'email', 'wajib' => true, 'kolom' => 'col-12', 'atribut' => 'autocomplete="username"']) ?>
            <?= isian('sandi', 'Kata sandi', null, ['tipe' => 'password', 'wajib' => true, 'petunjuk' => 'Minimal 8 karakter.', 'atribut' => 'autocomplete="new-password"']) ?>
            <?= isian('sandi_ulang', 'Ulangi kata sandi', null, ['tipe' => 'password', 'wajib' => true, 'atribut' => 'autocomplete="new-password"']) ?>
            <div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="contoh" value="1"><span class="form-check-label">Isi dengan data contoh<span class="form-check-description">Hanya untuk mencoba. Jangan dicentang bila akan langsung memasukkan data sungguhan.</span></span></label></div>
        </div>
        <button class="btn btn-primary w-100 mt-4" type="submit">Pasang KETAN</button>
    </div>
</form>
<?= $this->endSection() ?>
