<?php
/** Pencairan modal per tahap musim. */
use App\Models\MusimModel;
use App\Models\PemodalanModel;

$t       = array_key_first($belum);
$nama    = MusimModel::TAHAP[$t];
$siap    = PemodalanModel::sudahWaktunya($t, $musim);
$jumlah  = array_sum(array_column($belum, 'disetujui'));
$pilihan = ($siap ? [$t => 'Tahap ' . mb_strtolower($nama) . ', ' . rupiah($belum[$t]['disetujui'])] : [])
    + (! $siap || count($belum) > 1 ? ['sekaligus' => 'Kebijakan khusus: semua sisanya sekaligus, ' . rupiah($jumlah)] : []);
$kini    = date('Y-m-d');
?>
<div class="col-12"><div class="card">
    <div class="card-header"><h2 class="card-title">Pencairan bertahap</h2></div>
    <div class="card-body">
        <p><?php if ($siap): ?>Berikutnya: modal <?= mb_strtolower($nama) ?>, <b><?= rupiah($belum[$t]['disetujui']) ?></b>.<?php else: ?>Modal <?= mb_strtolower($nama) ?> cair sesudah tahap <?= mb_strtolower(MusimModel::TAHAP[$t - 1]) ?> tercatat di <a href="<?= site_url('musim/' . $musim['id']) ?>">musim tanamnya</a>. Sekarang musimnya di tahap <?= mb_strtolower(MusimModel::TAHAP[(int) $musim['tahap']]) ?>.<?php endif ?> Belum cair <?= rupiah($jumlah) ?>.</p>
        <?php if ($admin): ?><form method="post" action="<?= site_url("{$url}/cairkan") ?>"><?= csrf_field() ?>
            <p class="text-secondary">Isi setelah uang benar-benar diterima petani.<?= $m['tanggal_cair'] ? '' : ' Jatuh tempo dihitung dari pencairan pertama.' ?> Saldo kas modal <?= rupiah(\App\Models\KasModel::saldo()) ?>.</p>
            <div class="row g-3">
                <?= isian('cara_cair', 'Yang dicairkan', $siap ? (string) $t : '', ['wajib' => true, 'kolom' => 'col-12', 'pilihan' => $pilihan]) ?>
                <?= isian('tanggal_cair', 'Tanggal cair', $kini, ['tipe' => 'date', 'wajib' => true, 'kolom' => 'col-md-5', 'atribut' => 'max="' . $kini . '"']) ?>
                <?php if (isset($pilihan['sekaligus'])): ?><?= isian('alasan_sekaligus', 'Alasan kebijakan khusus', '', ['kolom' => 'col-md-7', 'petunjuk' => 'Wajib diisi bila dicairkan sekaligus.', 'atribut' => 'maxlength="200"']) ?><?php endif ?>
                <div class="col-12 text-end"><button class="btn btn-primary" type="submit">Catat pencairan</button></div>
            </div>
        </form><?php endif ?>
    </div>
    <?php if ($admin && $m['tanggal_cair']): ?><form class="card-footer" method="post" action="<?= site_url("{$url}/batal-sisa") ?>" data-yakin="Batalkan yang belum cair?"><?= csrf_field() ?><button class="btn btn-ghost-danger" type="submit">Batalkan sisa pencairan</button></form><?php endif ?>
</div></div>
