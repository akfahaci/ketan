<?php
use App\Libraries\Laporan;

$staf = saya('peran') !== 'petani';
$this->setData($staf ? ['kembali' => ['laporan', 'Laporan']] : []);
$param = array_filter(['grup' => $s['grup'], 'petani_id' => $s['petani_id'], 'kelompok_id' => $s['kelompok_id']] + ($l['periode'] ? ['dari' => $s['dari'], 'sampai' => $s['sampai']] : []));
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
        <?php if ($rincian && $staf): ?>
        <div><label class="form-label" for="kelompok_id">Kelompok tani</label><select class="form-select" id="kelompok_id" name="kelompok_id" data-kirim><option value="">Semua kelompok</option><?php foreach ($kelompok as $k => $n): ?><option value="<?= $k ?>"<?= (string) $k === $s['kelompok_id'] ? ' selected' : '' ?>><?= esc($n) ?></option><?php endforeach ?></select></div>
        <div><label class="form-label" for="petani_id">Petani</label><select class="form-select" id="petani_id" name="petani_id" data-cari="<?= site_url('petani/cari') ?>"><option value="">Semua petani</option><?php foreach ($petani as $k => $n): ?><option value="<?= $k ?>" selected><?= esc($n) ?></option><?php endforeach ?></select></div>
        <?php endif ?>
        <?php if ($l['periode']): ?>
        <div><label class="form-label" for="dari"><?= $l['periode'] ?> dari</label><input class="form-control" type="date" id="dari" name="dari" value="<?= $s['dari'] ?>"></div>
        <div><label class="form-label" for="sampai">Sampai</label><input class="form-control" type="date" id="sampai" name="sampai" value="<?= $s['sampai'] ?>"></div>
        <button class="btn" type="submit">Tampilkan</button>
        <?php endif ?>
    </form>
    <?php if ($baris): ?>
    <?php if ($rincian): ?><?= view('laporan/rincian', ['r' => $rincian, 'n' => 'text-end', 'kelas' => 'table card-table rincian-laba']) ?><?php endif ?>
    <table class="table card-table table-vcenter table-mobile-md">
        <thead><tr><th><?= $l['grup'][$s['grup']] ?></th><?php foreach ($l['kolom'] as [$n]): ?><th class="text-end"><?= $n ?></th><?php endforeach ?></tr></thead>
        <tbody>
        <?php foreach ($baris as $b): ?><tr><td data-label=""><b><?= esc($b['label']) ?></b></td><?php foreach ($l['kolom'] as $k => [$n, $j]): ?><td data-label="<?= $n ?>" class="text-md-end<?= $b[$k] < 0 ? ' text-danger' : '' ?>"><?= Laporan::tulis($b[$k], $j) ?></td><?php endforeach ?></tr><?php endforeach ?>
        <tr class="jumlah"><td data-label=""><b>Jumlah</b></td><?php foreach ($l['kolom'] as $k => [$n, $j]): ?><td data-label="<?= $n ?>" class="text-md-end"><b><?= Laporan::tulis($total[$k], $j) ?></b></td><?php endforeach ?></tr>
        </tbody>
    </table>
    <div class="card-footer text-secondary"><?= $periode ?><?php if ($rincian): ?>. <?= Laporan::CATATAN_LABA ?><?php endif ?></div>
    <?php else: ?><?= view('bagian/kosong', ['ikon' => $l['ikon'], 'teks' => $l['periode'] ? 'Tidak ada data pada periode ini' : 'Belum ada data']) ?><?php endif ?>
</div>
<?= $this->endSection() ?>
