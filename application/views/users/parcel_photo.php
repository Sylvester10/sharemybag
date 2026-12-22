<?php
defined('BASEPATH') or exit('No direct script access allowed');
$done = $booking && $booking->received_at;
$items = $booking ? array_filter((array) json_decode((string) $booking->items), 'is_object') : array();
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
        <?php else: ?>
            <form class="kyc-form kyc-step" action="<?= base_url('parcel-photo/' . $token . '/submit') ?>" data-photo-form <?= $done ? 'hidden' : '' ?>>
                <div class="kyc-head">
                    <h1>Take a photo of this parcel</h1>
                    <p>This confirms you have it with you.</p>
                </div>
                <section class="sender-card pp-parcel" aria-label="Parcel">
                    <div class="pp-line"><strong><?= html_escape($booking->tracking_id ?: 'Booking #' . $booking->id) ?></strong><span>From <?= html_escape(sender_short_name($booking->user_fullname)) ?></span></div>
                    <ul role="list">
                        <?php foreach ($items as $item):
                            $unit = in_array(strtolower(trim((string) ($item->unit ?? ''))), ['pc', 'pcs', 'piece', 'pieces'], true) ? 'pc' : 'KG'; ?>
                            <li class="pp-line"><span><?= html_escape(trim((string) ($item->item_name ?? '')) ?: 'Item') ?></span><span><?= (float) ($item->size ?? 0) . ' ' . $unit ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
                <div class="kyc-camera" data-photo-camera hidden>
                    <video playsinline muted data-photo-video></video>
                    <img alt="Your photo of the parcel" data-photo-shot hidden>
                </div>
                <div class="kyc-actions" data-photo-start>
                    <button type="button" class="sender-button kyc-wide" data-photo-open><i class="ti ti-camera" aria-hidden="true"></i>Open camera</button>
                </div>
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
            <section class="kyc-done" data-photo-done <?= $done ? '' : 'hidden' ?>>
                <span class="pp-tick" aria-hidden="true"><i class="ti ti-check"></i></span>
                <div class="kyc-head">
                    <h1 tabindex="-1">Photo received</h1>
                    <p>Thank you. You can close this page.</p>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php if ($booking && !$done): ?>
    <?php $this->load->view('partials/csrf_bootstrap'); ?>
    <?php foreach (['assets/general/js/jquery-3.7.1.min.js', 'assets/users/js/plugins/toastr-init.js', 'assets/users/js/parcel-photo.js'] as $script): ?>
        <script src="<?= $asset($script) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
