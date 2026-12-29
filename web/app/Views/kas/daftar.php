<?php use App\Models\KasModel; $admin = saya('peran') === 'admin' ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?>
<a class="btn" href="<?= current_url() . '?' . esc(http_build_query(array_filter($s) + ['ekspor' => 1]), 'attr') ?>"><?= ikon('download') ?>Ekspor</a>
<?php if ($admin): ?><a class="btn btn-primary" href="<?= site_url('kas/tambah') ?>"><?= ikon('plus') ?>Catat modal masuk</a><?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="row row-cards mb-3">
    <?php foreach ([['Saldo kas', $saldo, 'Belum cair ' . rupiah($belumCair)], ['Modal masuk', $jumlah['Modal masuk'], $jumlah['Modal keluar'] ? 'Ditarik ' . rupiah($jumlah['Modal keluar']) : ''], ['Dicairkan ke petani', $jumlah['Pencairan'], ''], ['Kembali dari petani', $jumlah['Pembayaran'], 'Termasuk jasa']] as [$n, $v, $k]): ?>
    <div class="col-6 col-xl-3"><div class="card ringkas"><div class="card-body"><div class="text-secondary"><?= $n ?></div><div class="nilai<?= $v < 0 ? ' text-danger' : '' ?>"><?= rupiah($v) ?></div><div class="text-secondary small"><?= $k ?: '&nbsp;' ?></div></div></div></div>
    <?php endforeach ?>
</div>
<div class="card">
    <?= view('bagian/saringan', ['s' => $s, 'cari' => 'Cari petani atau keterangan', 'pilih' => ['jenis' => ['Semua jenis', pilihan([...KasModel::JENIS, 'Pencairan', 'Pembayaran'])]]]) ?>
    <?php if ($data): ?>
    <table class="table card-table table-vcenter table-mobile-md">
        <thead><tr><th>Tanggal</th><th>Keterangan</th><th class="text-end">Masuk</th><th class="text-end">Keluar</th><th class="w-1"><span class="visually-hidden">Tindakan</span></th></tr></thead>
        <tbody><?php foreach ($data as $k): $masuk = in_array($k['jenis'], ['Modal masuk', 'Pembayaran'], true) ?><tr>
            <td data-label="Tanggal"><?= tanggal($k['tanggal']) ?></td>
            <td data-label="Keterangan"><b><?php if ($k['pemodalan_id']): ?><a href="<?= site_url('pemodalan/' . $k['pemodalan_id']) ?>"><?= $k['jenis'] ?> <?= esc($k['petani']) ?></a><?php else: ?><?= $k['jenis'] ?><?php endif ?></b><?php if ($k['keterangan']): ?><div class="text-secondary"><?= esc($k['keterangan']) ?></div><?php endif ?></td>
            <td data-label="Masuk" class="text-md-end<?= $masuk ? '' : ' d-none d-md-table-cell' ?>"><?= $masuk ? rupiah($k['jumlah']) : '-' ?></td>
            <td data-label="Keluar" class="text-md-end<?= $masuk ? ' d-none d-md-table-cell' : '' ?>"><?= $masuk ? '-' : rupiah($k['jumlah']) ?></td>
            <td class="tindakan<?= $k['pemodalan_id'] ? ' d-none d-md-table-cell' : '' ?>"><?php if (! $k['pemodalan_id']): ?><?= view('bagian/hapus', ['ke' => "kas/{$k['id']}/hapus", 'tanya' => 'Hapus catatan kas ini?', 'kecil' => true]) ?><?php endif ?></td>
        </tr><?php endforeach ?></tbody>
    </table>
    <?= view('bagian/kaki', ['pager' => $pager]) ?>
    <?php else: ?><?= view('bagian/kosong', ['ikon' => 'cash', 'teks' => array_filter($s) ? 'Tidak ada catatan kas yang cocok' : 'Kas modal masih kosong. Catat uang yang tersedia sekarang sebagai modal masuk.'] + ($admin ? ['tautan' => ['kas/tambah', 'Catat modal masuk']] : [])) ?><?php endif ?>
</div>
<?= $this->endSection() ?>
