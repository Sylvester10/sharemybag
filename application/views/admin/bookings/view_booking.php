<?php
$valueOrDefault = static function ($value, $default = 'N/A') {
    $value = trim((string) $value);
    return $value !== '' ? $value : $default;
};

$formatAddress = static function ($address, $locality = '', $postcode = '') use ($valueOrDefault) {
    $parts = array_filter(array_map('trim', array((string) $address, (string) $locality, (string) $postcode)));
    return $valueOrDefault(implode(', ', $parts));
};

$formatLocation = static function ($locality, $country) use ($valueOrDefault) {
    $parts = array_filter(array_map('trim', array((string) $locality, (string) $country)));
    return $valueOrDefault(implode(', ', $parts));
};

$formatDate = static function ($date) use ($valueOrDefault) {
    return trim((string) $date) !== '' ? x_date($date) : $valueOrDefault('');
};

$formatDateTime = static function ($date) use ($valueOrDefault) {
    return trim((string) $date) !== '' ? x_datetime_full($date) : $valueOrDefault('');
};

$items = json_decode($y->items);
$items = (is_array($items) || is_object($items)) ? $items : array();
$currencySymbol = currency_symbol_text($y->currency);
$paymentStatus = $this->booking_presenter->format_payment_status_badge($y->payment_status);
$paymentMethod = $this->booking_presenter->format_payment_method($y->payment_method, 'Offline');
$parcelGuarantee = (float) $y->insurance > 0
    ? $currencySymbol . number_format((float) $y->insurance, 2)
    : 'Not selected';
$moveLogs = array();
foreach (($booking_action_logs ?? array()) as $actionLog) {
    if (($actionLog->action ?? '') === Booking_action_log_model::ACTION_MOVE) {
        $moveLogs[] = $actionLog;
    }
}
?>

<div class="admin-page-actions shipping-record-actions">
    <a href="<?php echo base_url('admin_bookings'); ?>" data-traveller-back class="btn btn-default admin-back-btn">
        <i class="las la-arrow-left" aria-hidden="true"></i> Back to bookings
    </a>
</div>

<section class="smb-card">
    <div class="smb-bar"><div class="smb-bar-title"><h2>Summary</h2><span class="smb-mono"><?php echo html_escape($booking_reference); ?></span></div></div>
    <dl class="shipping-summary">
        <div><dt>Date Booked</dt><dd><?php echo $formatDateTime($y->date_added); ?></dd></div>
        <div><dt>Payment Status</dt><dd><?php echo $paymentStatus; ?></dd></div>
        <div><dt>Payment Method</dt><dd><?php echo $paymentMethod; ?></dd></div>
        <div><dt>Booking Status</dt><dd><?php echo admin_record_status_pill($valueOrDefault($y->status, 'Pending')); ?></dd></div>
        <div><dt>Delivery status</dt><dd><?php echo admin_record_status_pill(delivery_status_normalize($y->delivery_status)); ?></dd></div>
    </dl>
</section>

<section class="smb-card">
    <div class="smb-bar"><div class="smb-bar-title"><h2>Contacts</h2></div></div>
    <dl class="shipping-summary">
        <div>
            <dt>SMB user</dt>
            <dd><?php echo html_escape($valueOrDefault($y->user_fullname)); ?>
                <span class="smb-sub"><?php echo html_escape($valueOrDefault($y->user_email)); ?></span>
            </dd>
        </div>
        <div>
            <dt>Agent / sender</dt>
            <dd><?php echo html_escape($valueOrDefault($y->agent_name)); ?>
                <span class="smb-sub"><?php echo html_escape($valueOrDefault($y->agent_phone)); ?></span>
                <span class="smb-sub"><?php echo html_escape($valueOrDefault($y->agent_email)); ?></span>
                <span class="smb-sub"><?php echo nl2br(html_escape($formatAddress($y->agent_address, $y->agent_locality, $y->agent_postcode))); ?></span>
            </dd>
        </div>
        <div>
            <dt>Receiver</dt>
            <dd><?php echo html_escape($valueOrDefault($y->receiver_name)); ?>
                <span class="smb-sub"><?php echo html_escape($valueOrDefault($y->receiver_phone)); ?></span>
                <span class="smb-sub"><?php echo html_escape($valueOrDefault($y->receiver_email)); ?></span>
                <span class="smb-sub"><?php echo nl2br(html_escape($formatAddress($y->receiver_address, $y->receiver_locality, $y->receiver_postcode))); ?></span>
            </dd>
        </div>
    </dl>
