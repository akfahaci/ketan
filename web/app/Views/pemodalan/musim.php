<?php
use App\Models\MusimModel;

$staf  = saya('peran') !== 'petani';
$batal = $m['id'] ? 'pemodalan/' . $m['id'] : 'musim/' . $musim['id'];
$this->setData(['kembali' => [$batal, $m['id'] ? 'Pemodalan' : 'Musim tanam']]);
?>
<?= $this->extend('kerangka') ?>
<?= $this->section('isi') ?>
<form class="card" method="post" action="<?= site_url('pemodalan/simpan') ?>">
    <div class="card-header"><div><h2 class="card-title"><?= esc($musim['komoditas']) ?>, <?= esc($musim['lahan']) ?></h2><div class="text-secondary"><?= esc($musim['petani']) ?>, mulai <?= tanggal($musim['tanggal_mulai']) ?></div></div></div>
    <div class="card-body"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?: '' ?>"><input type="hidden" name="musim_id" value="<?= $musim['id'] ?>">
        <p class="text-secondary">Isi modal untuk tahap yang membutuhkannya. Tahap yang dikosongkan bisa diajukan nanti.</p>
        <div class="row g-3" data-hitung>
            <?php foreach (MusimModel::TAHAP as $i => $n): if (! $sisa[$i]): continue; endif ?><?= isian("modal_{$i}", $n . ' (Rp)', untukIsian(($isi[$i] ?? 0) ?: null, 0), ['kolom' => 'col-md-4', 'angka' => 'rp', 'petunjuk' => 'Rencana ' . rupiah($rencana[$i]) . ($diajukan[$i] ? ', sudah diajukan ' . rupiah($diajukan[$i]) : '') . '.']) ?><?php endforeach ?>
            <?php if (! $sisa[1] && isset(session('salah')['modal_1'])): ?><div class="col-12 text-danger"><?= esc(session('salah')['modal_1']) ?></div><?php endif ?>
            <div class="col-12">Jumlah modal diajukan: <b data-total></b></div>
        </div>
        <hr>
        <div class="row g-3">
            <?= isian('sumber_id', 'Sumber modal', $m['sumber_id'] ?? '', ['wajib' => true, 'pilihan' => $sumber]) ?>
            <?= isian('skema', 'Skema', $m['skema'] ?? '', ['wajib' => true, 'pilihan' => pilihan(\App\Models\PemodalanModel::SKEMA), 'petunjuk' => 'Pinjaman dikembalikan dengan jasa, bagi hasil dibayar dari panen, hibah tidak dikembalikan.']) ?>
            <?= isian('tenor_bulan', 'Jangka waktu (bulan)', $m['tenor_bulan'] ?? '', ['wajib' => true, 'kolom' => 'col-md-4', 'atribut' => 'inputmode="numeric"'] + ($musim['rencana_panen'] ? ['petunjuk' => 'Rencana panen ' . tanggal($musim['rencana_panen']) . '.'] : [])) ?>
            <?php if ($staf): ?>
                <?= isian('persen', 'Jasa atau bagi hasil (%)', untukIsian($m['persen'], 2), ['kolom' => 'col-md-4', 'petunjuk' => 'Pinjaman: jasa untuk seluruh jangka waktu. Bagi hasil: bagian pemodal dari hasil panen.', 'atribut' => 'inputmode="decimal"']) ?>
                <?= isian('tanggal_pengajuan', 'Tanggal pengajuan', $m['tanggal_pengajuan'], ['tipe' => 'date', 'wajib' => true, 'kolom' => 'col-md-4', 'atribut' => 'max="' . date('Y-m-d') . '"']) ?>
            <?php endif ?>
        </div>
    </div>
    <?= view('bagian/tombol', ['batal' => $batal, 'teks' => $m['id'] ? 'Simpan' : 'Kirim pengajuan']) ?>
</form>
<?= $this->endSection() ?>
