<?php
use App\Models\MusimModel;

$staf    = saya('peran') !== 'petani';
$kini    = (int) $m['tahap'];
$selesai = $kini === MusimModel::SELESAI;
$telat   = MusimModel::terlambat($m);
$laba    = $isi['nilai'] - $isi['biaya'];
$catat   = static fn (string $ke, array $isi) => esc(site_url($ke) . '?' . http_build_query($isi + ['lahan_id' => $m['lahan_id'], 'musim' => $m['id']]), 'attr');
$tombol  = [1 => ['Perencanaan'], 2 => ['Olah tanah', 'Penyemaian'], 3 => ['Tanam'], 4 => ['Pemupukan', 'Penyiangan', 'Pengendalian hama', 'Pengairan'], 5 => [], 6 => ['Pascapanen']];
$this->setData(['kembali' => ['musim', 'Musim tanam']]);
?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?>
<?php if ($staf): ?><a class="btn" href="<?= site_url("musim/{$m['id']}/ubah") ?>"><?= ikon('edit') ?>Ubah rencana</a><?php endif ?>
<?php if ($bisaAjukan): ?><a class="btn btn-primary" href="<?= site_url('pemodalan/tambah?musim_id=' . $m['id']) ?>"><?= ikon('coin') ?>Ajukan modal</a><?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="row row-cards">
    <div class="col-lg-7"><div class="card">
        <div class="card-header"><h2 class="card-title"><?= $selesai ? 'Selesai ' . tanggal($m['tanggal_selesai']) : 'Tahap ' . $kini . ' dari 6: ' . MusimModel::TAHAP[$kini] ?></h2><?php if ($telat): ?><div class="card-actions"><span class="badge bg-red-lt"><?= $telat ?></span></div><?php endif ?></div>
        <ol class="alur">
            <?php foreach (MusimModel::TAHAP as $i => $nama): $c = $isi['tahap'][$i]; $keadaan = $i < $kini ? 'lewat' : ($i === $kini ? 'kini' : 'nanti') ?>
            <li class="<?= $keadaan ?>"<?= $i === $kini ? ' aria-current="step"' : '' ?>>
                <div class="alur-kepala"><h3><?= $nama ?></h3><span class="text-secondary"><?php if ($c): $a = tanggal($c[0]['tanggal']); $z = tanggal(end($c)['tanggal']) ?><?= $a === $z ? $a : "{$a} sampai {$z}" ?><?php elseif ($i === 1): ?><?= tanggal($m['tanggal_mulai']) ?><?php elseif ($i < $kini): ?>Tidak dicatat<?php elseif ($i === 3 && $m['rencana_tanam']): ?>Rencana <?= tanggal($m['rencana_tanam']) ?><?php elseif ($i === 5 && $m['rencana_panen']): ?>Rencana <?= tanggal($m['rencana_panen']) ?><?php endif ?></span></div>
                <?php if ($i === 1): ?><p class="alur-rencana"><?= esc($m['komoditas']) ?> di lahan <?= desimal($m['luas_ha'], 4) ?> ha<?= $m['target_kg'] ? ', target ' . berat($m['target_kg']) : '' ?>.<?= $m['catatan'] ? '<br>' . nl2br(esc($m['catatan'])) : '' ?></p><?php endif ?>
                <?php $b = $isi['biayaTahap'][$i]; if ($rencana[$i] || $b): ?><p class="alur-rencana">Biaya <b<?= $rencana[$i] && $b > $rencana[$i] ? ' class="text-danger"' : '' ?>><?= rupiah($b) ?></b><?= $rencana[$i] ? ' dari rencana ' . rupiah($rencana[$i]) : ', tanpa rencana' ?>.<?= $diajukan[$i] ? ' Modal diajukan ' . rupiah($diajukan[$i]) . '.' : '' ?></p><?php endif ?>
                <?php if ($c): ?><ul><?php foreach ($c as $x): ?><li><a href="<?= site_url("{$x['sumber']}/{$x['id']}") ?>"><?= esc($x['judul']) ?></a> <span class="text-secondary"><?= tanggal($x['tanggal']) ?><?= $x['ket'] === $x['judul'] ? '' : ', ' . esc($x['ket']) ?><?= $x['foto'] ? ', ' . $x['foto'] . ' foto' : '' ?></span></li><?php endforeach ?></ul><?php endif ?>
                <?php if (! $selesai): ?><div class="btn-list"><?php foreach ($tombol[$i] as $j): ?><a class="btn btn-sm" href="<?= $catat('kegiatan/tambah', ['petani_id' => $m['petani_id'], 'jenis' => $j]) ?>"><?= ikon('plus') ?><?= $j ?></a><?php endforeach ?><?php if ($i === 5): ?><a class="btn btn-sm" href="<?= $catat('panen/tambah', []) ?>"><?= ikon('plus') ?>Catat hasil panen</a><?php endif ?><a class="btn btn-sm" href="<?= $catat('biaya/tambah', ['tahap' => $i]) ?>"><?= ikon('plus') ?>Biaya</a></div><?php endif ?>
            </li>
            <?php endforeach ?>
        </ol>
        <?php if (! $selesai): ?>
        <form class="card-footer susun" method="post" action="<?= site_url("musim/{$m['id']}/selesai") ?>"<?= $isi['kg'] ? '' : ' data-yakin="Belum ada hasil panen. Tetap selesaikan?"' ?>><?= csrf_field() ?><?= isian('tanggal_selesai', 'Tanggal selesai', date('Y-m-d'), ['tipe' => 'date', 'wajib' => true, 'kolom' => '', 'atribut' => 'max="' . date('Y-m-d') . '"']) ?><button class="btn" type="submit"><?= ikon('check') ?>Selesaikan musim ini</button></form>
        <?php endif ?>
    </div></div>
    <div class="col-lg-5">
        <div class="card"><div class="card-body"><dl class="rincian">
            <dt>Petani</dt><dd><a href="<?= site_url('petani/' . $m['petani_id']) ?>"><?= esc($m['petani']) ?></a></dd>
            <dt>Lahan</dt><dd><a href="<?= site_url('lahan/' . $m['lahan_id']) ?>"><?= esc($m['lahan']) ?></a>, <?= esc($m['desa']) ?></dd>
            <dt>Mulai</dt><dd><?= tanggal($m['tanggal_mulai']) ?></dd>
        </dl></div></div>
        <div class="card mt-3"><div class="card-header"><h2 class="card-title">Rencana dan hasil</h2><?php if ($staf || ! $selesai): ?><div class="card-actions"><a class="btn btn-sm" href="<?= site_url("musim/{$m['id']}/rencana") ?>"><?= ikon('edit') ?><?= array_sum($rencana) ? 'Ubah rencana biaya' : 'Isi rencana biaya' ?></a></div><?php endif ?></div><div class="table-responsive"><table class="table card-table rencana">
            <thead><tr><th></th><th class="text-end">Rencana</th><th class="text-end"><?= $selesai ? 'Kenyataan' : 'Sampai kini' ?></th></tr></thead><tbody>
            <tr><td>Hasil</td><td class="text-end"><?= $m['target_kg'] ? berat($m['target_kg']) : '-' ?></td><td class="text-end"><?= berat($isi['kg']) ?></td></tr>
            <tr><td>Biaya</td><td class="text-end"><?= rupiah($m['rencana_biaya']) ?></td><td class="text-end<?= $m['rencana_biaya'] && $isi['biaya'] > $m['rencana_biaya'] ? ' text-danger' : '' ?>"><?= rupiah($isi['biaya']) ?></td></tr>
            <?php if ($isi['nilai'] > 0): ?><tr><td>Nilai panen</td><td class="text-end">-</td><td class="text-end"><?= rupiah($isi['nilai']) ?></td></tr>
            <tr><td><b><?= $laba < 0 ? 'Rugi' : 'Laba' ?></b></td><td class="text-end">-</td><td class="text-end<?= $laba < 0 ? ' text-danger' : '' ?>"><b><?= rupiah(abs($laba)) ?></b></td></tr><?php endif ?>
        </tbody></table></div></div>
        <div class="card mt-3"><div class="card-header"><h2 class="card-title">Pemodalan</h2></div>
            <?php if ($modal): ?><div class="list-group list-group-flush"><?php foreach ($modal as $x): ?><a class="list-group-item list-group-item-action d-flex justify-content-between gap-3" href="<?= site_url('pemodalan/' . $x['id']) ?>"><span><b><?= rupiah($x['jumlah_disetujui'] ?? $x['jumlah_diajukan']) ?></b><br><span class="text-secondary"><?= $x['skema'] ?>, <?= tanggal($x['tanggal_pengajuan']) ?></span></span><span><?= lencana($x['status']) ?></span></a><?php endforeach ?></div>
            <?php else: ?><div class="card-body text-secondary">Belum ada pengajuan modal untuk musim ini.<?= ! $selesai && ! $bisaAjukan ? ' Petani ini punya akun, jadi pengajuannya dikirim dari akun itu.' : '' ?></div><?php endif ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
