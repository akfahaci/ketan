<?php use App\Models\PemodalanModel; ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?>
<a class="btn" href="<?= current_url() . '?' . esc(http_build_query(array_filter($s) + ['ekspor' => 1]), 'attr') ?>"><?= ikon('download') ?>Ekspor</a>
<a class="btn btn-primary" href="<?= site_url('pemodalan/tambah') ?>"><?= ikon('plus') ?>Ajukan modal</a>
<?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="card">
    <?= view('bagian/saringan', ['s' => $s, 'cari' => 'Cari petani, tujuan, atau kode', 'pilih' => ['status' => ['Semua status', pilihan([...PemodalanModel::STATUS, 'Lewat jatuh tempo'])]]]) ?>
    <?php if ($data): ?>
    <table class="table card-table table-vcenter table-mobile-md">
        <thead><tr><th>Petani</th><th>Skema</th><th class="text-end">Jumlah</th><th class="text-end">Sisa</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($data as $m): $sisa = PemodalanModel::sisa($m) ?><tr>
            <td data-label="Petani"><a class="baris" href="<?= site_url('pemodalan/' . $m['id']) ?>"><?= esc($m['petani']) ?></a><div class="text-secondary"><?= esc($m['tujuan']) ?></div></td>
            <td data-label="Skema"><?= $m['skema'] ?><?php if ($m['sumber_id']): ?><div class="text-secondary"><?= esc($m['sumber']) ?></div><?php endif ?></td>
            <td data-label="Jumlah" class="text-md-end"><?= rupiah($m['jumlah_disetujui'] ?? $m['jumlah_diajukan']) ?></td>
            <td data-label="Sisa" class="text-md-end"><?= $m['tanggal_cair'] && $sisa !== null ? rupiah($sisa) : '-' ?></td>
            <td data-label="Status"><?= lencana(PemodalanModel::lewat($m) ? 'Lewat jatuh tempo' : $m['status']) ?></td>
        </tr><?php endforeach ?></tbody>
    </table>
    <?= view('bagian/kaki', ['pager' => $pager]) ?>
    <?php else: ?><?= view('bagian/kosong', ['ikon' => 'coin', 'teks' => array_filter($s) ? 'Tidak ada pemodalan yang cocok' : 'Belum ada pemodalan', 'tautan' => ['pemodalan/tambah', 'Ajukan modal']]) ?><?php endif ?>
</div>
<?= $this->endSection() ?>
