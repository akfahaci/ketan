<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?><a class="btn btn-primary" href="<?= site_url('pengguna/tambah') ?>"><?= ikon('plus') ?>Tambah pengguna</a><?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="card"><table class="table card-table table-vcenter table-mobile-md">
    <thead><tr><th>Nama</th><th>Peran</th><th>Terakhir masuk</th><th>Status</th><th class="w-1"><span class="visually-hidden">Tindakan</span></th></tr></thead>
    <tbody><?php foreach ($data as $u): ?><tr>
        <td data-label="Nama"><b><?= esc($u['nama']) ?></b><div class="text-secondary"><?= esc($u['email']) ?></div></td>
        <td data-label="Peran"><?= \App\Models\PenggunaModel::PERAN[$u['peran']] ?><?php if ($u['petani']): ?><div class="text-secondary"><?= esc($u['petani']) ?></div><?php endif ?></td>
        <td data-label="Terakhir masuk"><?= $u['masuk_terakhir'] ? tanggal($u['masuk_terakhir']) : 'Belum pernah' ?></td>
        <td data-label="Status"><?= lencana($u['aktif'] ? 'Aktif' : 'Nonaktif') ?></td>
        <td><a class="btn btn-sm" href="<?= site_url("pengguna/{$u['id']}/ubah") ?>">Ubah</a></td>
    </tr><?php endforeach ?></tbody>
</table><?= view('bagian/kaki', ['pager' => $pager]) ?></div>
<?= $this->endSection() ?>
