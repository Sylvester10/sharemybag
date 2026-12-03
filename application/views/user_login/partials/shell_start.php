<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title><?= html_escape($title) ?> · <?= html_escape(business_name) ?></title>
    <link rel="icon" href="<?= business_favicon ?>">
    <link rel="stylesheet" href="<?= base_url('assets/login/css/main.css') ?>">
    <?php if (!empty($phone_input)): ?>
        <link rel="stylesheet" href="<?= base_url('assets/general/countryflags/dist/flat.css') ?>">
        <link rel="stylesheet" href="<?= base_url('assets/general/css/phone-input.css') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= base_url('assets/login/css/auth.css') ?>?v=<?= filemtime(FCPATH . 'assets/login/css/auth.css') ?>">
    <noscript><style>.smb-auth #preloader { display: none; }</style></noscript>
</head>
<body class="smb-auth">
    <?php $this->load->view('partials/sandbox_badge', ['sandbox_badge_fixed' => true]); ?>
    <div id="preloader" class="bg-light-subtle" aria-hidden="true">
        <div class="preloader-wrap">
            <div class="loading-bar"></div>
        </div>
    </div>
    <div class="auth-layout">
        <div class="auth-photo">
            <a href="<?= base_url() ?>"><img src="<?= business_logo_white ?>" alt="ShareMyBag home" height="48"></a>
            <figure class="auth-testimonial">
                <span class="auth-stars" aria-label="5 out of 5 stars">★★★★★</span>
                <blockquote>“Great alternative to traditional courier services. The process is fast, reliable, and affordable. It’s a sure plug!”</blockquote>
                <figcaption>
                    <img src="<?= base_url('assets/login/img/auth-testimonial.jpg') ?>" width="40" height="40" alt="">
                    <span><strong>Tolu A.</strong><span>London</span></span>
                </figcaption>
            </figure>
        </div>
        <main class="auth-main">
            <a class="auth-mobile-logo" href="<?= base_url() ?>"><img src="<?= business_logo ?>" alt="ShareMyBag home" height="44"></a>
            <div class="auth-content">
