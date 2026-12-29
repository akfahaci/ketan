<?php foreach (['sukses' => ['success', 'check'], 'gagal' => ['danger', 'alert-triangle'], 'error' => ['danger', 'alert-triangle']] as $k => [$warna, $i]): ?>
    <?php if (is_string($pesan = session()->getFlashdata($k))): ?>
        <div class="alert alert-<?= $warna ?>" role="<?= $warna === 'danger' ? 'alert' : 'status' ?>">
            <div class="alert-icon"><?= ikon($i, 'icon alert-icon') ?></div><div><?= esc($pesan) ?></div>
        </div>
    <?php endif ?>
<?php endforeach ?>
