<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php foreach ($links as $key => $link): [$label, $path, $icon] = $link; $short = $link[3] ?? ''; ?>
    <a class="sender-nav-link" href="<?= base_url($path) ?>" <?= $key === $current_page ? 'aria-current="page"' : '' ?>>
        <i class="ti ti-<?= $icon ?>" aria-hidden="true"></i><?php if ($short): ?><span class="sender-nav-long"><?= $label ?></span><span class="sender-nav-short" aria-hidden="true"><?= $short ?></span><?php else: ?><span><?= $label ?></span><?php endif; ?>
    </a>
<?php endforeach; ?>
