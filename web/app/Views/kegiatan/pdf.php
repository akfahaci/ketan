<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Kegiatan tani</title>
<style>
@page{margin:36px 40px 50px}
body{font-family:Helvetica,sans-serif;font-size:10px;color:#24122a}
.kop{border-bottom:2px solid #35163a;padding-bottom:8px;margin-bottom:14px}
.kop b{font-size:15px;color:#35163a}
h1{font-size:15px;margin:0 0 3px}h2{font-size:12px;margin:0 0 2px}
p{margin:0 0 8px;color:#55465a}
.k{border-bottom:1px solid #d9d3dc;padding-bottom:8px;margin-bottom:12px}
.foto td{width:50%;padding:0 6px 6px 0;vertical-align:top}.foto img{max-width:240px;max-height:180px}
.foto tr,h2,.ket{page-break-inside:avoid}h2,.ket{page-break-after:avoid}
</style></head><body>
<div class="kop"><b><?= esc($instansi ?: 'KETAN') ?></b><br>Sistem Informasi Ketahanan Pangan</div>
<h1>Dokumentasi kegiatan tani<?= $untuk ? ': ' . esc($untuk) : '' ?></h1>
<p><?= count($data) ?> kegiatan. Dicetak <?= tanggal(date('Y-m-d')) . date(' H.i') ?> oleh <?= esc(saya('nama')) ?>.</p>
<?php foreach ($data as $k): $foto = array_values(array_filter(array_column(\App\Libraries\Foto::milik($k['sumber'], (int) $k['id']), 'berkas'), static fn ($f) => is_file(\App\Libraries\Foto::jalur($f)))) ?>
<div class="k">
    <h2><?= esc($k['judul']) ?></h2>
    <p class="ket"><?= tanggal($k['tanggal']) ?>, <?= esc($k['jenis']) ?>. <?= $k['petani'] ? esc($k['petani']) . ($k['kelompok'] ? ' (' . esc($k['kelompok']) . ')' : '') : 'Kelompok ' . esc($k['kelompok']) ?><?= $k['lahan'] ? '. Lahan ' . esc($k['lahan']) : '' ?></p>
    <?php if ($k['uraian']): ?><p><?= nl2br(esc($k['uraian'])) ?></p><?php endif ?>
    <?php if ($foto): ?><table class="foto"><?php foreach (array_chunk(array_slice($foto, 0, 4), 2) as $dua): ?><tr><?php foreach ($dua as $f): ?><td><img src="data:image/jpeg;base64,<?= base64_encode(file_get_contents(\App\Libraries\Foto::jalur($f))) ?>"></td><?php endforeach ?></tr><?php endforeach ?></table><?php endif ?>
    <?php if (count($foto) > 4): ?><p><?= count($foto) - 4 ?> foto lain bisa dilihat di KETAN.</p><?php endif ?>
</div>
<?php endforeach ?>
</body></html>
