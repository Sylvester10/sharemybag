<?php
defined('BASEPATH') or exit('No direct script access allowed');
$steps = $is_nigeria
    ? ['id' => 'ID', 'address' => 'Address', 'social' => 'Social', 'selfie' => 'Selfie']
    : ['id' => 'ID', 'social' => 'Social', 'selfie' => 'Selfie'];
$platforms = [
    'instagram' => ['Instagram', '<i class="ti ti-brand-instagram" aria-hidden="true"></i>'],
    'facebook' => ['Facebook', '<i class="ti ti-brand-facebook" aria-hidden="true"></i>'],
    'twitter' => ['X (Twitter)', '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17.75 3h3.07l-6.7 7.66L22 21h-6.17l-4.83-6.32L5.47 21H2.4l7.17-8.2L2 3h6.33l4.37 5.77L17.75 3Zm-1.08 16.17h1.7L7.4 4.74H5.58l11.09 14.43Z"/></svg>'],
];
$check = '<i class="ti ti-check" aria-hidden="true"></i>';

$drop = function ($name, $id, $accept, $title, $sub) {
    ob_start(); ?>
    <div class="kyc-file" data-kyc-file>
        <label class="kyc-drop" for="<?= $id ?>" data-kyc-drop>
            <span class="kyc-drop-icon"><i class="ti ti-upload" aria-hidden="true"></i></span>
            <strong><?= $title ?></strong>
            <span class="kyc-meta"><?= $sub ?> · up to 5 MB</span>
            <span class="sender-button sender-button-secondary kyc-choose">Choose file</span>
        </label>
        <input class="kyc-file-input" type="file" name="<?= $name ?>" id="<?= $id ?>" accept="<?= $accept ?>" required>
        <div class="kyc-uploaded" data-kyc-uploaded hidden>
            <div class="sender-card kyc-uploaded-card">
                <span class="kyc-thumb" data-kyc-thumb></span>
                <span class="kyc-uploaded-copy"><strong data-kyc-name></strong><span class="kyc-meta" data-kyc-size></span></span>
                <span class="kyc-pill"><i class="ti ti-check" aria-hidden="true"></i>Uploaded</span>
            </div>
            <div class="kyc-file-actions">
                <label class="kyc-text-button" for="<?= $id ?>"><i class="ti ti-refresh" aria-hidden="true"></i>Replace</label>
                <button type="button" class="kyc-text-button kyc-remove" data-kyc-remove><i class="ti ti-trash" aria-hidden="true"></i>Remove</button>
            </div>
        </div>
    </div>
    <?php return ob_get_clean();
};
?>
<div class="kyc" data-kyc data-state="<?= $kyc_state ?>" data-steps="<?= html_escape(json_encode(array_keys($steps))) ?>">
    <header class="kyc-bar">
        <a class="kyc-icon-button" href="<?= base_url('profile') ?>" aria-label="Close" data-kyc-close><i class="ti ti-x" aria-hidden="true"></i></a>
        <button type="button" class="kyc-icon-button" aria-label="Back" data-kyc-back hidden><i class="ti ti-arrow-left" aria-hidden="true"></i></button>
        <span class="kyc-title">Verify your ID</span>
        <?php if ($kyc_state === 'form'): ?>
            <ol class="kyc-stepper" aria-label="Steps" data-kyc-stepper hidden>
                <?php $n = 0; foreach ($steps as $key => $label): $n++; ?>
                    <li data-kyc-dot="<?= $key ?>"><span class="kyc-dot"><span data-kyc-num><?= $n ?></span><?= $check ?></span><?= $label ?></li>
                <?php endforeach; ?>
            </ol>
            <span class="kyc-mobile-step" data-kyc-mobile-step hidden></span>
            <span class="kyc-progress" data-kyc-progress hidden><b></b></span>
        <?php endif; ?>
    </header>

    <div class="kyc-body">
        <?php if ($kyc_state === 'form'): ?>
            <form class="kyc-form" id="kycForm" action="<?= base_url('kyc/verify_ajax') ?>" method="post" enctype="multipart/form-data" novalidate>
                <section class="kyc-step" data-kyc-step="intro" aria-labelledby="kyc-intro-title">
                    <div class="kyc-head">
                        <h1 id="kyc-intro-title">Before you start</h1>
                        <p>Have these ready.</p>
                    </div>
                    <?php if ($rejection): ?>
                        <div class="kyc-alert" role="status">
                            <i class="ti ti-alert-circle" aria-hidden="true"></i>
                            <span><strong>We couldn’t approve your last submission</strong><?= html_escape($rejection['reason']) ?>.<?php if ($rejection['note'] !== ''): ?> <?= html_escape($rejection['note']) ?><?php endif; ?> Please upload new documents.</span>
                        </div>
                    <?php endif; ?>
                    <ul class="sender-card kyc-needs" role="list">
                        <li><span class="kyc-need-icon"><i class="ti ti-id" aria-hidden="true"></i></span><span><strong>A photo of your ID</strong><span class="kyc-meta"><?= html_escape(implode(', ', array_slice(array_values($id_options), 0, -1)) . ' or ' . end($id_options)) ?></span></span></li>
                        <?php if ($is_nigeria): ?>
                            <li><span class="kyc-need-icon"><i class="ti ti-map-pin" aria-hidden="true"></i></span><span><strong>Proof of address</strong><span class="kyc-meta">Utility bill or bank statement from the last 3 months</span></span></li>
                        <?php endif; ?>
                        <li><span class="kyc-need-icon"><i class="ti ti-user-circle" aria-hidden="true"></i></span><span><strong>One social account</strong><span class="kyc-meta">Instagram, Facebook or X</span></span></li>
                        <li><span class="kyc-need-icon"><i class="ti ti-camera" aria-hidden="true"></i></span><span><strong>A selfie</strong><span class="kyc-meta">Taken on this device</span></span></li>
                    </ul>
                    <ul class="kyc-tips kyc-tips-stack" role="list">
                        <li><?= $check ?>Good light, nothing covering your face or ID</li>
                        <li><?= $check ?>All four corners of your ID in the photo</li>
                        <li><?= $check ?>An ID that hasn’t expired</li>
                        <li><?= $check ?>JPG or PNG<?= $is_nigeria ? ' (PDF for proof of address)' : '' ?></li>
                    </ul>
                    <button type="button" class="sender-button kyc-wide" data-kyc-next>Start</button>
                </section>

                <section class="kyc-step" data-kyc-step="id" aria-labelledby="kyc-id-title" hidden>
                    <div class="kyc-head"><h1 id="kyc-id-title">Photo of your ID</h1></div>
                    <fieldset class="kyc-field">
                        <legend>ID type</legend>
                        <div class="kyc-seg">
                            <?php $first = true; foreach ($id_options as $value => $label): ?>
                                <label><input type="radio" name="id_type" value="<?= html_escape($value) ?>" <?= $first ? 'checked' : '' ?>><span><?= html_escape($label) ?></span></label>
                            <?php $first = false; endforeach; ?>
                        </div>
                    </fieldset>
                    <?= $drop('id_photo', 'kyc-id-photo', '.jpg,.jpeg,.png,image/jpeg,image/png', 'Upload a photo of your ID', 'JPG or PNG') ?>
                    <button type="button" class="sender-button kyc-wide" data-kyc-next disabled>Continue</button>
                </section>

                <?php if ($is_nigeria): ?>
                    <section class="kyc-step" data-kyc-step="address" aria-labelledby="kyc-address-title" hidden>
                        <div class="kyc-head">
                            <h1 id="kyc-address-title">Proof of address</h1>
                            <p>A utility bill or bank statement from the last 3 months, or a driver’s license.</p>
                        </div>
                        <?= $drop('utility', 'kyc-utility', '.jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf', 'Upload your document', 'JPG, PNG or PDF') ?>
                        <button type="button" class="sender-button kyc-wide" data-kyc-next disabled>Continue</button>
                    </section>
                <?php endif; ?>

                <section class="kyc-step" data-kyc-step="social" aria-labelledby="kyc-social-title" hidden>
                    <div class="kyc-head">
                        <h1 id="kyc-social-title">Add one social account</h1>
                        <p>Pick the one you use most.</p>
                    </div>
                    <fieldset class="kyc-platforms">
                        <legend class="visually-hidden">Platform</legend>
                        <?php $first = true; foreach ($platforms as $value => [$label, $icon]): ?>
                            <label class="sender-card kyc-platform">
                                <input type="radio" name="platform" value="<?= $value ?>" data-label="<?= html_escape($label) ?>" <?= $first ? 'checked' : '' ?>>
                                <span class="kyc-radio" aria-hidden="true"></span><?= $icon ?><span><?= $label ?></span>
                            </label>
                        <?php $first = false; endforeach; ?>
                    </fieldset>
                    <div class="kyc-field">
                        <label for="kyc-handle" data-kyc-handle-label>Instagram handle</label>
                        <span class="kyc-handle"><span aria-hidden="true">@</span><input type="text" id="kyc-handle" data-kyc-handle autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="60" required></span>
                        <input type="hidden" name="socials" data-kyc-socials>
                    </div>
                    <button type="button" class="sender-button kyc-wide" data-kyc-next disabled>Continue</button>
                </section>

                <section class="kyc-step" data-kyc-step="selfie" aria-labelledby="kyc-selfie-title" hidden>
                    <div class="kyc-head"><h1 id="kyc-selfie-title">Take a selfie</h1></div>
                    <div class="kyc-camera" data-kyc-camera>
                        <video playsinline muted data-kyc-video></video>
                        <img alt="Your selfie" data-kyc-shot hidden>
                        <span class="kyc-oval" aria-hidden="true"></span>
                        <span class="kyc-camera-tag" data-kyc-camera-tag role="status">Starting camera…</span>
                    </div>
                    <div class="kyc-actions" data-kyc-live>
                        <button type="button" class="sender-button kyc-wide" data-kyc-snap disabled><i class="ti ti-camera" aria-hidden="true"></i>Take photo</button>
                    </div>
                    <div class="kyc-actions" data-kyc-review hidden>
                        <button type="button" class="sender-button sender-button-secondary" data-kyc-retake><i class="ti ti-refresh" aria-hidden="true"></i>Retake</button>
                        <button type="submit" class="sender-button" data-kyc-submit>Submit</button>
                    </div>
                    <div class="kyc-nocam" data-kyc-nocam role="alert" hidden>
                        <p>We need your camera to take the selfie. Allow camera access in your browser settings, then try again.</p>
                        <button type="button" class="sender-button sender-button-secondary kyc-wide" data-kyc-retry><i class="ti ti-refresh" aria-hidden="true"></i>Try again</button>
                    </div>
                </section>
            </form>
        <?php endif; ?>

        <section class="kyc-step kyc-done" data-kyc-step="done" aria-labelledby="kyc-done-title" <?= $kyc_state === 'form' ? 'hidden' : '' ?>>
            <?php if ($kyc_state === 'approved'): ?>
                <dotlottie-wc class="kyc-lottie" src="https://lottie.host/3f6b6bf3-6917-4f30-b234-da901f7c8f40/yFd7ZAKz3H.lottie" autoplay></dotlottie-wc>
                <div class="kyc-head">
                    <h1 id="kyc-done-title">Your ID is verified</h1>
                    <p>You can book space with any traveller.</p>
                </div>
            <?php else: ?>
                <dotlottie-wc class="kyc-lottie" src="https://lottie.host/6bf620d7-b72a-4a2c-876f-2e8a025a53f1/SzcSAio8JH.lottie" autoplay loop></dotlottie-wc>
                <div class="kyc-head">
                    <h1 id="kyc-done-title" tabindex="-1">We’re checking your ID</h1>
                    <p>You’ll be notified by email once it’s done.</p>
                </div>
            <?php endif; ?>
            <div class="kyc-done-actions">
                <a class="sender-button kyc-wide" href="<?= base_url('dashboard') ?>">Continue</a>
                <?php if ($kyc_state !== 'approved' && $support_url): ?>
                    <a class="sender-button sender-button-chat kyc-wide" href="<?= html_escape($support_url) ?>" target="_blank" rel="noopener noreferrer"><i class="ti ti-brand-whatsapp" aria-hidden="true"></i>Need it sooner? Message us</a>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
