<?php use App\Libraries\Laporan; ?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title><?= esc($judul) ?></title>
<style>
@page{margin:36px 40px 50px}
body{font-family:Helvetica,sans-serif;font-size:10px;color:#24122a}
.kop{border-bottom:2px solid #35163a;padding-bottom:8px;margin-bottom:14px}
.kop b{font-size:15px;color:#35163a}
h1{font-size:15px;margin:0 0 3px}
p{margin:0 0 12px;color:#55465a}
table{width:100%;border-collapse:collapse}
thead{display:table-header-group}
th{background:#eef2e6;text-align:left;font-size:9px}
th,td{padding:5px 6px;border-bottom:1px solid #d9d3dc}
tr{page-break-inside:avoid}
.n{text-align:right;white-space:nowrap}
.jumlah td{border-top:1.5px solid #35163a;font-weight:bold}
.rincian-laba .bagian td{font-weight:bold;padding-top:9px}.rincian-laba .butir td:first-child{padding-left:18px}.catatan{margin:10px 0 18px}
</style></head><body>
<div class="kop"><b><?= esc($instansi ?: 'KETAN') ?></b><br>Sistem Informasi Ketahanan Pangan</div>
<h1><?= esc($judul) ?><?= $untuk ? ', ' . esc($untuk) . ',' : '' ?> menurut <?= mb_strtolower($l['grup'][$s['grup']]) ?></h1>
<p><?= $l['periode'] ? $l['periode'] . ' ' : '' ?><?= $periode ?>. Dicetak <?= tanggal(date('Y-m-d')) . date(' H.i') ?> oleh <?= esc(saya('nama')) ?>.</p>
<?php if ($rincian): ?><?= view('laporan/rincian', ['r' => $rincian, 'n' => 'n', 'kelas' => 'rincian-laba']) ?><p class="catatan"><?= Laporan::CATATAN_LABA ?></p><?php endif ?>
<table>
<thead><tr><th><?= $l['grup'][$s['grup']] ?></th><?php foreach ($l['kolom'] as [$n]): ?><th class="n"><?= $n ?></th><?php endforeach ?></tr></thead>
<tbody>
<?php foreach ($baris as $b): ?><tr><td><?= esc($b['label']) ?></td><?php foreach ($l['kolom'] as $k => [$n, $j]): ?><td class="n"><?= Laporan::tulis($b[$k], $j) ?></td><?php endforeach ?></tr>
<?php endforeach ?>
<tr class="jumlah"><td>Jumlah</td><?php foreach ($l['kolom'] as $k => [$n, $j]): ?><td class="n"><?= Laporan::tulis($total[$k], $j) ?></td><?php endforeach ?></tr>
</tbody></table>
</body></html>
