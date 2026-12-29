<?php $this->setData(['kembali' => ["acuan/{$jenis}", $j['judul']]]) ?>
<?= $this->extend('kerangka') ?>
<?= $this->section('isi') ?>
<form class="card sempit" method="post" action="<?= site_url("acuan/{$jenis}/simpan") ?>">
    <div class="card-body"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $b['id'] ?: '' ?>"><div class="row g-3">
        <?php foreach ($j['kolom'] as $k => [$label, $rules]): ?><?= isian($k, $label, $k === 'pagu' ? untukIsian($b[$k] ?? null, 0) : ($b[$k] ?? ''), ['kolom' => 'col-12', 'wajib' => str_starts_with($rules, 'required')] + (isset($j['pilihan'][$k]) ? ['pilihan' => pilihan($j['pilihan'][$k])] : []) + ($k === 'pagu' ? ['angka' => 'rp', 'petunjuk' => 'Batas modal yang dipakai bersama oleh anggota kelompok. Tersedia lagi seiring pinjamannya dibayar.'] : [])) ?><?php endforeach ?>
    </div></div>
    <?= view('bagian/tombol', ['batal' => "acuan/{$jenis}"]) ?>
</form>
<?= $this->endSection() ?>
