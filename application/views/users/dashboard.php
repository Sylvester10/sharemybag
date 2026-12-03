<?php
defined('BASEPATH') or exit('No direct script access allowed');
$first_name = trim((string) $user_details->firstname);
$hour = (int) $now->format('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$verification = (int) $user_details->is_verified;
$next = $parcels['next'];
$needs_setup = $verification === VERIFY_NONE || $profile_incomplete;
$profile_gap = sender_profile_gap($user_details);
$landmark_country = $next['country'] ?? ($recent_routes[0]['to'] ?? '');
?>
<div class="sender-home-grid">
    <header class="sender-card sender-hello">
        <?php if ($now->format('n') === '12'): // Seasonal: shows in December only, gone from 1 January ?>
        <svg class="sender-hello-hat" viewBox="0 0 120 100" aria-hidden="true" focusable="false">
            <path d="M18 72C24 42 46 14 78 12c14-1 26 8 30 22-8-6-16-7-22-3 6 13 10 27 12 41z" fill="#d7263d"/>
            <path d="M62 21c12 9 23 27 28 51h8c-2-14-6-28-12-41z" fill="#b01c30"/>
            <rect x="8" y="62" width="100" height="24" rx="12" fill="#fff" stroke="#e6e7ea" stroke-width="2"/>
            <circle cx="108" cy="38" r="11" fill="#fff" stroke="#e6e7ea" stroke-width="2"/>
        </svg>
        <?php endif; ?>
        <div class="sender-hello-text">
            <h1><?= html_escape($greeting . ($first_name !== '' ? ', ' . $first_name : '')) ?></h1>
            <p><?= html_escape(sender_quote()) ?></p>
        </div>
        <img class="sender-hello-art" src="<?= base_url('assets/users/images/backgrounds/welcome-bg.svg') ?>" alt="" width="326" height="196" aria-hidden="true">
    </header>

    <div class="sender-stats">
        <a class="sender-card sender-stat" href="<?= base_url('history?filter=active') ?>">
            <span><strong><?= (int) $active_bookings ?></strong><small>Active</small></span>
            <i class="ti ti-package" aria-hidden="true"></i>
        </a>
        <a class="sender-card sender-stat" href="<?= base_url('user_bookings') ?>">
            <span><strong><?= (int) $available_travellers ?></strong><small>Available travellers</small></span>
            <i class="ti ti-plane" aria-hidden="true"></i>
        </a>
    </div>

    <?php if ($account_on_hold): ?>
        <div class="sender-home-side">
            <?php $this->load->view('users/partials/sender_hold', ['support_url' => $support_url]); ?>
        </div>
    <?php elseif ($needs_setup): ?>
        <?php $steps_done = 2 + (int) !$profile_incomplete + (int) ($verification === VERIFY_APPROVED); ?>
        <section class="sender-banner sender-setup sender-home-side" aria-labelledby="sender-setup-title">
            <div class="sender-stack">
            <div class="sender-setup-heading">
                <h2 id="sender-setup-title">To do</h2>
                <div class="sender-progress">
                    <progress value="<?= $steps_done ?>" max="4" aria-label="Account setup progress"></progress>
                    <span><?= $steps_done ?> of 4</span>
                </div>
            </div>
            <ul class="sender-checklist">
                <li class="sender-step-done"><i class="ti ti-check" aria-label="Complete"></i><span>Create your account</span></li>
                <li class="sender-step-done"><i class="ti ti-check" aria-label="Complete"></i><span>Verify your email</span></li>
                <li class="<?= $profile_incomplete ? 'sender-step-current' : 'sender-step-done' ?>">
                    <i class="ti <?= $profile_incomplete ? 'ti-circle' : 'ti-check' ?>" aria-hidden="true"></i>
                    <span><?= html_escape($profile_gap['step'] ?? 'Add phone and address') ?></span>
                    <?php if ($profile_incomplete && $profile_gap): ?><a class="sender-button sender-button-small" href="<?= base_url($profile_gap['path']) ?>"><?= html_escape($profile_gap['action']) ?></a><?php endif; ?>
                </li>
                <li class="<?= $verification === VERIFY_APPROVED ? 'sender-step-done' : ($profile_incomplete ? 'sender-step-later' : 'sender-step-current') ?>">
                    <i class="ti <?= $verification === VERIFY_APPROVED ? 'ti-check' : 'ti-circle' ?>" aria-hidden="true"></i>
                    <span>Verify your identity</span>
                    <?php if (!$profile_incomplete && $verification === VERIFY_NONE): ?><a class="sender-button sender-button-small" href="<?= base_url('kyc') ?>">Begin</a><?php endif; ?>
                </li>
            </ul>
            </div>
            <?php $this->load->view('users/partials/sender_illustration', ['illustration' => $profile_incomplete ? 'address' : 'identity']); ?>
        </section>
    <?php elseif ($verification === VERIFY_PENDING): ?>
        <section class="sender-banner sender-review sender-home-side" aria-labelledby="sender-review-title">
            <div class="sender-stack">
                <span class="sender-pill sender-pill-warning">In review</span>
                <h2 id="sender-review-title">We’re checking your ID</h2>
                <p>You’ll be notified by email once it’s done.</p>
                <?php if ($support_url): ?>
                    <a class="sender-button sender-button-chat" href="<?= html_escape($support_url) ?>">
                        <i class="ti ti-brand-whatsapp" aria-hidden="true"></i>Need it sooner? Message us
                    </a>
                <?php endif; ?>
            </div>
            <?php $this->load->view('users/partials/sender_illustration', ['illustration' => 'review']); ?>
        </section>
    <?php else: ?>
        <section class="sender-banner sender-up-next sender-home-side" aria-labelledby="sender-next-title">
            <?php $this->load->view('users/partials/sender_landmark', ['country' => $landmark_country]); ?>
            <h2 id="sender-next-title" class="sender-banner-label">Up next</h2>
            <?php if ($next): ?>
                <div class="sender-event">
                    <time class="sender-date-tile" datetime="<?= $next['date']->format('Y-m-d') ?>">
                        <span><?= $next['date']->format('M') ?></span><strong><?= $next['date']->format('j') ?></strong>
                    </time>
                    <div class="sender-stack">
                        <h3><?= html_escape($next['title']) ?></h3>
                        <?php if ($next['address']): ?><p><?= html_escape($next['address']) ?></p><?php endif; ?>
                        <p><?= html_escape(implode(' · ', array_filter([$next['route'], $next['address'] ? $next['schedule'] : $next['traveller']]))) ?></p>
                    </div>
                </div>
                <a class="sender-button" href="<?= html_escape($next['href']) ?>">View booking</a>
            <?php else: ?>
                <div class="sender-stack">
                    <h3><?= $active_bookings ? 'Nothing to drop off' : 'No parcels on the way' ?></h3>
                    <?php if ($recent_routes): ?><p>Send again on a recent route.</p><?php endif; ?>
                    <?php $this->load->view('users/partials/sender_route_chips', ['routes' => $recent_routes, 'compact' => true]); ?>
                </div>
                <a class="sender-button" href="<?= base_url('user_bookings') ?>"><i class="ti ti-briefcase" aria-hidden="true"></i>Send a parcel</a>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>

<div class="sender-home-links">
    <a class="sender-card sender-support-card" href="<?= base_url('travellers') ?>">
        <i class="ti ti-plane-tilt sender-support-icon" aria-hidden="true"></i>
        <span class="sender-support-copy"><strong>Become a traveller</strong><small>Earn from your spare luggage space</small></span>
        <i class="ti ti-chevron-right" aria-hidden="true"></i>
    </a>
    <?php if ($support_url): ?>
        <div class="sender-card sender-support-card">
            <span class="sender-support-copy"><strong>Questions?</strong><small>We reply on WhatsApp</small></span>
            <a class="sender-button sender-button-small sender-button-chat" href="<?= html_escape($support_url) ?>" aria-label="Chat on WhatsApp">
                <i class="ti ti-brand-whatsapp" aria-hidden="true"></i>Chat
            </a>
        </div>
    <?php endif; ?>
</div>
