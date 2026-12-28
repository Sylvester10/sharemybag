<?php
$bookingId = (int) $record->booking_id;
$summary = array(
    'Staff' => $record->staff_name ?: 'Not Assigned',
    'Courier' => $record->courier ?: 'Not Assigned',
    'Carrier tracking ID' => $record->carrier_tracking_id,
    'Pickup country' => $record->pickup_country ?: 'Nigeria',
    'Added' => x_datetime_full($record->date_added),
    'Last updated' => $record->date_updated ? x_datetime_full($record->date_updated) : '—',
);
$contacts = array(
    'User' => array($record->user_fullname ?: 'N/A', $record->user_phone, $record->user_email),
    'Traveller' => array($record->traveller_name ?: 'N/A', $record->traveller_contact, $record->traveller_email),
);
?>

<input type="hidden" id="csrf_hash" value="<?php echo html_escape($this->security->get_csrf_hash()); ?>" />

<div class="admin-page-actions shipping-record-actions">
    <a href="<?php echo base_url('shipping'); ?>" class="btn btn-default admin-back-btn">
        <i class="las la-arrow-left" aria-hidden="true"></i> Back to Shipping
    </a>
    <button type="button" class="btn btn-default open-edit-shipping" data-booking-id="<?php echo $bookingId; ?>"><i class="las la-pen" aria-hidden="true"></i> Edit shipping</button>
    <?php if (empty($delivered_at)): ?>
    <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#delete<?php echo $bookingId; ?>"><i class="las la-trash" aria-hidden="true"></i> Delete shipping</button>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/delivery.php'; ?>

<div class="smb-card shipping-detail">
    <div class="smb-bar">
        <div class="smb-bar-title">
            <h2>Summary</h2>
            <span class="smb-mono"><?php echo html_escape($record->booking_tracking_id); ?></span>
            <?php echo admin_record_status_pill(shipping_status_label($record->status, !empty($delivered_at))); ?>
        </div>
    </div>
    <dl class="shipping-summary">
        <?php foreach ($summary as $label => $value): ?>
            <div>
                <dt><?php echo html_escape($label); ?></dt>
                <dd><?php echo html_escape($value); ?>
                    <?php if ($label === 'Staff' && !empty($record->staff_role)): ?>
                        <span class="smb-sub"><?php echo html_escape(ucwords(str_replace('_', ' ', $record->staff_role))); ?></span>
                    <?php endif; ?>
                </dd>
            </div>
        <?php endforeach; ?>
    </dl>
</div>

<div class="smb-card shipping-detail">
    <div class="smb-bar">
        <div class="smb-bar-title"><h2>Updates</h2></div>
        <div class="smb-bar-tools">
            <?php if (empty($delivered_at)): ?>
            <button type="button" class="btn btn-primary smb-dark open-status-shipping" data-booking-id="<?php echo $bookingId; ?>"><i class="las la-plus" aria-hidden="true"></i> Update status</button>
            <?php endif; ?>
        </div>
    </div>
    <div class="smb-scroll">
        <table class="table smb-table">
            <thead>
                <tr>
                    <th scope="col">Date</th>
                    <th scope="col">Update</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($history ?: array() as $item): ?>
                    <tr>
                        <td><?php echo x_datetime_full($item->date_added); ?></td>
                        <td class="shipping-wrap">
                            <b><?php echo html_escape($item->heading); ?></b>
                            <?php if (!empty($item->body)): ?>
                                <span class="smb-sub"><?php echo nl2br(html_escape($item->body)); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo admin_record_status_pill(shipping_status_label($item->delivery_status, !empty($delivered_at) && $item->heading === 'Delivered')); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($history)): ?>
                    <tr><td colspan="3" class="text-center">No shipping updates yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="smb-card">
    <div class="smb-bar">
        <div class="smb-bar-title"><h2>Contacts</h2></div>
    </div>
    <dl class="shipping-summary">
        <?php foreach ($contacts as $label => $person): ?>
            <div>
                <dt><?php echo html_escape($label); ?></dt>
                <dd><?php echo html_escape($person[0]); ?>
                    <?php foreach (array_filter(array_slice($person, 1)) as $contact): ?>
                        <span class="smb-sub"><?php echo html_escape($contact); ?></span>
                    <?php endforeach; ?>
                </dd>
            </div>
        <?php endforeach; ?>
        <div>
            <dt>Pickup address</dt>
            <dd><?php echo nl2br(html_escape($record->pickup_address)); ?></dd>
        </div>
        <div>
            <dt>Drop-off address</dt>
            <dd><?php echo nl2br(html_escape($record->dropoff_address)); ?></dd>
        </div>
    </dl>
</div>

<?php echo $delete_modal; ?>
<?php $this->load->view('admin/shipping/modal/manage_shipping', array(
    'staff_options' => $staff_options,
    'courier_options' => $courier_options,
)); ?>
