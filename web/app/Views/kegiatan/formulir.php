<?php $this->setData(['kembali' => ['kegiatan', 'Dokumentasi kegiatan']]); $salah = session('salah')['foto'] ?? null ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('isi') ?>
<form class="card" method="post" action="<?= site_url('kegiatan/simpan') ?>" enctype="multipart/form-data">
    <div class="card-body"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $k['id'] ?: '' ?>"><div class="row g-3">
        <?= isian('judul', 'Nama kegiatan', $k['judul'] ?? '', ['wajib' => true, 'atribut' => 'maxlength="120" placeholder="Misalnya: Tanam serempak musim hujan"']) ?>
        <?= isian('jenis', 'Jenis kegiatan', $k['jenis'] ?? '', ['wajib' => true, 'kolom' => 'col-md-3', 'pilihan' => pilihan(\App\Models\KegiatanModel::JENIS)]) ?>
        <?= isian('tanggal', 'Tanggal', $k['tanggal'], ['tipe' => 'date', 'wajib' => true, 'kolom' => 'col-md-3', 'atribut' => 'max="' . date('Y-m-d') . '"']) ?>
        <?php if ($staf): ?>
        <?= isian('petani_id', 'Petani', $k['petani_id'], ['cari' => 'petani/cari', 'pilihan' => $petani, 'kosong' => 'Ketik nama petani', 'petunjuk' => 'Untuk kegiatan satu petani.']) ?>
        <?= isian('kelompok_id', 'Atau kelompok tani', $k['petani_id'] ? '' : $k['kelompok_id'], ['pilihan' => $kelompok, 'kosong' => 'Bukan kegiatan kelompok', 'petunjuk' => 'Untuk kegiatan bersama. Isi salah satu saja.']) ?>
        <?php endif ?>
        <?= isian('lahan_id', 'Lahan', $k['lahan_id'], ['cari' => 'lahan/cari', 'pilihan' => $lahan, 'kosong' => 'Tidak khusus satu lahan', 'kolom' => 'col-12', 'atribut' => $staf ? 'data-ikut="petani_id"' : '']) ?>
        <?= isian('uraian', 'Uraian', $k['uraian'] ?? '', ['tipe' => 'textarea', 'kolom' => 'col-12']) ?>
        <div class="col-12">
            <label class="form-label" for="foto">Foto</label>
            <input class="form-control<?= $salah ? ' is-invalid' : '' ?>" type="file" id="foto" name="foto[]" accept="image/*" multiple data-foto="<?= \App\Libraries\Foto::MAKS_KEGIATAN - (int) $k['jumlah_foto'] ?>" aria-describedby="foto-pesan">
            <div class="form-hint" id="foto-pesan" role="status">Paling banyak <?= \App\Libraries\Foto::MAKS_KEGIATAN ?> foto per kegiatan. Foto dikecilkan otomatis sebelum dikirim.</div>
            <?php if ($salah): ?><div class="invalid-feedback d-block"><?= esc($salah) ?></div><?php endif ?>
            <div class="foto-pratinjau" id="foto-pratinjau"></div>
        </div>
    </div></div>
    <?= view('bagian/tombol', ['batal' => $k['id'] ? 'kegiatan/' . $k['id'] : 'kegiatan']) ?>
</form>
<?= $this->endSection() ?>
