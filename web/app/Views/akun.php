<?= $this->extend('kerangka') ?>
<?= $this->section('isi') ?>
<form class="card sempit" method="post" action="<?= site_url('akun') ?>">
    <div class="card-header"><div><h2 class="card-title"><?= esc($p['nama']) ?></h2><div class="card-subtitle"><?= esc($p['email']) ?>, <?= \App\Models\PenggunaModel::PERAN[$p['peran']] ?></div></div></div>
    <div class="card-body"><?= csrf_field() ?><div class="row g-3">
        <?= isian('sandi_lama', 'Kata sandi sekarang', null, ['tipe' => 'password', 'wajib' => true, 'kolom' => 'col-12', 'atribut' => 'autocomplete="current-password"']) ?>
        <?= isian('sandi', 'Kata sandi baru', null, ['tipe' => 'password', 'wajib' => true, 'petunjuk' => 'Minimal 8 karakter.', 'atribut' => 'autocomplete="new-password"']) ?>
        <?= isian('sandi_ulang', 'Ulangi kata sandi baru', null, ['tipe' => 'password', 'wajib' => true, 'atribut' => 'autocomplete="new-password"']) ?>
    </div></div>
    <?= view('bagian/tombol', ['batal' => '/', 'teks' => 'Ganti kata sandi']) ?>
</form>
<?= $this->endSection() ?>
