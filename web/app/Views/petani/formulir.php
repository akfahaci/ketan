<?php $batal = $p['id'] ? 'petani/' . $p['id'] : 'petani'; $this->setData(['kembali' => [$batal, $p['id'] ? 'Data petani' : 'Petani']]) ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('isi') ?>
<form class="card" method="post" action="<?= site_url('petani/simpan') ?>">
    <div class="card-body"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?: '' ?>"><div class="row g-3">
        <?= isian('nama', 'Nama lengkap', $p['nama'] ?? '', ['wajib' => true]) ?>
        <?= isian('nik', 'NIK', $p['nik'] ?? '', ['petunjuk' => '16 angka sesuai KTP. Boleh dikosongkan dulu.', 'atribut' => 'inputmode="numeric" maxlength="16" autocomplete="off"']) ?>
        <?= isian('jenis_kelamin', 'Jenis kelamin', $p['jenis_kelamin'] ?? '', ['wajib' => true, 'kolom' => 'col-md-4', 'pilihan' => pilihan(\App\Models\PetaniModel::KELAMIN)]) ?>
        <?= isian('tanggal_lahir', 'Tanggal lahir', $p['tanggal_lahir'] ?? '', ['tipe' => 'date', 'kolom' => 'col-md-4', 'atribut' => 'max="' . date('Y-m-d') . '"']) ?>
        <?= isian('no_hp', 'Nomor HP', $p['no_hp'] ?? '', ['tipe' => 'tel', 'kolom' => 'col-md-4']) ?>
        <?= isian('alamat', 'Alamat', $p['alamat'] ?? '', ['kolom' => 'col-12', 'petunjuk' => 'Dusun, RT/RW, atau nama jalan.']) ?>
        <?= isian('desa', 'Desa atau kelurahan', $p['desa'] ?? '', ['wajib' => true, 'kolom' => 'col-md-4']) ?>
        <?= isian('kecamatan', 'Kecamatan', $p['kecamatan'] ?? '', ['wajib' => true, 'kolom' => 'col-md-4']) ?>
        <?= isian('kabupaten', 'Kabupaten atau kota', $p['kabupaten'] ?? '', ['wajib' => true, 'kolom' => 'col-md-4']) ?>
        <?= isian('kelompok_id', 'Kelompok tani', $p['kelompok_id'] ?? '', ['pilihan' => $kelompok, 'kosong' => 'Tidak tergabung']) ?>
        <?= isian('status', 'Status', $p['status'], ['wajib' => true, 'pilihan' => pilihan(\App\Models\PetaniModel::STATUS)]) ?>
        <?= isian('catatan', 'Catatan', $p['catatan'] ?? '', ['tipe' => 'textarea', 'kolom' => 'col-12']) ?>
    </div></div>
    <?= view('bagian/tombol', ['batal' => $batal]) ?>
</form>
<?= $this->endSection() ?>
