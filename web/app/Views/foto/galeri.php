<?php /** Foto sebuah catatan, dengan formulir untuk menambahnya. */ ?>
<div class="card"><div class="card-header"><h2 class="card-title">Foto</h2></div>
    <?php if ($foto): ?><div class="card-body galeri"><?php foreach ($foto as $i => $f): $u = site_url('foto/' . $f['id']) ?><figure><a href="<?= $u ?>"><img src="<?= $u ?>" alt="Foto <?= $i + 1 ?>: <?= esc($nama, 'attr') ?>" loading="lazy"></a><?= view('bagian/hapus', ['ke' => "foto/{$f['id']}/hapus", 'tanya' => 'Hapus foto ini?', 'kecil' => true]) ?></figure><?php endforeach ?></div>
    <?php else: ?><div class="card-body text-secondary">Belum ada foto.</div><?php endif ?>
    <?php if ($boleh && count($foto) < \App\Libraries\Foto::MAKS): ?>
    <form class="card-footer" method="post" action="<?= site_url("foto/{$sumber}/{$id}") ?>" enctype="multipart/form-data"><?= csrf_field() ?><?= view('foto/isian', ['ada' => count($foto)]) ?><button class="btn btn-primary mt-3" type="submit">Simpan foto</button></form>
    <?php endif ?>
</div>
