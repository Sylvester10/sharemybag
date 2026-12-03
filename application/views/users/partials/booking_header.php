<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<header class="book-top<?= $current_page === 'confirmation' ? ' book-top-confirmation' : '' ?>">
    <?php if ($current_page === 'confirmation'): ?>
        <a href="<?= base_url('dashboard') ?>"><img src="<?= business_logo ?>" alt="ShareMyBag home" height="28"></a>
    <?php else: ?>
        <a class="book-close" href="<?= base_url('user_bookings?' . http_build_query(['from' => $traveller_details->location, 'to' => $traveller_details->destination])) ?>" data-book-close aria-label="Close booking">
            <i class="ti ti-x" aria-hidden="true"></i>
        </a>
        <button class="book-close" type="button" data-book-mobile-back aria-label="Previous step" hidden><i class="ti ti-arrow-left" aria-hidden="true"></i></button>
        <?php
        $route_from = $traveller_details->location;
        $route_to = $traveller_details->destination;
        $route_areas = array_filter([trim((string) $traveller_details->current_state), trim((string) $traveller_details->arrival_state)]);
        ?>
        <span class="book-route">
            <strong>
                <?= html_escape($route_from) ?> <i class="cf-16 cf-<?= html_escape(country_to_code($route_from)) ?>" aria-hidden="true"></i>
                <span aria-label="to">→</span>
                <?= html_escape($route_to) ?> <i class="cf-16 cf-<?= html_escape(country_to_code($route_to)) ?>" aria-hidden="true"></i>
            </strong>
            <span class="book-route-detail">
                <?php if (count($route_areas) === 2): ?><span><?= html_escape(implode(' → ', $route_areas)) ?></span><?php endif; ?>
                <time datetime="<?= html_escape(substr($traveller_details->travel_date, 0, 10)) ?>"><?= date('D j M', strtotime($traveller_details->travel_date)) ?></time>
            </span>
        </span>
        <ol class="book-stepper" aria-label="Booking steps">
            <?php foreach (['Parcel', 'Pickup', 'Delivery', 'Pay'] as $index => $step): ?>
                <li><button type="button" data-book-step="<?= $index ?>" <?= $index === 0 ? 'aria-current="step"' : '' ?> disabled>
                    <span class="book-step-number"><span><?= $index + 1 ?></span><i class="ti ti-check" aria-hidden="true"></i></span><?= $step ?>
                </button></li>
            <?php endforeach; ?>
        </ol>
        <span class="book-mobile-step">
            <span class="book-step-ring" aria-hidden="true"><span data-book-step-count>1/4</span></span>
            <span data-book-step-label aria-live="polite">Parcel</span>
        </span>
        <progress class="visually-hidden" value="1" max="4" aria-label="Booking progress"></progress>
    <?php endif; ?>
</header>
