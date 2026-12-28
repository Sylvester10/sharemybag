<?php
$stage = !empty($confirmed) ? 5 : (shipping_status_normalize($record->status) === 'Awaiting Collection' ? 3 : 4);
?>
<link rel="stylesheet" href="<?= base_url('assets/website/css/delivery.css') ?>">
<section class="delivery-card">
    <div class="delivery-row">
        <h2>Booking <?= html_escape($record->booking_tracking_id) ?></h2>
        <?= admin_record_status_pill(sender_steps()[$stage]) ?>
    </div>
    <?php require APPPATH . 'views/shared/parcel_progress.php'; ?>
    <?php if ($stage === 5 && empty($delivered_at)): ?>
        <p>Historical delivery · No photo or delivery date recorded.</p>
    <?php elseif ($stage === 5): ?>
        <div class="delivery-row">
            <b>Proof of delivery · Admin only</b>
            <?= form_open('track', ['target' => '_blank', 'rel' => 'noopener']) ?>
                <input type="hidden" name="reference" value="<?= html_escape($record->booking_tracking_id) ?>">
                <button type="submit">View public tracking →</button>
            <?= form_close() ?>
        </div>
        <p><?= html_escape($delivered_at) ?></p>
        <img src="<?= base_url('shipping/delivery_photo/' . $bookingId) ?>" alt="Proof of delivery" class="delivery-image">
    <?php else: ?>
        <div class="delivery-row">
            <small>Attach a delivery photo to confirm delivery.</small>
            <button type="button" id="open-delivery">Mark as delivered →</button>
        </div>
        <?php require __DIR__ . '/modal/delivery.php'; ?>
    <?php endif; ?>
</section>
