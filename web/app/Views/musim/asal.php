<?php /** Formulir yang dibuka dari halaman musim kembali ke musim itu sesudah disimpan. */ $asal = (int) service('request')->getGet('musim') ?>
<?php if ($asal): ?><input type="hidden" name="musim" value="<?= $asal ?>"><?php endif ?>
