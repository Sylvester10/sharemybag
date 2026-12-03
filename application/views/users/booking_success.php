<?php
defined('BASEPATH') or exit('No direct script access allowed');
$support_url = $booking ? booking_support_whatsapp_url($booking) : '';
if ($booking) {
    $reference = trim((string) $booking->tracking_id) ?: 'Booking #' . (int) $booking->id;
    $destination = trim((string) $booking->traveller_arrival_state) ?: $booking->traveller_destination;
    $receipt = implode(' · ', array_filter([
        $reference,
        $booking->traveller_current_state && $destination ? $booking->traveller_current_state . ' → ' . $destination : '',
        currency_symbol_text($booking->currency) . number_format((float) $booking->total_amount, 2) . ' paid',
    ]));
    $dates = array_filter([strtotime((string) $booking->traveller_drop_date1), strtotime((string) $booking->traveller_drop_date2)]);
    $dropoff = $dates ? date('D j M', max($dates)) : '';
    $traveller = trim((string) $booking->traveller_name);
    $sender = trim($user_details->firstname . ' ' . $user_details->lastname);
}
?>
<section class="book-confirmation">
    <?php if ($booking): ?>
        <div class="book-confirmation-heading">
            <?php $this->load->view('users/partials/sender_illustration', ['illustration' => 'confirmed']); ?>
            <h1>Booking confirmed</h1>
            <p class="book-meta"><?= html_escape($receipt) ?></p>
        </div>
        <section class="sender-card book-confirmation-steps" aria-labelledby="book-instructions">
            <h2 id="book-instructions">What to do next</h2>
            <ol>
                <li>
                    <strong>Drop off<?= $traveller ? ' with ' . html_escape($traveller) : '' ?><?= $dropoff ? ' by ' . html_escape($dropoff) : '' ?></strong>
                    <p>Find the drop-off address in your confirmation email or in Bookings.</p>
                </li>
                <li>
                    <strong>Posting it instead?</strong>
                    <p>Label it <strong><?= html_escape(($traveller ?: 'Traveller name') . ' + SMB[' . $sender . ']') ?></strong> and include a return address.</p>
                </li>
                <li>
                    <strong>Using Royal Mail or Evri?</strong>
                    <p>Send us the tracking number.</p>
                </li>
            </ol>
        </section>
        <p class="book-note book-warning">There’s no refund or transfer to another traveller if you miss the drop-off.</p>
    <?php else: ?>
        <div class="book-confirmation-heading"><h1>Booking details unavailable</h1><p>Open Bookings to check your parcel and payment status.</p></div>
    <?php endif; ?>
    <div class="book-confirmation-actions">
        <a class="sender-button" href="<?= base_url($booking ? 'history?booking=' . (int) $booking->id : 'history') ?>"><?= $booking ? 'View booking' : 'View bookings' ?></a>
        <?php if ($support_url !== ''): ?>
            <a class="sender-button book-confirmation-help" href="<?= html_escape($support_url) ?>" target="_blank" rel="noopener noreferrer">
                <i class="ti ti-brand-whatsapp" aria-hidden="true"></i>Need help with this parcel?
            </a>
        <?php endif; ?>
    </div>
</section>
