<?php $staf = saya('peran') !== 'petani'; $batal = $m['id'] ? 'pemodalan/' . $m['id'] : 'pemodalan'; $this->setData(['kembali' => [$batal, 'Pemodalan']]) ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('isi') ?>
<form class="card" method="post" action="<?= site_url('pemodalan/simpan') ?>">
    <div class="card-body"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?: '' ?>"><div class="row g-3">
        <?php if ($staf): ?><?= isian('petani_id', 'Petani', $m['petani_id'] ?? '', ['wajib' => true, 'cari' => 'petani/cari', 'pilihan' => $petani, 'kosong' => 'Ketik nama petani']) ?><?php endif ?>
        <?= isian('lahan_id', 'Untuk lahan', $m['lahan_id'] ?? '', ['cari' => 'lahan/cari', 'pilihan' => $lahan, 'kosong' => 'Tidak khusus satu lahan', 'atribut' => $staf ? 'data-ikut="petani_id"' : '']) ?>
        <?= isian('sumber_id', 'Sumber modal', $m['sumber_id'] ?? '', ['wajib' => true, 'pilihan' => $sumber]) ?>
        <?= isian('skema', 'Skema', $m['skema'] ?? '', ['wajib' => true, 'pilihan' => pilihan(\App\Models\PemodalanModel::SKEMA), 'petunjuk' => 'Pinjaman dikembalikan dengan jasa, bagi hasil dibayar dari panen, hibah tidak dikembalikan.']) ?>
        <?= isian('tujuan', 'Tujuan penggunaan', $m['tujuan'] ?? '', ['wajib' => true, 'kolom' => 'col-12', 'petunjuk' => 'Misalnya benih dan pupuk untuk musim tanam ini.']) ?>
        <?= isian('jumlah_diajukan', 'Jumlah diajukan (Rp)', untukIsian($m['jumlah_diajukan'] ?? null, 0), ['wajib' => true, 'kolom' => 'col-md-4', 'angka' => 'rp']) ?>
        <?= isian('tenor_bulan', 'Jangka waktu (bulan)', $m['tenor_bulan'] ?? '', ['wajib' => true, 'kolom' => 'col-md-4', 'atribut' => 'inputmode="numeric"']) ?>
        <?php if ($staf): ?>
            <?= isian('persen', 'Jasa atau bagi hasil (%)', untukIsian($m['persen'], 2), ['kolom' => 'col-md-4', 'petunjuk' => 'Pinjaman: jasa untuk seluruh jangka waktu. Bagi hasil: bagian pemodal dari hasil panen.', 'atribut' => 'inputmode="decimal"']) ?>
            <?= isian('tanggal_pengajuan', 'Tanggal pengajuan', $m['tanggal_pengajuan'], ['tipe' => 'date', 'wajib' => true, 'kolom' => 'col-md-4', 'atribut' => 'max="' . date('Y-m-d') . '"']) ?>
        <?php endif ?>
    </div></div>
    <?= view('bagian/tombol', ['batal' => $batal, 'teks' => $m['id'] ? 'Simpan' : 'Kirim pengajuan']) ?>
</form>
<?= $this->endSection() ?>
