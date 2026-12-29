<?php /** Pemilih foto di formulir. $ada: jumlah foto yang sudah tersimpan. */ $salah = session('salah')['foto'] ?? null; $sisa = \App\Libraries\Foto::MAKS - (int) ($ada ?? 0) ?>
<div class="col-12">
    <label class="form-label" for="foto"><?= empty($ada) ? 'Foto' : 'Tambah foto' ?></label>
    <input class="form-control<?= $salah ? ' is-invalid' : '' ?>" type="file" id="foto" name="foto[]" accept="image/*" multiple data-foto="<?= $sisa ?>" aria-describedby="foto-pesan">
    <div class="form-hint" id="foto-pesan" role="status">Boleh dikosongkan. Paling banyak <?= \App\Libraries\Foto::MAKS ?> foto, dikecilkan otomatis sebelum dikirim.</div>
    <?php if ($salah): ?><div class="invalid-feedback d-block"><?= esc($salah) ?></div><?php endif ?>
    <div class="foto-pratinjau" id="foto-pratinjau"></div>
</div>
