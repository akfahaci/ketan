<?php
use App\Libraries\Laporan;

$this->setData(['kembali' => ['laporan', 'Laporan']]);
$param = array_filter(['grup' => $s['grup']] + ($l['periode'] ? ['dari' => $s['dari'], 'sampai' => $s['sampai']] : []));
$unduh = static fn (string $f) => esc(site_url("laporan/{$jenis}") . '?' . http_build_query($param + ['unduh' => $f]), 'attr');
?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?>
<?php if ($baris): ?><a class="btn" href="<?= $unduh('csv') ?>"><?= ikon('download') ?>Excel</a><a class="btn btn-primary" href="<?= $unduh('pdf') ?>"><?= ikon('file-invoice') ?>PDF</a><?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="card">
    <form class="card-header laporan-saring" method="get">
        <div><label class="form-label" for="grup">Dikelompokkan menurut</label><select class="form-select" id="grup" name="grup" data-kirim><?php foreach ($l['grup'] as $k => $n): ?><option value="<?= $k ?>"<?= $k === $s['grup'] ? ' selected' : '' ?>><?= $n ?></option><?php endforeach ?></select></div>
        <?php if ($l['periode']): ?>
        <div><label class="form-label" for="dari"><?= $l['periode'] ?> dari</label><input class="form-control" type="date" id="dari" name="dari" value="<?= $s['dari'] ?>"></div>
        <div><label class="form-label" for="sampai">Sampai</label><input class="form-control" type="date" id="sampai" name="sampai" value="<?= $s['sampai'] ?>"></div>
        <button class="btn" type="submit">Tampilkan</button>
        <?php endif ?>
    </form>
    <?php if ($baris): ?>
    <table class="table card-table table-vcenter table-mobile-md">
        <thead><tr><th><?= $l['grup'][$s['grup']] ?></th><?php foreach ($l['kolom'] as [$n]): ?><th class="text-end"><?= $n ?></th><?php endforeach ?></tr></thead>
        <tbody>
        <?php foreach ($baris as $b): ?><tr><td data-label=""><b><?= esc($b['label']) ?></b></td><?php foreach ($l['kolom'] as $k => [$n, $j]): ?><td data-label="<?= $n ?>" class="text-md-end"><?= Laporan::tulis($b[$k], $j) ?></td><?php endforeach ?></tr><?php endforeach ?>
        <tr class="jumlah"><td data-label=""><b>Jumlah</b></td><?php foreach ($l['kolom'] as $k => [$n, $j]): ?><td data-label="<?= $n ?>" class="text-md-end"><b><?= Laporan::tulis($total[$k], $j) ?></b></td><?php endforeach ?></tr>
        </tbody>
    </table>
    <div class="card-footer text-secondary"><?= $periode ?></div>
    <?php else: ?><?= view('bagian/kosong', ['ikon' => $l['ikon'], 'teks' => $l['periode'] ? 'Tidak ada data pada periode ini' : 'Belum ada data']) ?><?php endif ?>
</div>
<?= $this->endSection() ?>
