<?php
defined('BASEPATH') or exit('No direct script access allowed');
$nav = [
    'home' => ['Home', 'dashboard', 'aperture'],
    'send' => ['Send a parcel', 'user_bookings', 'briefcase', 'Send'],
    'bookings' => ['Bookings', 'history', 'file-text'],
    'market' => ['Traveller’s Market', 'market_place', 'basket', 'Market'],
    'profile' => ['Profile', 'profile', 'user-circle'],
];
$firstname = trim((string) $user_details->firstname);
$lastname = trim((string) $user_details->lastname);
$initials = mb_strtoupper(mb_substr($firstname, 0, 1) . mb_substr($lastname, 0, 1));
$booking_layout = in_array($current_page, ['checkout', 'confirmation'], true);
$nav_page = $booking_layout ? 'send' : ($current_page === 'kyc' ? 'profile' : $current_page);
if (!isset($support_url)) {
    $this->load->helper('sender');
    $support_url = sender_support_url();
}
// Chosen on the Profile page and kept in this browser.
$dark_mode = ($_COOKIE['smb_theme'] ?? '') === 'dark';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= $dark_mode ? 'dark' : 'light' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= html_escape(business_description) ?>">
    <meta name="keywords" content="<?= html_escape(business_keywords) ?>">
    <title><?= html_escape($title) ?> · <?= html_escape(business_name) ?></title>
    <link rel="icon" href="<?= business_favicon ?>">
    <link rel="stylesheet" href="<?= base_url('assets/users/css/styles.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/users/css/custom.css') ?>?v=<?= filemtime(FCPATH . 'assets/users/css/custom.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/general/countryflags/dist/flat.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/users/css/sender.css') ?>?v=<?= filemtime(FCPATH . 'assets/users/css/sender.css') ?>">
    <?php if ($booking_layout): ?>
        <link rel="stylesheet" href="<?= base_url('assets/users/css/book-space.css') ?>?v=<?= filemtime(FCPATH . 'assets/users/css/book-space.css') ?>">
        <?php if ($current_page === 'checkout'): ?>
            <link rel="stylesheet" href="<?= base_url('assets/general/css/phone-input.css') ?>">
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($current_page === 'profile'): ?>
        <link rel="stylesheet" href="<?= base_url('assets/general/css/phone-input.css') ?>">
        <link rel="stylesheet" href="<?= base_url('assets/users/css/profile.css') ?>?v=<?= filemtime(FCPATH . 'assets/users/css/profile.css') ?>">
    <?php endif; ?>
    <?php if ($current_page === 'kyc'): ?>
        <link rel="stylesheet" href="<?= base_url('assets/users/css/kyc.css') ?>?v=<?= filemtime(FCPATH . 'assets/users/css/kyc.css') ?>">
    <?php endif; ?>
    <?php if ($current_page === 'bookings'): ?>
        <link rel="stylesheet" href="<?= base_url('assets/users/css/bookings.css') ?>?v=<?= filemtime(FCPATH . 'assets/users/css/bookings.css') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= base_url('assets/users/css/sender-dark.css') ?>?v=<?= filemtime(FCPATH . 'assets/users/css/sender-dark.css') ?>">
    <noscript><style>.sender-page #preloader { display: none; }</style></noscript>
</head>
<body class="sender-page<?= $booking_layout ? ' booking-page' : '' ?><?= $current_page === 'kyc' ? ' kyc-page' : '' ?>">
    <div id="preloader" class="bg-light-subtle" aria-hidden="true">
        <div class="preloader-wrap"><div class="loading-bar"></div></div>
    </div>
    <a href="#sender-content" class="visually-hidden-focusable sender-skip">Skip to content</a>
    <div class="sender-shell">
        <aside class="sender-sidebar">
            <a class="sender-logo" href="<?= base_url('dashboard') ?>"><img src="<?= business_logo ?>" alt="ShareMyBag home" height="44"></a>
            <nav aria-label="Main navigation">
                <?php $this->load->view('users/partials/sender_nav', ['links' => $nav, 'current_page' => $nav_page]); ?>
            </nav>
            <div class="sender-sidebar-bottom">
                <a class="sender-nav-link sender-nav-signout" href="<?= base_url('logout') ?>"><i class="ti ti-logout" aria-hidden="true"></i>Sign out</a>
            </div>
        </aside>
        <header class="sender-mobile-header <?= in_array($current_page, ['send', 'checkout'], true) ? 'sender-mobile-header-send' : '' ?>">
            <a class="sender-logo" href="<?= base_url('dashboard') ?>"><img src="<?= business_logo ?>" alt="ShareMyBag home" height="34"></a>
            <a class="sender-avatar" href="<?= base_url('profile') ?>" aria-label="Profile"><?= html_escape($initials) ?></a>
        </header>
        <nav class="sender-mobile-nav" aria-label="Main navigation">
            <?php $this->load->view('users/partials/sender_nav', ['links' => $nav, 'current_page' => $nav_page]); ?>
        </nav>
        <main class="sender-main" id="sender-content" tabindex="-1">
            <?php if ($current_page === 'checkout'): ?>
                <?php $this->load->view('users/partials/booking_header'); ?>
            <?php endif; ?>
            <?php $this->load->view('partials/sandbox_badge'); ?>
            <?php
            // Redirect messages are shown as toasts by sender_footer.
            $sender_toasts = [];
            foreach (['status_success' => 'success', 'status_msg' => 'success', 'status_error' => 'error', 'status_msg_error' => 'error'] as $flash_key => $type) {
                if ($message = $this->session->flashdata($flash_key)) {
                    $sender_toasts[] = [
                        'type' => $type,
                        'msg' => trim(strip_tags((string) $message)),
                        'title' => (string) ($this->session->flashdata('title') ?: ($type === 'error' ? 'Error' : 'Success')),
                        'timeout' => (int) ($this->session->flashdata('msg_timeout') ?: 6000),
                    ];
                }
            }
            $this->load->vars(['sender_toasts' => $sender_toasts]);
            ?>
