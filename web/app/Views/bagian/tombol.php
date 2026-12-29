<?php /** Kaki formulir. */ ?>
<div class="card-footer d-flex flex-wrap gap-2 justify-content-end"><a class="btn" href="<?= site_url($batal) ?>">Batal</a><?php if (! empty($lagi)): ?><button class="btn" type="submit" name="lagi" value="1">Simpan dan catat lagi</button><?php endif ?><button class="btn btn-primary" type="submit"><?= esc($teks ?? 'Simpan') ?></button></div>
