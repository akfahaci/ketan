<?php /** Daftar musim tanam. */ use App\Models\MusimModel; ?>
<div class="list-group list-group-flush"><?php foreach ($data as $m): $telat = MusimModel::terlambat($m) ?>
    <a class="list-group-item list-group-item-action musim-baris" href="<?= esc(site_url(($ke ?? 'musim/') . $m['id']), 'attr') ?>">
        <span><b><?= esc($m['komoditas']) ?>, <?= esc($m['lahan']) ?></b><span class="text-secondary"><?= esc($m['petani']) ?>, <?= esc($m['desa']) ?></span></span>
        <span><b><?= $m['tahap'] == MusimModel::SELESAI ? 'Selesai' : MusimModel::TAHAP[$m['tahap']] ?></b><?= view('musim/langkah', ['m' => $m]) ?></span>
        <span class="text-secondary"><?php if ($m['tanggal_selesai']): ?><?= tanggal($m['tanggal_mulai']) ?> sampai <?= tanggal($m['tanggal_selesai']) ?><?php elseif ($telat): ?><span class="text-danger"><?= $telat ?></span><?php elseif ($m['rencana_panen']): ?>Rencana panen <?= tanggal($m['rencana_panen']) ?><?php else: ?>Mulai <?= tanggal($m['tanggal_mulai']) ?><?php endif ?></span>
    </a>
<?php endforeach ?></div>
