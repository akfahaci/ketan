<?php $staf = saya('peran') !== 'petani'; $this->setData($staf ? ['kembali' => ['petani', 'Petani']] : []) ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?>
<a class="btn" href="<?= esc(site_url('laporan/laba-rugi?grup=lahan&petani_id=' . $p['id']), 'attr') ?>"><?= ikon('file-invoice') ?>Laba rugi</a>
<?php if ($staf): ?><?= view('bagian/hapus', ['ke' => "petani/{$p['id']}/hapus", 'tanya' => 'Hapus data petani ini?']) ?><a class="btn btn-primary" href="<?= site_url("petani/{$p['id']}/ubah") ?>"><?= ikon('edit') ?>Ubah</a><?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="row row-cards">
    <div class="col-lg-4"><div class="card">
        <div class="card-header"><h2 class="card-title">Data diri</h2><div class="card-actions"><?= lencana($p['status']) ?></div></div>
        <div class="card-body"><dl class="rincian">
            <?php foreach (['Kode' => kode('PTN', $p['id']), 'NIK' => $p['nik'], 'Jenis kelamin' => $p['jenis_kelamin'], 'Tanggal lahir' => tanggal($p['tanggal_lahir']), 'Nomor HP' => $p['no_hp'], 'Alamat' => $p['alamat'], 'Desa' => $p['desa'], 'Kecamatan' => $p['kecamatan'], 'Kabupaten' => $p['kabupaten'], 'Kelompok tani' => $p['kelompok']] + ($staf ? ['Catatan' => $p['catatan']] : []) as $k => $v): ?>
                <dt><?= $k ?></dt><dd><?= $k === 'Nomor HP' && $v ? '<a href="tel:' . esc(preg_replace('/[^0-9+]/', '', $v), 'attr') . '">' . esc($v) . '</a>' : nl2br(esc($v ?: '-')) ?></dd>
            <?php endforeach ?>
        </dl></div>
    </div>
    <?php if (saya('peran') === 'admin'): ?><div class="card mt-3">
        <div class="card-header"><h2 class="card-title">Akun petani</h2><?php if ($akun): ?><div class="card-actions"><?= lencana($akun['aktif'] ? 'Aktif' : 'Nonaktif') ?></div><?php endif ?></div>
        <div class="card-body"><?php if ($akun): ?><dl class="rincian"><dt>Email</dt><dd><?= esc($akun['email']) ?></dd><dt>Terakhir masuk</dt><dd><?= $akun['masuk_terakhir'] ? tanggal($akun['masuk_terakhir']) : 'Belum pernah' ?></dd></dl><a class="btn mt-3" href="<?= site_url("pengguna/{$akun['id']}/ubah") ?>">Ubah akun atau kata sandi</a>
        <?php else: ?><p class="text-secondary">Petani ini belum bisa masuk ke KETAN. Dengan akun, ia melihat dan mencatat datanya sendiri.</p><a class="btn btn-primary" href="<?= site_url('pengguna/tambah?petani_id=' . $p['id']) ?>"><?= ikon('plus') ?>Buat akun</a><?php endif ?></div>
    </div><?php endif ?></div>
    <div class="col-lg-8"><div class="row row-cards">
        <div class="col-6"><div class="card ringkas"><div class="card-body"><div class="text-secondary"><?= ikon('basket') ?>Total hasil panen</div><div class="nilai"><?= berat($total['kg']) ?></div></div></div></div>
        <div class="col-6"><div class="card ringkas"><div class="card-body"><div class="text-secondary"><?= ikon('cash') ?>Total nilai panen</div><div class="nilai"><?= rupiah($total['nilai']) ?></div></div></div></div>
        <div class="col-12"><div class="card">
            <div class="card-header"><h2 class="card-title">Lahan</h2><?php if ($staf): ?><div class="card-actions"><a class="btn btn-sm" href="<?= site_url('lahan/tambah?petani_id=' . $p['id']) ?>"><?= ikon('plus') ?>Tambah lahan</a></div><?php endif ?></div>
            <?php if ($lahan): ?><div class="list-group list-group-flush"><?php foreach ($lahan as $l): ?><a class="list-group-item list-group-item-action d-flex justify-content-between gap-3" href="<?= site_url('lahan/' . $l['id']) ?>"><span><b><?= esc($l['nama']) ?></b><br><span class="text-secondary"><?= esc($l['jenis']) ?>, <?= esc($l['komoditas'] ?? 'belum ada komoditas') ?></span></span><b class="text-nowrap"><?= desimal($l['luas_ha'], 4) ?> ha</b></a><?php endforeach ?></div>
            <?php else: ?><div class="card-body text-secondary">Belum ada lahan.</div><?php endif ?>
        </div></div>
        <div class="col-12"><div class="card">
            <div class="card-header"><h2 class="card-title">Pemodalan</h2><?php if (saya('peran') === 'petani' || ! \App\Models\PetaniModel::punyaAkun((int) $p['id'])): ?><div class="card-actions"><a class="btn btn-sm" href="<?= site_url('pemodalan/tambah?petani_id=' . $p['id']) ?>"><?= ikon('plus') ?>Ajukan modal</a></div><?php endif ?></div>
            <?php if ($modal): ?><div class="list-group list-group-flush"><?php foreach ($modal as $m): ?><a class="list-group-item list-group-item-action d-flex justify-content-between gap-3" href="<?= site_url('pemodalan/' . $m['id']) ?>"><span><b><?= esc($m['tujuan']) ?></b><br><span class="text-secondary"><?= $m['skema'] ?>, <?= tanggal($m['tanggal_pengajuan']) ?></span></span><span class="text-end"><b class="text-nowrap"><?= rupiah($m['jumlah_disetujui'] ?? $m['jumlah_diajukan']) ?></b><br><?= lencana(\App\Models\PemodalanModel::lewat($m) ? 'Lewat jatuh tempo' : $m['status']) ?></span></a><?php endforeach ?></div>
            <?php else: ?><div class="card-body text-secondary">Belum ada pemodalan.</div><?php endif ?>
        </div></div>
        <div class="col-12"><div class="card">
            <div class="card-header"><h2 class="card-title">Panen terakhir</h2></div>
            <?= view('panen/tabel', ['data' => $panen, 'ringkas' => true]) ?>
        </div></div>
        <div class="col-12"><div class="card">
            <div class="card-header"><h2 class="card-title">Kegiatan tani</h2><div class="card-actions btn-list"><?php if ($kegiatan): ?><a class="btn btn-sm" href="<?= site_url('kegiatan?petani_id=' . $p['id']) ?>">Lihat semua</a><?php endif ?><a class="btn btn-sm" href="<?= site_url('kegiatan/tambah?petani_id=' . $p['id']) ?>"><?= ikon('plus') ?>Tambah</a></div></div>
            <div class="card-body"><?php if ($kegiatan): ?><?= view('kegiatan/kartu', ['data' => $kegiatan]) ?><?php else: ?><span class="text-secondary">Belum ada kegiatan.</span><?php endif ?></div>
        </div></div>
    </div></div>
</div>
<?= $this->endSection() ?>
