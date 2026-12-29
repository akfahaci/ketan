<?php $ubah = saya('peran') !== 'petani'; $ringkas ??= false ?>
<?php if ($data): ?>
<table class="table card-table table-vcenter table-mobile-md">
    <thead><tr><th>Tanggal panen</th><?php if (! $ringkas): ?><th>Petani dan lahan</th><?php endif ?><th>Komoditas</th><th class="text-end">Hasil</th><th class="text-end">Ton/ha</th><th class="text-end">Nilai</th><?php if ($ubah): ?><th class="w-1"><span class="visually-hidden">Tindakan</span></th><?php endif ?></tr></thead>
    <tbody><?php foreach ($data as $h): ?><tr>
        <td data-label="Tanggal panen"><a class="baris" href="<?= site_url('panen/' . $h['id']) ?>"><?= tanggal($h['tanggal_panen']) ?></a><?php if ($h['jumlah_foto']): ?><div class="text-secondary"><?= $h['jumlah_foto'] ?> foto</div><?php endif ?></td>
        <?php if (! $ringkas): ?><td data-label="Petani dan lahan"><a class="baris" href="<?= site_url('lahan/' . $h['lahan_id']) ?>"><?= esc($h['petani']) ?></a><div class="text-secondary"><?= esc($h['lahan']) ?></div></td><?php endif ?>
        <td data-label="Komoditas"><?= esc($h['komoditas']) ?><?php if ($h['mutu']): ?><div class="text-secondary">Mutu <?= $h['mutu'] ?></div><?php endif ?></td>
        <td data-label="Hasil" class="text-md-end"><?= desimal($h['jumlah_kg']) ?> kg</td>
        <td data-label="Ton/ha" class="text-md-end"><?= desimal($h['jumlah_kg'] / 1000 / $h['luas_panen_ha']) ?></td>
        <td data-label="Nilai" class="text-md-end"><?= $h['harga_per_kg'] ? rupiah($h['nilai']) : '-' ?></td>
        <?php if ($ubah): ?><td><a class="btn btn-sm" href="<?= site_url("panen/{$h['id']}/ubah") ?>">Ubah</a></td><?php endif ?>
    </tr><?php endforeach ?></tbody>
</table>
<?php else: ?><div class="card-body text-secondary">Belum ada hasil panen.</div><?php endif ?>
