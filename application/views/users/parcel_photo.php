<?php
defined('BASEPATH') or exit('No direct script access allowed');
$deadline = $closes ? $closes->format('j F') : '';
$asset = static function ($path) { return base_url($path) . '?v=' . filemtime(FCPATH . $path); };
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Parcel photo · <?= html_escape(business_name) ?></title>
    <link rel="icon" href="<?= business_favicon ?>">
    <link rel="stylesheet" href="<?= base_url('assets/users/css/styles.css') ?>">
    <?php foreach (['custom', 'sender', 'kyc', 'parcel-photo'] as $sheet): ?>
        <link rel="stylesheet" href="<?= $asset("assets/users/css/{$sheet}.css") ?>">
    <?php endforeach; ?>
</head>
<body class="sender-page kyc-page">
<main class="sender-main kyc" data-parcel-photo>
    <header class="kyc-bar"><img src="<?= business_logo ?>" alt="ShareMyBag" height="36"></header>
    <div class="kyc-body">
        <?php if (!$booking): ?>
            <section class="kyc-done">
                <div class="kyc-head">
                    <h1>This link doesn’t work</h1>
                    <p>Ask ShareMyBag to send you a new one.</p>
                </div>
            </section>
        <?php elseif ($closed): ?>
            <section class="kyc-done">
                <div class="kyc-head">
                    <h1>This link has closed</h1>
                    <p>It closed at 11:59pm UK time on <?= $deadline ?>. Contact ShareMyBag if you need help.</p>
                </div>
            </section>
        <?php else: ?>
            <form class="kyc-form kyc-step" action="<?= base_url('parcel-photo/' . $token . '/submit') ?>" data-photo-form>
                <div class="kyc-head">
                    <h1 data-photo-title>What has arrived?</h1>
                    <p data-photo-pick>Choose what is in this parcel, then take a photo of it.</p>
                    <p data-photo-chosen hidden><span data-photo-names></span> <button type="button" class="pp-change" data-photo-change>Change</button></p>
                </div>
                <div class="pp-pick" data-photo-pick>
                    <p class="pp-ref"><?= html_escape($booking->tracking_id ?: 'Booking #' . $booking->id) ?> · From <?= html_escape(sender_short_name($booking->user_fullname)) ?></p>
                    <ul class="pp-items" role="list">
                        <?php foreach ($items as $key => $item): $received = parcel_received_text($item['photos']); ?>
                            <li><label>
                                <input type="checkbox" value="<?= $key ?>" data-name="<?= html_escape($item['name']) ?>" <?= count($items) === 1 ? 'checked' : '' ?>>
                                <span><b><?= html_escape($item['name']) ?></b><small><?= $item['size'] ?></small><small class="pp-received" data-received="<?= $key ?>" <?= $received === '' ? 'hidden' : '' ?>><?= $received ?></small></span>
                            </label></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="kyc-camera" data-photo-camera hidden>
                    <video playsinline muted data-photo-video></video>
                    <img alt="Your photo of the parcel" data-photo-shot hidden>
                </div>
                <div class="kyc-actions" data-photo-start>
                    <button type="button" class="sender-button kyc-wide" data-photo-open><i class="ti ti-camera" aria-hidden="true"></i>Open camera</button>
                </div>
                <p class="pp-ref pp-again" data-photo-pick>Use this same link each time another parcel arrives.<?= $deadline ? ' It closes at 11:59pm UK time on ' . $deadline . '.' : '' ?></p>
                <div class="kyc-actions" data-photo-live hidden>
                    <button type="button" class="sender-button kyc-wide" data-photo-snap disabled><i class="ti ti-camera" aria-hidden="true"></i>Take photo</button>
                </div>
                <div class="kyc-actions" data-photo-review hidden>
                    <button type="button" class="sender-button sender-button-secondary" data-photo-retake><i class="ti ti-refresh" aria-hidden="true"></i>Retake</button>
                    <button type="submit" class="sender-button" data-photo-submit>Submit</button>
                </div>
                <div class="kyc-nocam" data-photo-nocam role="alert" hidden>
                    <p>We need your camera to take the photo. Allow camera access in your browser settings, then try again.</p>
                    <button type="button" class="sender-button sender-button-secondary kyc-wide" data-photo-retry><i class="ti ti-refresh" aria-hidden="true"></i>Try again</button>
                </div>
            </form>
            <section class="kyc-done" data-photo-done hidden>
                <span class="pp-tick" aria-hidden="true"><i class="ti ti-check"></i></span>
                <div class="kyc-head">
                    <h1 tabindex="-1">Photo saved</h1>
                    <p>Thank you. When another parcel arrives, open this same link again.</p>
                </div>
                <button type="button" class="sender-button sender-button-secondary kyc-wide" data-photo-another><i class="ti ti-camera" aria-hidden="true"></i>Add another parcel</button>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php if ($booking && !$closed): ?>
    <?php $this->load->view('partials/csrf_bootstrap'); ?>
    <?php foreach (['assets/general/js/jquery-3.7.1.min.js', 'assets/users/js/plugins/toastr-init.js', 'assets/users/js/parcel-photo.js'] as $script): ?>
        <script src="<?= $asset($script) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