</section>

<section class="smb-card">
    <div class="smb-bar"><div class="smb-bar-title"><h2>Route and traveller</h2></div></div>
    <dl class="shipping-summary is-three-deep">
        <div><dt>Traveller</dt><dd><?php echo html_escape($valueOrDefault($y->traveller_name)); ?></dd></div>
        <div><dt>Phone Number</dt><dd><?php echo html_escape($valueOrDefault($y->traveller_contact)); ?></dd></div>
        <div><dt>Email Address</dt><dd><?php echo html_escape($valueOrDefault($y->traveller_email)); ?></dd></div>
        <div><dt>Current Location</dt><dd><?php echo html_escape($valueOrDefault($y->traveller_current_state)); ?></dd></div>
        <div><dt>Departure Airport</dt><dd><?php echo html_escape($valueOrDefault($y->traveller_departure_state)); ?></dd></div>
        <div><dt>Destination</dt><dd><?php echo html_escape($formatLocation($y->traveller_arrival_state, $y->traveller_destination)); ?></dd></div>
        <div><dt>Arrival Airport</dt><dd><?php echo html_escape($valueOrDefault($y->traveller_arrival_airport)); ?></dd></div>
        <div><dt>Travel Date</dt><dd><?php echo $formatDate($y->traveller_departure_date); ?></dd></div>
        <div><dt>Arrival Date</dt><dd><?php echo $formatDate($y->traveller_arrival_date); ?></dd></div>
        <div><dt>Traveller Drop-off</dt><dd><?php echo nl2br(html_escape($valueOrDefault($y->traveller_drop_address1))); ?></dd></div>
        <div><dt>Drop-off Date</dt><dd><?php echo $formatDate($y->traveller_drop_date1); ?></dd></div>
    </dl>
</section>

