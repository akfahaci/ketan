<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?>
<a class="btn" href="<?= current_url() . '?' . esc(http_build_query(array_filter($s) + ['ekspor' => 1]), 'attr') ?>"><?= ikon('download') ?>Ekspor</a>
<a class="btn btn-primary" href="<?= site_url('petani/tambah') ?>"><?= ikon('plus') ?>Tambah petani</a>
<?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="card">
    <?= view('bagian/saringan', ['s' => $s, 'cari' => 'Cari nama, NIK, HP, atau desa', 'pilih' => ['kelompok_id' => ['Semua kelompok', $kelompok], 'status' => ['Semua status', pilihan(['Aktif', 'Nonaktif'])]]]) ?>
    <?php if ($data): ?>
    <table class="table card-table table-vcenter table-mobile-md">
        <thead><tr><th>Petani</th><th>Desa</th><th>Kelompok tani</th><th class="text-end">Lahan</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($data as $p): ?><tr>
            <td data-label="Petani"><a class="baris" href="<?= site_url('petani/' . $p['id']) ?>"><?= esc($p['nama']) ?></a><div class="text-secondary"><?= kode('PTN', $p['id']) ?><?= $p['nik'] ? ', NIK ' . nikSamar($p['nik']) : '' ?></div></td>
            <td data-label="Desa"><?= esc($p['desa']) ?><div class="text-secondary"><?= esc($p['kecamatan']) ?></div></td>
            <td data-label="Kelompok tani"><?= esc($p['kelompok'] ?? '-') ?></td>
            <td data-label="Lahan" class="text-md-end"><?= desimal($p['luas']) ?> ha<div class="text-secondary"><?= $p['jumlah_lahan'] ?> lahan</div></td>
            <td data-label="Status"><?= lencana($p['status']) ?></td>
        </tr><?php endforeach ?></tbody>
    </table>
    <?= view('bagian/kaki', ['pager' => $pager]) ?>
    <?php else: ?><?= view('bagian/kosong', ['ikon' => 'users', 'teks' => array_filter($s) ? 'Tidak ada petani yang cocok' : 'Belum ada petani terdaftar', 'tautan' => ['petani/tambah', 'Tambah petani']]) ?><?php endif ?>
</div>
<?= $this->endSection() ?>
