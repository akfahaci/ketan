<?php $this->setData(['kembali' => $m['id'] ? ['musim/' . $m['id'], 'Musim tanam'] : ['musim', 'Musim tanam']]) ?>
<?= $this->extend('kerangka') ?>
<?php if ($m['id']): ?><?= $this->section('aksi') ?><?= view('bagian/hapus', ['ke' => "musim/{$m['id']}/hapus", 'tanya' => 'Hapus musim ini? Catatannya tetap ada.']) ?><?= $this->endSection() ?><?php endif ?>
<?= $this->section('isi') ?>
<form class="card" method="post" action="<?= site_url('musim/simpan') ?>">
    <div class="card-body"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?: '' ?>"><div class="row g-3">
        <?= isian('lahan_id', 'Lahan', $m['lahan_id'], ['wajib' => true, 'cari' => 'lahan/cari', 'pilihan' => $lahan, 'kosong' => 'Ketik nama lahan atau petani']) ?>
        <?= isian('komoditas_id', 'Komoditas', $m['komoditas_id'] ?? '', ['wajib' => true, 'pilihan' => $komoditas]) ?>
        <?= isian('tanggal_mulai', 'Mulai perencanaan', $m['tanggal_mulai'], ['tipe' => 'date', 'wajib' => true, 'kolom' => 'col-md-4', 'atribut' => 'max="' . date('Y-m-d') . '"', 'petunjuk' => $dari ? 'Diambil dari catatan pertama di lahan ini.' : 'Catatan di lahan ini sejak tanggal tersebut masuk ke musim ini.']) ?>
        <?= isian('rencana_tanam', 'Rencana tanam', $m['rencana_tanam'] ?? '', ['tipe' => 'date', 'kolom' => 'col-md-4']) ?>
        <?= isian('rencana_panen', 'Rencana panen', $m['rencana_panen'] ?? '', ['tipe' => 'date', 'kolom' => 'col-md-4']) ?>
        <?= isian('target_kg', 'Target hasil (kg)', untukIsian($m['target_kg'] ?? null, 2), ['angka' => 'kg']) ?>
        <?= isian('rencana_biaya', 'Rencana biaya (Rp)', untukIsian($m['rencana_biaya'] ?? null, 0), ['angka' => 'rp']) ?>
        <?php if ($m['id']): ?><?= isian('tanggal_selesai', 'Tanggal selesai', $m['tanggal_selesai'] ?? '', ['tipe' => 'date', 'kolom' => 'col-md-4', 'petunjuk' => 'Kosongkan bila musim ini masih berjalan.', 'atribut' => 'max="' . date('Y-m-d') . '"']) ?><?php endif ?>
        <?= isian('catatan', 'Catatan rencana', $m['catatan'] ?? '', ['tipe' => 'textarea', 'kolom' => 'col-12']) ?>
    </div></div>
    <?= view('bagian/tombol', ['batal' => $m['id'] ? 'musim/' . $m['id'] : 'musim', 'teks' => $m['id'] ? 'Simpan' : 'Mulai musim tanam']) ?>
</form>
<?= $this->endSection() ?>
