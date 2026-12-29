<div class="empty">
    <div class="empty-icon"><?= ikon($ikon ?? 'search') ?></div>
    <p class="empty-title"><?= esc($teks) ?></p>
    <?php if (! empty($tautan)): ?><div class="empty-action"><a class="btn btn-primary" href="<?= site_url($tautan[0]) ?>"><?= ikon('plus') ?><?= esc($tautan[1]) ?></a></div><?php endif ?>
</div>
