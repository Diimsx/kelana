<?php

/**
 * Tailwind CSS Pagination Template for Kelana
 *
 * @var \CodeIgniter\Pager\PagerRenderer $pager
 */
$pager->setSurroundCount(2);
?>

<nav aria-label="Navigasi halaman">
    <ul class="flex items-center gap-1 justify-center">
        <?php if ($pager->hasPrevious()) : ?>
            <li>
                <a href="<?= $pager->getFirst() ?>" class="inline-flex items-center justify-center w-9 h-9 rounded-lg text-xs font-semibold text-ink-soft hover:bg-brand-50 hover:text-brand-600 transition" title="Halaman pertama">
                    &laquo;
                </a>
            </li>
            <li>
                <a href="<?= $pager->getPrevious() ?>" class="inline-flex items-center justify-center w-9 h-9 rounded-lg text-xs font-semibold text-ink-soft hover:bg-brand-50 hover:text-brand-600 transition" title="Sebelumnya">
                    &lsaquo;
                </a>
            </li>
        <?php endif ?>

        <?php foreach ($pager->links() as $link) : ?>
            <li>
                <a href="<?= $link['uri'] ?>"
                   class="inline-flex items-center justify-center w-9 h-9 rounded-lg text-xs font-semibold transition
                          <?= $link['active'] ? 'bg-brand-500 text-white shadow-sm' : 'text-ink-soft hover:bg-brand-50 hover:text-brand-600' ?>">
                    <?= $link['title'] ?>
                </a>
            </li>
        <?php endforeach ?>

        <?php if ($pager->hasNext()) : ?>
            <li>
                <a href="<?= $pager->getNext() ?>" class="inline-flex items-center justify-center w-9 h-9 rounded-lg text-xs font-semibold text-ink-soft hover:bg-brand-50 hover:text-brand-600 transition" title="Selanjutnya">
                    &rsaquo;
                </a>
            </li>
            <li>
                <a href="<?= $pager->getLast() ?>" class="inline-flex items-center justify-center w-9 h-9 rounded-lg text-xs font-semibold text-ink-soft hover:bg-brand-50 hover:text-brand-600 transition" title="Halaman terakhir">
                    &raquo;
                </a>
            </li>
        <?php endif ?>
    </ul>
</nav>
