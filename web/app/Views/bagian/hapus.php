<?php /** Tombol hapus dengan konfirmasi dua langkah, khusus admin. */ if (saya('peran') === 'admin'): ?>
<form method="post" action="<?= site_url($ke) ?>" data-yakin="<?= esc($tanya, 'attr') ?>"><?= csrf_field() ?><button class="btn btn-ghost-danger<?= empty($kecil) ? '' : ' btn-sm' ?>" type="submit"><?= ikon('trash') ?>Hapus</button></form>
<?php endif ?>
