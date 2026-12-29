<?php use App\Models\MusimModel; $this->setData(['kembali' => ['musim/' . $m['id'], 'Musim tanam']]) ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('isi') ?>
<form class="card" method="post" action="<?= site_url("musim/{$m['id']}/rencana") ?>">
    <div class="card-header"><h2 class="card-title"><?= esc($m['komoditas']) ?>, <?= esc($m['lahan']) ?></h2></div>
    <div class="card-body"><?= csrf_field() ?>
        <p class="text-secondary">Perkirakan biaya setiap tahap. Jumlah ini menjadi dasar pengajuan modal. Tahap tanpa biaya boleh dikosongkan.</p>
        <?php if ($m['rencana_biaya'] && ! array_sum($rencana)): ?><p>Rencana biaya sebelumnya <?= rupiah($m['rencana_biaya']) ?> dan belum dibagi per tahap.</p><?php endif ?>
        <div class="row g-3" data-hitung>
            <?php foreach (MusimModel::TAHAP as $i => $n): ?><?= isian("rencana_{$i}", $n . ' (Rp)', untukIsian($rencana[$i] ?: null, 0), ['kolom' => 'col-md-4', 'angka' => 'rp'] + ($diajukan[$i] ? ['petunjuk' => 'Sudah diajukan sebagai modal ' . rupiah($diajukan[$i]) . '.'] : [])) ?><?php endforeach ?>
            <div class="col-12">Jumlah rencana biaya: <b data-total><?= rupiah(array_sum($rencana)) ?></b></div>
        </div>
    </div>
    <?= view('bagian/tombol', ['batal' => 'musim/' . $m['id'], 'teks' => 'Simpan rencana biaya']) ?>
</form>
<?= $this->endSection() ?>
