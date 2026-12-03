<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php if ($routes): ?>
    <?php $countries = ['United Kingdom' => ['UK', 'gb'], 'Nigeria' => ['Nigeria', 'ng'], 'Canada' => ['Canada', 'ca']]; ?>
    <div class="sender-route-chips">
        <?php foreach ($routes as $route): ?>
            <?php
            [$from_label, $from_flag] = $countries[$route['from']] ?? [$route['from'], ''];
            [$to_label, $to_flag] = $countries[$route['to']] ?? [$route['to'], ''];
            ?>
            <a href="<?= html_escape(base_url('user_bookings?' . http_build_query($route))) ?>" class="sender-route-chip" data-route-from="<?= html_escape($route['from']) ?>" data-route-to="<?= html_escape($route['to']) ?>">
                <?php if ($from_flag): ?><i class="cf-16 cf-<?= $from_flag ?>" aria-hidden="true"></i><?php endif; ?>
                <?= html_escape($from_label) ?> <span aria-label="to">→</span> <?= html_escape($to_label) ?>
                <?php if ($to_flag && empty($compact)): ?><i class="cf-16 cf-<?= $to_flag ?>" aria-hidden="true"></i><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
