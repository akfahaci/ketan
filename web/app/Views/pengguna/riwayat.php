<?= $this->extend('kerangka') ?>
<?= $this->section('isi') ?>
<div class="card"><table class="table card-table table-vcenter table-mobile-md">
    <thead><tr><th>Waktu</th><th>Pengguna</th><th>Perubahan</th><th>Keterangan</th></tr></thead>
    <tbody><?php foreach ($data as $r): ?><tr>
        <td data-label="Waktu"><?= tanggal($r['created_at']) . date(' H.i', strtotime($r['created_at'])) ?></td>
        <td data-label="Pengguna"><?= esc($r['pengguna'] ?? 'Sistem') ?></td>
        <td data-label="Perubahan"><?= esc($r['aksi'] . ' ' . $r['objek']) ?></td>
        <td data-label="Keterangan"><?= esc($r['keterangan'] ?: '-') ?></td>
    </tr><?php endforeach ?></tbody>
</table><?= view('bagian/kaki', ['pager' => $pager]) ?></div>
<?= $this->endSection() ?>
