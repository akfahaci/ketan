<?php /** Pencarian dan saringan di atas daftar. $pilih: nama => [label, pilihan]. */ ?>
<form class="card-header saringan" method="get" role="search">
    <div class="input-icon"><span class="input-icon-addon"><?= ikon('search') ?></span><input type="search" class="form-control" name="q" value="<?= esc($s['q'], 'attr') ?>" placeholder="<?= esc($cari, 'attr') ?>" aria-label="<?= esc($cari, 'attr') ?>"></div>
    <button class="btn" type="submit">Cari</button>
    <?php foreach ($pilih as $k => [$label, $isi]): ?>
        <select class="form-select" name="<?= $k ?>" aria-label="<?= esc($label, 'attr') ?>" data-kirim>
            <option value=""><?= esc($label) ?></option>
            <?php foreach ($isi as $nilai => $teks): ?><option value="<?= esc($nilai, 'attr') ?>"<?= (string) $nilai === $s[$k] ? ' selected' : '' ?>><?= esc($teks) ?></option><?php endforeach ?>
        </select>
    <?php endforeach ?>
    <?php if (array_filter($s)): ?><a class="btn btn-ghost-secondary" href="<?= current_url() ?>">Hapus saringan</a><?php endif ?>
</form>
