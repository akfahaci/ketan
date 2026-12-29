<?php
// Di kelompok tani, kecamatan digabung ke desa dan pagu ditampilkan bersama sisanya.
$kolom = $jenis === 'kelompok' ? array_diff_key($j['kolom'], ['kecamatan' => 1, 'pagu' => 1]) : $j['kolom'];
?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?><a class="btn btn-primary" href="<?= site_url("acuan/{$jenis}/tambah") ?>"><?= ikon('plus') ?>Tambah</a><?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="card">
    <?php if ($data): ?><table class="table card-table table-vcenter table-mobile-md">
        <thead><tr><?php foreach ($kolom as [$label]): ?><th><?= $label ?></th><?php endforeach ?><?php if ($jenis === 'kelompok'): ?><th>Pagu modal</th><?php endif ?><th class="w-1"><span class="visually-hidden">Tindakan</span></th></tr></thead>
        <tbody><?php foreach ($data as $b): ?><tr>
            <?php foreach ($kolom as $k => [$label]): ?><td data-label="<?= $label ?>"><?= $k === 'nama' ? '<b>' . esc($b[$k]) . '</b>' : esc(implode(', ', array_filter([$b[$k], $k === 'desa' ? $b['kecamatan'] : null])) ?: '-') ?></td><?php endforeach ?>
            <?php if ($jenis === 'kelompok'): ?><td data-label="Pagu modal"><?php if ($b['pagu'] === null): ?>Belum diatur<?php else: ?><?= rupiah($b['pagu']) ?><div class="text-secondary">Sisa <?= rupiah(max(0, $b['pagu'] - ($terpakai[$b['id']] ?? 0))) ?></div><?php endif ?></td><?php endif ?>
            <td class="tindakan"><div class="btn-list flex-md-nowrap"><?php if ($jenis === 'kelompok'): ?><a class="btn btn-sm" href="<?= site_url('kegiatan?kelompok_id=' . $b['id']) ?>">Kegiatan</a><a class="btn btn-sm" href="<?= esc(site_url('laporan/laba-rugi?grup=petani&kelompok_id=' . $b['id']), 'attr') ?>">Laba rugi</a><?php endif ?><a class="btn btn-sm" href="<?= site_url("acuan/{$jenis}/{$b['id']}/ubah") ?>">Ubah</a><?= view('bagian/hapus', ['ke' => "acuan/{$jenis}/{$b['id']}/hapus", 'tanya' => 'Hapus ' . $b['nama'] . '?', 'kecil' => true]) ?></div></td>
        </tr><?php endforeach ?></tbody>
    </table><?= view('bagian/kaki', ['pager' => $pager]) ?>
    <?php else: ?><?= view('bagian/kosong', ['teks' => 'Belum ada data', 'tautan' => ["acuan/{$jenis}/tambah", 'Tambah']]) ?><?php endif ?>
</div>
<?= $this->endSection() ?>
