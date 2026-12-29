<div class="kegiatan">
    <?php foreach ($data as $k): ?>
    <a class="card card-link" href="<?= site_url('kegiatan/' . $k['id']) ?>">
        <span class="kegiatan-foto"><?php if ($k['sampul']): ?><img src="<?= site_url('kegiatan/foto/' . $k['sampul']) ?>" alt="" loading="lazy"><?php if ($k['jumlah_foto'] > 1): ?><small><?= $k['jumlah_foto'] ?> foto</small><?php endif ?><?php else: ?><?= ikon('camera') ?><?php endif ?></span>
        <span class="kegiatan-isi"><b><?= esc($k['judul']) ?></b><span><?= esc($k['petani'] ?? 'Kelompok ' . $k['kelompok']) ?></span><span class="text-secondary"><?= tanggal($k['tanggal']) ?>, <?= esc($k['jenis']) ?></span></span>
    </a>
    <?php endforeach ?>
</div>
