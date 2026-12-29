<?php $ubah = saya('peran') !== 'petani'; $ringkas ??= false ?>
<?php if ($data): ?>
<table class="table card-table table-vcenter table-mobile-md">
    <thead><tr><th>Tanggal</th><?php if (! $ringkas): ?><th>Petani dan lahan</th><?php endif ?><th>Jenis biaya</th><th>Komoditas</th><th class="text-end">Jumlah</th><?php if ($ubah): ?><th class="w-1"><span class="visually-hidden">Tindakan</span></th><?php endif ?></tr></thead>
    <tbody><?php foreach ($data as $b): ?><tr>
        <td data-label="Tanggal"><a class="baris" href="<?= site_url('biaya/' . $b['id']) ?>"><?= tanggal($b['tanggal']) ?></a><?php if ($b['jumlah_foto']): ?><div class="text-secondary"><?= $b['jumlah_foto'] ?> foto</div><?php endif ?></td>
        <?php if (! $ringkas): ?><td data-label="Petani dan lahan"><a class="baris" href="<?= site_url('lahan/' . $b['lahan_id']) ?>"><?= esc($b['petani']) ?></a><div class="text-secondary"><?= esc($b['lahan']) ?></div></td><?php endif ?>
        <td data-label="Jenis biaya"><?= esc($b['jenis']) ?><?php if ($b['catatan']): ?><div class="text-secondary"><?= esc($b['catatan']) ?></div><?php endif ?></td>
        <td data-label="Komoditas"><?= esc($b['komoditas'] ?? '-') ?></td>
        <td data-label="Jumlah" class="text-md-end"><?= rupiah($b['jumlah']) ?></td>
        <?php if ($ubah): ?><td><a class="btn btn-sm" href="<?= site_url("biaya/{$b['id']}/ubah") ?>">Ubah</a></td><?php endif ?>
    </tr><?php endforeach ?></tbody>
</table>
<?php else: ?><div class="card-body text-secondary">Belum ada biaya.</div><?php endif ?>
