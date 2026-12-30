<?php
$messages = [
    'Payment received. Your parcel is ready to hand over to the traveller.',
    'Your traveller has your parcel.',
    'Your parcel has arrived at its destination country.',
    'Your parcel is waiting for courier collection.',
    'Your parcel is with the courier for delivery.',
    $delivered_at ? 'Delivered on ' . $delivered_at : 'Delivery recorded without a delivery date.',
];
?>
    <?php if ($error): ?>
        <section class="smb-public-card" role="alert">
            <h2><?= html_escape($error) ?></h2>
            <?php if ($error === 'Booking not found'): ?><p>Check the reference in your confirmation email and try again.</p><?php endif; ?>
        </section>
    <?php elseif (!empty($not_received)): ?>
        <section class="smb-public-card" aria-label="Tracking result">
            <h2>Parcel Not Received</h2>
            <p>The traveller did not receive this parcel. The booking is closed.</p>
        </section>
    <?php elseif ($stage !== null): ?>
        <section class="smb-public-card" aria-label="Tracking result">
            <h2><?= html_escape(sender_steps()[$stage]) ?></h2>
            <p><?= html_escape($messages[$stage]) ?></p>
            <?php require APPPATH . 'views/shared/parcel_progress.php'; ?>
        </section>
    <?php endif; ?>
