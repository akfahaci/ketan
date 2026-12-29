<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?><a class="btn btn-primary" href="<?= site_url("acuan/{$jenis}/tambah") ?>"><?= ikon('plus') ?>Tambah</a><?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="card">
    <?php if ($data): ?><table class="table card-table table-vcenter table-mobile-md">
        <thead><tr><?php foreach ($j['kolom'] as [$label]): ?><th><?= $label ?></th><?php endforeach ?><th class="w-1"><span class="visually-hidden">Tindakan</span></th></tr></thead>
        <tbody><?php foreach ($data as $b): ?><tr>
            <?php foreach ($j['kolom'] as $k => [$label]): ?><td data-label="<?= $label ?>"><?= $k === 'nama' ? '<b>' . esc($b[$k]) . '</b>' : esc($b[$k] ?: '-') ?></td><?php endforeach ?>
            <td><div class="btn-list flex-nowrap"><?php if ($jenis === 'kelompok'): ?><a class="btn btn-sm" href="<?= site_url('kegiatan?kelompok_id=' . $b['id']) ?>">Kegiatan</a><a class="btn btn-sm" href="<?= esc(site_url('laporan/laba-rugi?grup=petani&kelompok_id=' . $b['id']), 'attr') ?>">Laba rugi</a><?php endif ?><a class="btn btn-sm" href="<?= site_url("acuan/{$jenis}/{$b['id']}/ubah") ?>">Ubah</a><?= view('bagian/hapus', ['ke' => "acuan/{$jenis}/{$b['id']}/hapus", 'tanya' => 'Hapus ' . $b['nama'] . '?', 'kecil' => true]) ?></div></td>
        </tr><?php endforeach ?></tbody>
    </table><?= view('bagian/kaki', ['pager' => $pager]) ?>
    <?php else: ?><?= view('bagian/kosong', ['teks' => 'Belum ada data', 'tautan' => ["acuan/{$jenis}/tambah", 'Tambah']]) ?><?php endif ?>
</div>
<?= $this->endSection() ?>
