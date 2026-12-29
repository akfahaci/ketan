<?php $staf = saya('peran') !== 'petani' ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?>
<form method="get"><select class="form-select" name="tahun" aria-label="Tahun panen" data-kirim><?php for ($t = (int) date('Y'); $t > date('Y') - 5; $t--): ?><option<?= $t === $tahun ? ' selected' : '' ?>><?= $t ?></option><?php endfor ?></select></form>
<a class="btn btn-primary" href="<?= site_url('panen/tambah') ?>"><?= ikon('plus') ?>Catat panen</a>
<?= $this->endSection() ?>
<?= $this->section('isi') ?>
<?php $jalan = array_sum($tahap) ?>
<section class="sambutan">
    <h2><?= salam() ?>, <?= esc(saya('nama')) ?></h2>
    <p>Selamat datang di KETAN. <?= hariTanggal(date('Y-m-d')) ?>.</p>
    <p><?php if ($jalan): ?><?= $staf ? 'Saat ini ada' : 'Anda punya' ?> <a href="<?= site_url('musim') ?>"><?= $jalan ?> musim tanam berjalan</a><?= $telat ? ', ' . $telat . ' di antaranya lewat dari rencana' : '' ?>.<?php elseif ($baru && $staf): ?>Mulai dengan <a href="<?= site_url('petani/tambah') ?>">menambah petani</a>, lalu lahannya.<?php else: ?>Belum ada musim tanam berjalan. <a href="<?= site_url('musim/tambah') ?>">Mulai musim tanam</a>.<?php endif ?><?php if ($staf && $menunggu): ?> <a href="<?= site_url('pemodalan?status=Diajukan') ?>">Pengajuan modal</a> menunggu putusan.<?php endif ?></p>
</section>
<div class="row row-cards">
    <div class="col-12"><div class="card">
        <div class="card-header"><h2 class="card-title">Pelaksanaan pertanian</h2><div class="card-actions"><a href="<?= site_url('musim') ?>">Lihat semua</a></div></div>
        <ol class="tahap"><?php foreach (\App\Models\MusimModel::TAHAP as $i => $n): ?><li><a href="<?= site_url('musim?tahap=' . $i) ?>"<?= $tahap[$i] ? '' : ' class="kosong"' ?>><b><?= $tahap[$i] ?></b><span><?= $n ?></span></a></li><?php endforeach ?></ol>
        <?php if ($musim): ?><?= view('musim/baris', ['data' => $musim]) ?><?php else: ?><div class="card-body text-secondary">Belum ada musim tanam berjalan. Buka <a href="<?= site_url('musim') ?>">Musim tanam</a> untuk memulai atau menyusunnya dari catatan yang sudah ada.</div><?php endif ?>
    </div></div>
    <?php foreach ([
        $staf ? ['petani?status=Aktif', 'users', desimal($petani, 0), 'Petani aktif', ''] : null,
        ['lahan', 'map-2', desimal($lahan['luas']) . ' ha', 'Luas lahan', desimal($lahan['n'], 0) . ' lahan'],
        ['panen?tahun=' . $tahun, 'basket', berat($panen['kg']), 'Hasil panen ' . $tahun, 'Nilai ' . rupiah($panen['nilai'])],
        ['pemodalan?status=Dicairkan', 'coin', rupiah($sisa), 'Sisa pinjaman berjalan', $staf ? 'Saldo kas modal ' . rupiah($saldo) : ''],
    ] as $k): if (! $k) continue; ?>
        <div class="<?= $staf ? 'col-6 col-xl-3' : 'col-sm-4' ?>"><a class="card card-link ringkas" href="<?= site_url($k[0]) ?>"><div class="card-body">
            <div class="text-secondary"><?= ikon($k[1]) ?><?= $k[3] ?></div><div class="nilai"><?= $k[2] ?></div><div class="text-secondary small"><?= $k[4] ?: '&nbsp;' ?></div>
        </div></a></div>
    <?php endforeach ?>

    <div class="col-lg-7"><div class="card h-100">
        <div class="card-header"><h2 class="card-title">Hasil panen per bulan, <?= $tahun ?> (ton)</h2></div>
        <div class="card-body">
            <?php if ((float) $panen['kg'] > 0): ?>
                <div class="grafik"><canvas id="grafik" role="img" aria-label="Grafik batang hasil panen per bulan dalam ton. Angkanya ada di tabel di bawah grafik." data-nilai="<?= esc(json_encode($bulanan), 'attr') ?>"></canvas></div>
                <details class="mt-2"><summary>Lihat angkanya</summary><div class="angka-bulan"><?php foreach (['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'] as $i => $b): ?><div><span><?= $b ?></span><b><?= desimal($bulanan[$i]) ?></b></div><?php endforeach ?></div></details>
            <?php else: ?><?= view('bagian/kosong', ['ikon' => 'basket', 'teks' => "Belum ada panen tercatat pada {$tahun}", 'tautan' => ['panen/tambah', 'Catat panen']]) ?><?php endif ?>
        </div>
    </div></div>

    <div class="col-lg-5"><div class="card h-100">
        <div class="card-header"><h2 class="card-title">Produksi per komoditas, <?= $tahun ?></h2></div>
        <?php if ($komoditas): ?><div class="table-responsive"><table class="table card-table table-vcenter">
            <thead><tr><th>Komoditas</th><th class="text-end">Ton</th><th class="text-end">Ton/ha</th></tr></thead>
            <tbody><?php foreach ($komoditas as $k): ?><tr><td><?= esc($k['nama']) ?><div class="batang"><i style="width:<?= round($k['kg'] / $komoditas[0]['kg'] * 100) ?>%"></i></div></td><td class="text-end"><?= desimal($k['kg'] / 1000) ?></td><td class="text-end"><?= desimal($k['kg'] / 1000 / $k['luas']) ?></td></tr><?php endforeach ?></tbody>
        </table></div><?php else: ?><?= view('bagian/kosong', ['ikon' => 'plant-2', 'teks' => 'Belum ada data']) ?><?php endif ?>
    </div></div>

    <?php foreach ([['Pengajuan modal menunggu putusan', $menunggu, 'Diajukan', 'Tidak ada pengajuan yang menunggu'], ['Modal lewat jatuh tempo', $lewat, 'Lewat jatuh tempo', 'Tidak ada yang lewat jatuh tempo']] as [$jdl, $isi, $st, $ksg]): ?>
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header"><h2 class="card-title"><?= $jdl ?></h2><?php if ($isi): ?><div class="card-actions"><a href="<?= site_url('pemodalan?status=' . urlencode($st)) ?>">Lihat semua</a></div><?php endif ?></div>
        <?php if ($isi): ?><div class="list-group list-group-flush"><?php foreach ($isi as $m): ?>
            <a class="list-group-item list-group-item-action d-flex justify-content-between gap-3" href="<?= site_url('pemodalan/' . $m['id']) ?>"><span><b><?= esc($m['petani']) ?></b><br><span class="text-secondary"><?= $st === 'Diajukan' ? esc($m['tujuan']) : 'Jatuh tempo ' . tanggal($m['jatuh_tempo']) ?></span></span><b class="text-nowrap"><?= rupiah($st === 'Diajukan' ? $m['jumlah_diajukan'] : (\App\Models\PemodalanModel::sisa($m) ?? $m['jumlah_cair'])) ?></b></a>
        <?php endforeach ?></div><?php else: ?><div class="card-body text-secondary"><?= $ksg ?>.</div><?php endif ?>
    </div></div>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('skrip') ?><script src="<?= base_url('aset/chart.min.js') ?>" defer></script><?= $this->endSection() ?>
