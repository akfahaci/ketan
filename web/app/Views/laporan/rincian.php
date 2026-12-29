<?php /** Rincian laba rugi untuk layar dan PDF. $n: kelas kolom angka. */ $masuk = array_sum($r['pendapatan']); $keluar = array_sum($r['biaya']); ?>
<table class="<?= $kelas ?>"><tbody>
<tr class="bagian"><td colspan="2">Nilai panen</td></tr>
<?php foreach ($r['pendapatan'] as $k => $v): ?><tr class="butir"><td><?= esc($k) ?></td><td class="<?= $n ?>"><?= rupiah($v) ?></td></tr><?php endforeach ?>
<?php if ($r['tanpaHarga']): ?><tr class="butir"><td colspan="2"><?= $r['tanpaHarga'] ?> catatan panen belum diisi harga, jadi nilainya belum dihitung.</td></tr><?php endif ?>
<tr class="jumlah"><td><b>Jumlah nilai panen</b></td><td class="<?= $n ?>"><b><?= rupiah($masuk) ?></b></td></tr>
<tr class="bagian"><td colspan="2">Biaya usaha tani</td></tr>
<?php foreach ($r['biaya'] as $k => $v): ?><tr class="butir"><td><?= esc($k) ?></td><td class="<?= $n ?>"><?= rupiah($v) ?></td></tr><?php endforeach ?>
<?php if (! $r['biaya']): ?><tr class="butir"><td colspan="2">Belum ada biaya yang dicatat pada periode ini.</td></tr><?php endif ?>
<tr class="jumlah"><td><b>Jumlah biaya</b></td><td class="<?= $n ?>"><b><?= rupiah($keluar) ?></b></td></tr>
<tr class="jumlah"><td><b><?= $masuk < $keluar ? 'Rugi' : 'Laba' ?></b></td><td class="<?= $n ?><?= $masuk < $keluar ? ' text-danger' : '' ?>"><b><?= rupiah(abs($masuk - $keluar)) ?></b></td></tr>
</tbody></table>
