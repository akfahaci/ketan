<?php $pager->setSurroundCount(1) ?>
<?php if ($pager->getPageCount() > 1): ?>
<nav aria-label="Halaman">
    <ul class="pagination m-0">
        <?php if ($pager->hasPrevious()): ?><li class="page-item"><a class="page-link" href="<?= $pager->getFirst() ?>">1</a></li><li class="page-item disabled"><span class="page-link">&hellip;</span></li><?php endif ?>
        <?php foreach ($pager->links() as $l): ?>
            <li class="page-item<?= $l['active'] ? ' active' : '' ?>"><a class="page-link" href="<?= $l['uri'] ?>"<?= $l['active'] ? ' aria-current="page"' : '' ?>><?= $l['title'] ?></a></li>
        <?php endforeach ?>
        <?php if ($pager->hasNext()): ?><li class="page-item disabled"><span class="page-link">&hellip;</span></li><li class="page-item"><a class="page-link" href="<?= $pager->getLast() ?>"><?= $pager->getPageCount() ?></a></li><?php endif ?>
    </ul>
</nav>
<?php endif ?>
