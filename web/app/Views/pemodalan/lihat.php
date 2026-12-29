<?php
$staf  = saya('peran') !== 'petani';
$admin = saya('peran') === 'admin';
$url   = 'pemodalan/' . $m['id'];
$kini  = date('Y-m-d');
$belum = \App\Models\PemodalanModel::belumCair($tahap);
$this->setData(['kembali' => ['pemodalan', 'Pemodalan']]);
?>
<?= $this->extend('kerangka') ?>
<?= $this->section('aksi') ?>
<?php if (in_array($m['status'], ['Diajukan', 'Ditolak'], true)): ?><?= view('bagian/hapus', ['ke' => "{$url}/hapus", 'tanya' => 'Hapus pengajuan ini?']) ?><?php endif ?>
<?php if ($staf && $m['status'] === 'Diajukan'): ?><a class="btn" href="<?= site_url("{$url}/ubah") ?>"><?= ikon('edit') ?>Ubah</a><?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('isi') ?>
<div class="row row-cards">
    <?php if ($tahap): ?><div class="col-12"><div class="card"><div class="card-header"><h2 class="card-title">Modal per tahap</h2></div><table class="table card-table table-vcenter table-mobile-md">
        <thead><tr><th>Tahap</th><th class="text-end">Rencana biaya</th><th class="text-end">Diajukan</th><th class="text-end">Disetujui</th><th class="text-end">Biaya terpakai</th><th>Cair</th></tr></thead>
        <tbody><?php foreach ($tahap as $i => $j): ?><tr>
            <td data-label="Tahap"><b><?= \App\Models\MusimModel::TAHAP[$i] ?></b></td>
            <td data-label="Rencana biaya" class="text-md-end"><?= rupiah($rencana[$i]) ?></td>
            <td data-label="Diajukan" class="text-md-end"><?= rupiah($j['jumlah']) ?></td>
            <td data-label="Disetujui" class="text-md-end"><?= rupiah($j['disetujui']) ?></td>
            <td data-label="Biaya terpakai" class="text-md-end"><?= rupiah($terpakai[$i]) ?></td>
            <td data-label="Cair"><?= $j['tanggal_cair'] ? tanggal($j['tanggal_cair']) : (isset($belum[$i]) ? 'Belum' : '-') ?></td>
        </tr><?php endforeach ?></tbody>
    </table></div></div><?php endif ?>
    <div class="col-lg-5"><div class="card">
        <div class="card-header"><h2 class="card-title"><?= esc($m['tujuan']) ?></h2><div class="card-actions"><?= lencana(\App\Models\PemodalanModel::lewat($m) ? 'Lewat jatuh tempo' : $m['status']) ?></div></div>
        <div class="card-body"><dl class="rincian">
            <dt>Petani</dt><dd><a href="<?= site_url('petani/' . $m['petani_id']) ?>"><?= esc($m['petani']) ?></a></dd>
            <?php if ($m['lahan_id']): ?><dt>Lahan</dt><dd><a href="<?= site_url('lahan/' . $m['lahan_id']) ?>"><?= esc($m['lahan']) ?></a></dd><?php endif ?>
            <?php if ($musim): ?><dt>Musim tanam</dt><dd><a href="<?= site_url('musim/' . $musim['id']) ?>"><?= esc($musim['komoditas']) ?>, mulai <?= tanggal($musim['tanggal_mulai']) ?></a></dd><?php endif ?>
            <dt>Sumber modal</dt><dd><?= esc($m['sumber']) ?></dd>
            <dt>Skema</dt><dd><?= $m['skema'] ?><?= $m['skema'] === 'Pinjaman' ? ', jasa ' . desimal($m['persen']) . '%' : ($m['skema'] === 'Bagi hasil' ? ', bagian pemodal ' . desimal($m['persen']) . '%' : '') ?></dd>
            <dt>Jangka waktu</dt><dd><?= $m['tenor_bulan'] ?> bulan</dd>
            <dt>Diajukan</dt><dd><?= rupiah($m['jumlah_diajukan']) ?><br><span class="text-secondary"><?= tanggal($m['tanggal_pengajuan']) ?><?= $m['pengaju'] ? ($m['peran_pengaju'] === 'petani' ? ', oleh petani' : ', oleh ' . esc($m['pengaju']) . ' atas nama petani') : '' ?></span></dd>
            <?php if ($m['jumlah_disetujui']): ?><dt>Disetujui</dt><dd><?= rupiah($m['jumlah_disetujui']) ?><br><span class="text-secondary"><?= tanggal($m['tanggal_putusan']) ?></span></dd><?php endif ?>
            <?php if ($m['catatan_putusan']): ?><dt>Catatan putusan</dt><dd><?= esc($m['catatan_putusan']) ?></dd><?php endif ?>
            <?php if ($m['tanggal_cair']): ?><dt>Sudah cair</dt><dd><?= rupiah($m['jumlah_cair']) ?><br><span class="text-secondary"><?= $tahap ? 'Mulai ' : '' ?><?= tanggal($m['tanggal_cair']) ?></span></dd><?php if ($m['alasan_sekaligus']): ?><dt>Cair sekaligus</dt><dd><?= esc($m['alasan_sekaligus']) ?></dd><?php endif ?><?php if ($m['skema'] !== 'Hibah'): ?><dt>Jatuh tempo</dt><dd><?= tanggal($m['jatuh_tempo']) ?></dd><?php endif ?><?php endif ?>
        </dl></div>
    </div></div>

    <div class="col-lg-7"><div class="row row-cards">
    <?php if ($m['status'] === 'Diajukan'): ?>
        <?php if ($admin): ?>
        <div class="col-12"><form class="card" method="post" action="<?= site_url("{$url}/putusan") ?>">
            <div class="card-header"><h2 class="card-title">Putusan</h2></div>
            <div class="card-body"><?= csrf_field() ?><?= view('pemodalan/pagu', ['petani' => $m['petani_id']]) ?><div class="row g-3">
                <?php if ($tahap): ?><div class="col-12">Jumlah yang disetujui di setiap tahap. Kosongkan tahap yang tidak disetujui.</div><?php endif ?>
                <?php foreach ($tahap as $i => $j): ?><?= isian("setuju_{$i}", \App\Models\MusimModel::TAHAP[$i] . ' (Rp)', untukIsian($j['jumlah'], 0), ['angka' => 'rp']) ?><?php endforeach ?>
                <?php if (! $tahap): ?><?= isian('jumlah_disetujui', 'Jumlah disetujui (Rp)', untukIsian($m['jumlah_diajukan'], 0), ['kolom' => 'col-12', 'angka' => 'rp']) ?><?php endif ?>
                <?php if ($m['skema'] !== 'Hibah'): ?><?= isian('persen', $m['skema'] === 'Pinjaman' ? 'Jasa pinjaman (%)' : 'Bagian pemodal (%)', untukIsian($m['persen'], 2), ['atribut' => 'inputmode="decimal"']) ?><?php endif ?>
                <?= isian('tenor_bulan', 'Jangka waktu (bulan)', $m['tenor_bulan'], ['atribut' => 'inputmode="numeric"']) ?>
                <?= isian('catatan_putusan', 'Catatan', '', ['kolom' => 'col-12', 'petunjuk' => 'Wajib diisi bila menolak.']) ?>
            </div></div>
            <div class="card-footer d-flex gap-2 justify-content-end"><button class="btn btn-ghost-danger" name="putusan" value="tolak"><?= ikon('x') ?>Tolak</button><button class="btn btn-primary" name="putusan" value="setuju"><?= ikon('check') ?>Setujui</button></div>
        </form></div>
        <?php else: ?><div class="col-12"><div class="card"><div class="card-body text-secondary">Pengajuan ini menunggu putusan admin.</div></div></div><?php endif ?>
    <?php elseif ($m['status'] === 'Disetujui' && ! $tahap): ?>
        <?php if ($admin): ?><div class="col-12"><form class="card" method="post" action="<?= site_url("{$url}/cairkan") ?>">
            <div class="card-header"><h2 class="card-title">Catat pencairan</h2></div>
            <div class="card-body"><?= csrf_field() ?><p class="text-secondary">Isi setelah uang benar-benar diterima petani. Jatuh tempo dihitung dari tanggal ini. Saldo kas modal <?= rupiah(\App\Models\KasModel::saldo()) ?>.</p><div class="row g-3"><?= isian('tanggal_cair', 'Tanggal cair', $kini, ['tipe' => 'date', 'wajib' => true, 'atribut' => "max=\"{$kini}\""]) ?></div></div>
            <div class="card-footer text-end"><button class="btn btn-primary" type="submit">Catat pencairan</button></div>
        </form></div>
        <?php else: ?><div class="col-12"><div class="card"><div class="card-body text-secondary">Sudah disetujui dan menunggu pencairan.</div></div></div><?php endif ?>
    <?php endif ?>
    <?php if ($belum): ?><?= view('pemodalan/cair', ['m' => $m, 'musim' => $musim, 'belum' => $belum, 'admin' => $admin, 'url' => $url]) ?><?php endif ?>
    <?php if ($m['tanggal_cair'] && $m['skema'] !== 'Hibah'): ?>
        <div class="col-6"><div class="card ringkas"><div class="card-body"><div class="text-secondary">Sudah dibayar</div><div class="nilai"><?= rupiah($m['terbayar']) ?></div></div></div></div>
        <div class="col-6"><div class="card ringkas"><div class="card-body"><div class="text-secondary"><?= $sisa === null ? 'Kewajiban' : 'Sisa kewajiban' ?></div><div class="nilai"><?= $sisa === null ? 'Dari hasil panen' : rupiah($sisa) ?></div><?php if ($sisa !== null): ?><div class="text-secondary small">Total <?= rupiah($m['kewajiban']) ?></div><?php endif ?></div></div></div>
        <?php if ($staf && $m['status'] === 'Dicairkan'): ?><div class="col-12"><form class="card" method="post" action="<?= site_url("{$url}/angsuran") ?>">
            <div class="card-header"><h2 class="card-title">Catat pembayaran</h2></div>
            <div class="card-body"><?= csrf_field() ?><div class="row g-3">
                <?= isian('jumlah', 'Jumlah (Rp)', '', ['wajib' => true, 'angka' => 'rp']) ?>
                <?= isian('tanggal', 'Tanggal', $kini, ['tipe' => 'date', 'wajib' => true, 'atribut' => "min=\"{$m['tanggal_cair']}\" max=\"{$kini}\""]) ?>
                <?= isian('cara', 'Cara bayar', 'Tunai', ['wajib' => true, 'pilihan' => pilihan(\App\Models\AngsuranModel::CARA)]) ?>
                <?= isian('catatan', 'Catatan', '') ?>
            </div></div>
            <div class="card-footer text-end"><button class="btn btn-primary" type="submit">Catat pembayaran</button></div>
        </form></div><?php endif ?>
        <div class="col-12"><div class="card"><div class="card-header"><h2 class="card-title">Riwayat pembayaran</h2></div>
            <?php if ($angsuran): ?><div class="list-group list-group-flush"><?php foreach ($angsuran as $a): ?><div class="list-group-item d-flex justify-content-between align-items-center gap-3"><span><b><?= rupiah($a['jumlah']) ?></b><br><span class="text-secondary"><?= tanggal($a['tanggal']) ?>, <?= $a['cara'] ?><?= $a['catatan'] ? ', ' . esc($a['catatan']) : '' ?></span></span><?= view('bagian/hapus', ['ke' => "angsuran/{$a['id']}/hapus", 'tanya' => 'Hapus pembayaran ini?', 'kecil' => true]) ?></div><?php endforeach ?></div>
            <?php else: ?><div class="card-body text-secondary">Belum ada pembayaran.</div><?php endif ?>
        </div></div>
    <?php endif ?>
    <?php if ($admin && $m['status'] === 'Dicairkan' && $m['skema'] !== 'Pinjaman' && ! $belum): ?>
        <div class="col-12"><form class="card" method="post" action="<?= site_url("{$url}/selesai") ?>" data-yakin="Tandai pemodalan ini selesai?"><div class="card-body d-flex flex-wrap gap-3 align-items-center justify-content-between"><?= csrf_field() ?><span class="text-secondary"><?= $m['skema'] === 'Hibah' ? 'Tandai selesai setelah penggunaan hibah dilaporkan.' : 'Tandai selesai setelah bagian pemodal dibayar penuh.' ?></span><button class="btn" type="submit"><?= ikon('check') ?>Tandai selesai</button></div></form></div>
    <?php endif ?>
    </div></div>
</div>
<?= $this->endSection() ?>