<div class="booking-cost-row">
<section class="smb-card">
    <div class="smb-bar"><div class="smb-bar-title"><h2>Items</h2></div></div>
    <div class="smb-scroll">
        <table class="table smb-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Category</th>
                    <th>Size</th>
                    <th>Unit Price</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($items)) { ?>
                    <?php foreach ($items as $item) { ?>
                        <tr>
                            <td><?php echo html_escape($valueOrDefault(isset($item->item_name) ? $item->item_name : '')); ?></td>
                            <td><?php echo html_escape($valueOrDefault(isset($item->category) ? $item->category : '')); ?></td>
                            <td>
                                <?php echo html_escape(number_format((float) (isset($item->size) ? $item->size : 0), 2)); ?>
                                <?php echo html_escape(isset($item->unit) && trim((string) $item->unit) !== '' ? $item->unit : 'KG'); ?>
                            </td>
                            <td><?php echo html_escape($currencySymbol . number_format((float) (isset($item->unit_price) ? $item->unit_price : 0), 2)); ?></td>
                            <td><?php echo html_escape($currencySymbol . number_format((float) (isset($item->price) ? $item->price : 0), 2)); ?></td>
                        </tr>
                    <?php } ?>
                <?php } else { ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted">No parcel details were recorded for this booking.</td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<section class="smb-card">
    <div class="smb-bar"><div class="smb-bar-title"><h2>Payment breakdown</h2></div></div>
    <div class="smb-scroll">
        <table class="table smb-table">
            <tbody>
                <tr>
                    <td><b>Selected Bag Space</b></td>
                    <td><?php echo html_escape(number_format((float) $y->selected_space, 2)); ?> KG</td>
                </tr>
                <tr>
                    <td><b>Parcel Cost</b></td>
                    <td><?php echo html_escape($currencySymbol . number_format((float) $y->selected_price, 2)); ?></td>
                </tr>
                <tr>
                    <td><b>Service Charge</b></td>
                    <td><?php echo html_escape($currencySymbol . number_format((float) $y->service_charge, 2)); ?></td>
                </tr>
                <tr>
                    <td><b>VAT</b></td>
                    <td><?php echo html_escape($currencySymbol . number_format((float) $y->vat, 2)); ?></td>
                </tr>
                <tr>
                    <td><b>Parcel Guarantee</b></td>
                    <td><?php echo html_escape($parcelGuarantee); ?></td>
                </tr>
                <?php if ((float) ($y->royal_mail_fee ?? 0) > 0) { ?>
                    <tr>
                        <td><b>Royal Mail <?php echo html_escape(royal_mail_label($y)); ?></b></td>
                        <td><?php echo html_escape($currencySymbol . number_format((float) $y->royal_mail_fee, 2)); ?></td>
                    </tr>
                <?php } ?>
                <tr>
                    <td><b>Subtotal</b></td>
                    <td><?php echo html_escape($currencySymbol . number_format((float) $y->sub_total, 2)); ?></td>
                </tr>
                <tr>
                    <td><b>Traveller Commission</b></td>
                    <td><?php echo html_escape($currencySymbol . number_format(booking_stored_traveller_commission($y), 2)); ?></td>
                </tr>
                <tr>
                    <td><b>Total Amount</b></td>
                    <td><?php echo html_escape($currencySymbol . number_format((float) $y->total_amount, 2)); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
</div>

<?php if (payment_status_normalize($y->payment_status) === 'canceled') {
    $refundStatusKey = property_exists($y, 'refund_status') ? (string) $y->refund_status : '';
    $refundStatusLabels = array(
        'pending' => 'Pending Manual Refund',
        'refunded' => 'Refunded Manually',
        'not_required' => 'No Refund Required',
    );
    $refundStatusLabel = isset($refundStatusLabels[$refundStatusKey])
        ? $refundStatusLabels[$refundStatusKey]
        : $valueOrDefault($refundStatusKey);
?>
<section class="smb-card">
    <div class="smb-bar"><div class="smb-bar-title"><h2>Cancellation &amp; Refund Record</h2></div></div>
    <dl class="shipping-summary">
        <div><dt>Cancelled</dt><dd><?php echo $formatDateTime(property_exists($y, 'cancelled_at') ? $y->cancelled_at : ''); ?></dd></div>
        <div><dt>Reason</dt><dd><?php echo nl2br(html_escape($valueOrDefault(property_exists($y, 'cancellation_reason') ? $y->cancellation_reason : ''))); ?></dd></div>
        <div><dt>Refund Status</dt><dd><?php echo html_escape($refundStatusLabel); ?></dd></div>
        <div><dt>Refund Amount</dt><dd><?php echo html_escape($currencySymbol . number_format((float) (property_exists($y, 'refund_amount') ? $y->refund_amount : 0), 2)); ?></dd></div>
        <div><dt>Refund Reference</dt><dd><?php echo html_escape($valueOrDefault(property_exists($y, 'refund_reference') ? $y->refund_reference : '')); ?></dd></div>
        <div><dt>Processed By</dt><dd><?php echo property_exists($y, 'cancelled_by_admin_id') && (int) $y->cancelled_by_admin_id > 0 ? 'Admin #' . (int) $y->cancelled_by_admin_id : 'N/A'; ?></dd></div>
    </dl>
</section>
<?php } ?>

<?php if (!empty($moveLogs)) { ?>
<section class="smb-card">
    <div class="smb-bar"><div class="smb-bar-title"><h2>Parcel Move History</h2></div></div>
    <div class="smb-scroll">
        <table class="table smb-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>From Traveller</th>
                    <th>To Traveller</th>
                    <th>Reason</th>
                    <th>Processed By</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($moveLogs as $moveLog) {
                    $beforeMove = json_decode((string) $moveLog->before_snapshot);
                    $afterMove = json_decode((string) $moveLog->after_snapshot);
                    $fromName = isset($beforeMove->source_traveller->fullname)
                        ? $beforeMove->source_traveller->fullname
                        : 'Traveller #' . (int) $moveLog->from_traveller_id;
                    $toName = isset($afterMove->target_traveller->fullname)
                        ? $afterMove->target_traveller->fullname
                        : 'Traveller #' . (int) $moveLog->to_traveller_id;
                ?>
                    <tr>
                        <td><?php echo $formatDateTime($moveLog->date_added); ?></td>
                        <td><?php echo html_escape($fromName); ?></td>
                        <td><?php echo html_escape($toName); ?></td>
                        <td><?php echo nl2br(html_escape($valueOrDefault($moveLog->reason))); ?></td>
                        <td><?php echo 'Admin #' . (int) $moveLog->admin_id; ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</section>
<?php } ?>
