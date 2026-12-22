<?php
$is_arrival_profile = !empty($is_arrival_profile);
$is_support = get_instance()->get_admin_role() === 'customer_support';
$booking_details = isset($booking_details) && is_array($booking_details) ? $booking_details : array();
$traveller = $y;
if (!class_exists('Booking_presenter', false)) {
    require_once APPPATH . 'libraries/Booking_presenter.php';
}
$presenter = new Booking_presenter();
$value = function ($text) {
    $text = trim((string) $text);
    return $text === '' ? '<span class="smb-na">N/A</span>' : html_escape($text);
};
$date = function ($raw) {
    return trim((string) $raw) === '' ? '<span class="smb-na">N/A</span>' : html_escape(x_date($raw));
};
$route = implode(' → ', array_filter(array(trim((string) ($y->location ?? '')), trim((string) ($y->destination ?? '')))));
$summary = array_filter(array(
    $route,
    trim((string) ($y->travel_date ?? '')) !== '' ? 'Departs ' . x_date($y->travel_date) : '',
    trim((string) ($y->airline ?? '')),
));
$unwanted = array_filter(array_map('trim', explode(',', (string) ($y->unwanted_items ?? ''))));
?>
<input type="hidden" id="csrf_hash" value="<?php echo html_escape($this->security->get_csrf_hash()); ?>" />

<div class="smb-profile">
    <div class="smb-profile-head">
        <div class="smb-profile-bar">
            <a class="btn btn-default smb-back admin-back-btn" data-traveller-back href="<?php echo base_url($is_arrival_profile ? 'shipping/arrivals' : 'admin_travellers'); ?>"><i class="las la-arrow-left" aria-hidden="true"></i> <?php echo $is_arrival_profile ? 'Arrivals' : 'Travellers'; ?></a>
            <div class="smb-profile-btns admin-page-actions">
                <?php if ($is_arrival_profile): ?>
                    <button type="button" class="btn btn-default" data-toggle="modal" data-target="#travellerCollectionAddressModal"><i class="las la-map-marker" aria-hidden="true"></i> Edit Collection Address</button>
                <?php endif; ?>
                <?php if ($is_arrival_profile && !empty($is_super_admin)): ?>
                    <button type="button" class="btn btn-default open-traveller-payout" data-traveller-id="<?php echo (int) $y->id; ?>"><i class="las la-money-check" aria-hidden="true"></i> Traveller Payout</button>
                <?php endif; ?>
                <?php if (!$is_support): ?>
                    <a class="btn btn-default" href="<?php echo base_url('admin_travellers/update_traveller/' . $y->id); ?>"><i class="las la-pen" aria-hidden="true"></i> Edit Traveller</a>
                <?php endif; ?>
                <a class="btn btn-primary smb-dark" href="#" data-toggle="modal" data-target="#addTravellerBagSpaceModal"><i class="las la-plus" aria-hidden="true"></i> Add Bag Space</a>
                <a class="btn btn-danger smb-danger" href="#" data-toggle="modal" data-target="#removeTravellerBagSpaceModal"><i class="las la-minus" aria-hidden="true"></i> Remove Bag Space</a>
            </div>
        </div>
        <div class="smb-profile-title">
            <h2>
                <?php echo html_escape($y->fullname); ?>
                <?php if ((float) $y->available_space > 0): ?>
                    <span class="smb-pill smb-pill-ok">Available</span>
                <?php else: ?>
                    <span class="smb-pill smb-pill-bad">Unavailable</span>
                <?php endif; ?>
            </h2>
            <?php if ($summary): ?>
                <div class="smb-profile-sub"><?php echo html_escape(implode(' · ', $summary)); ?></div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($is_arrival_profile): ?>
        <div class="smb-profile-strip">
            <i class="las la-map-marker" aria-hidden="true"></i>
            <div><b>Collection address</b><?php echo $value($y->additional_info); ?></div>
        </div>
    <?php endif; ?>

    <?php echo smb_bag_space($y->original_bag_space, $y->used_space, $y->available_space); ?>

    <div class="smb-profile-cards">
        <section class="smb-info">
            <h3><i class="las la-user" aria-hidden="true"></i> Traveller</h3>
            <dl>
                <dt>Full name</dt><dd><?php echo $value($y->fullname); ?></dd>
                <dt>Phone</dt><dd><?php echo $value($y->phone); ?></dd>
                <dt>Email</dt><dd><?php echo $value($y->email); ?></dd>
                <dt>Residential country</dt><dd><?php echo $value($y->location); ?></dd>
                <dt>City of residence</dt><dd><?php echo $value($y->current_state); ?></dd>
                <dt>Residential address</dt><dd><?php echo $value($y->address); ?></dd>
                <dt>1st drop-off</dt><dd><?php echo $date($y->drop_date1); ?><span class="smb-sub"><?php echo $value($y->drop_address1); ?></span></dd>
                <dt>2nd drop-off</dt><dd><?php echo $date($y->drop_date2); ?><?php if (trim((string) $y->drop_address2) !== ''): ?><span class="smb-sub"><?php echo html_escape($y->drop_address2); ?></span><?php endif; ?></dd>
            </dl>
        </section>
        <section class="smb-info">
            <h3><i class="las la-plane" aria-hidden="true"></i> Trip</h3>
            <dl>
                <dt>Destination</dt><dd><?php echo $value(implode(', ', array_filter(array_map('trim', array((string) ($y->destination_area ?? ''), (string) ($y->arrival_state ?? ''), (string) ($y->destination ?? '')))))); ?></dd>
                <dt>Departure airport</dt><dd><?php echo $value($y->departure_state); ?></dd>
                <dt>Arrival airport</dt><dd><?php echo $value($y->arrival_airport ?? ''); ?></dd>
                <dt>Airline</dt><dd><?php echo $value($y->airline); ?></dd>
                <dt>Travel date</dt><dd><?php echo $date($y->travel_date); ?></dd>
                <dt>Arrival date</dt><dd><?php echo $date($y->arrival_date); ?></dd>
                <dt>Unwanted items</dt><dd><?php if ($unwanted): ?><span class="smb-chips"><?php foreach ($unwanted as $item): ?><span class="smb-chip"><?php echo html_escape($item); ?></span><?php endforeach; ?></span><?php else: ?><span class="smb-na">None</span><?php endif; ?></dd>
                <dt>Additional information</dt><dd><?php echo trim((string) $y->additional_info) === '' ? '<span class="smb-na">N/A</span>' : nl2br(html_escape($y->additional_info)); ?></dd>
            </dl>
        </section>
    </div>

    <?php
    $handovers_ready = isset($handovers);
    $labels = array('Actions', 'Booking reference', 'Help', 'SMB user', 'Agent', 'Receiver', 'Items', 'Amount', 'Traveller payout', 'Payment method', 'Payment status');
    if ($handovers_ready) array_splice($labels, 1, 0, 'Parcel photo');
    ?>
    <span id="parcels"></span>
    <div class="smb-card smb-booting">
        <table id="traveller_bookings_table" class="table smb-table" style="width:100%">
            <thead>
                <tr>
                    <?php foreach ($labels as $label): ?>
                        <th<?php echo in_array($label, array('Amount', 'Traveller payout'), true) ? ' class="smb-num"' : ''; ?>><?php echo $label; ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($booking_details as $booking): ?>
                    <?php
                    $id = (int) $booking->id;
                    $reference = html_escape($booking->tracking_id ?: '#' . $id);
                    $completed = payment_status_normalize($booking->payment_status) === 'completed';
                    $has_shipping = !empty($booking->shipping_record_id);
                    $needs_shipping = $is_arrival_profile && $completed && !$has_shipping;

                    $menu = smb_action('View Booking', '<i class="las la-eye" style="color: green"></i>', 'href="' . base_url('admin_bookings/view_booking/' . $id) . '"');
                    if ($is_arrival_profile && $completed) {
                        $menu .= smb_action($has_shipping ? 'Edit Shipping' : 'Book Shipping', '<i class="las la-truck"></i>',
                            'data-booking-id="' . $id . '" data-dismiss="modal"', $has_shipping ? '' : 'No shipping record yet', false,
                            $has_shipping ? 'open-edit-shipping' : 'open-create-shipping');
                    }
                    $menu .= smb_action('Add Parcel', '<i class="las la-plus"></i>', 'href="#" onclick="openAddParcelModal(' . $id . ')" data-dismiss="modal"');
                    if (!empty($is_super_admin)) {
                        $menu .= smb_action_group('Super admin');
                        if (!$has_shipping) {
                            $menu .= smb_action('Move Parcel', '<i class="las la-exchange-alt"></i>',
                                'data-booking-id="' . $id . '" data-booking-reference="' . html_escape($booking->tracking_id) . '"', 'To another traveller on this route', false, 'open-move-parcel');
                        }
                        $menu .= smb_action('Remove Parcel', '<i class="las la-minus"></i>',
                            'href="#" onclick="openRemoveParcelModal(' . $id . ', \'' . htmlspecialchars(addslashes($booking->items), ENT_QUOTES, 'UTF-8') . '\')" data-dismiss="modal"', '', true);
                        $menu .= smb_action('Cancel Parcel', '<i class="las la-times"></i>',
                            'data-booking-id="' . $id . '" data-booking-reference="' . html_escape($booking->tracking_id) . '" data-refund-amount="' . html_escape(number_format((float) $booking->total_amount, 2, '.', '')) . '" data-currency="' . html_escape(strtoupper((string) $booking->currency)) . '"',
                            '', true, 'open-cancel-parcel');
                    }

                    $metrics = $presenter->collect_item_metrics($booking->items);
                    $count = count((array) $metrics['items']);
                    $contact = function ($name, $details) {
                        $html = '<div class="smb-who"><b>' . html_escape($name ?: '—') . '</b>';
                        foreach ($details as $detail) {
                            $html .= '<span class="smb-sub">' . html_escape(trim((string) $detail) !== '' ? $detail : '—') . '</span>';
                        }
                        return $html . '</div>';
                    };
                    $agent_address = implode(', ', array_filter(array($booking->agent_address, $booking->agent_locality ?? null, $booking->agent_postcode ?? null)));
                    $receiver_address = implode(', ', array_filter(array($booking->receiver_address, $booking->receiver_locality ?? null, $booking->receiver_postcode ?? null)));
                    $sender_lines = array($booking->user_email);
                    if (strtolower((string) $booking->payment_method) === 'offline') {
                        $sender_lines[] = 'Offline booking';
                    }
                    ?>
                    <tr>
                        <td class="table-pin-0">
                            <button type="button" class="btn <?php echo $needs_shipping ? 'btn-danger' : ($is_arrival_profile ? 'btn-primary' : 'btn-default'); ?> btn-sm modal-toggle-btn clickable" data-toggle="modal" data-target="#options<?php echo $id; ?>" aria-label="<?php echo $needs_shipping ? 'Booking actions — shipping not booked' : 'Booking actions'; ?>" title="<?php echo $needs_shipping ? 'Shipping not booked' : 'Actions'; ?>"><i class="las la-ellipsis-v" aria-hidden="true"></i></button>
                            <div class="modal fade smb-modal smb-modal-sm" id="options<?php echo $id; ?>" tabindex="-1" role="dialog" aria-labelledby="options_title_<?php echo $id; ?>">
                                <div class="modal-dialog"><div class="modal-content">
                                    <?php echo smb_modal_header($reference, html_escape(trim(($booking->user_fullname ?? '') . ' · ' . x_date($booking->date_added), ' ·')), 'options_title_' . $id); ?>
                                    <div class="modal-body"><div class="smb-acts-list"><?php echo $menu; ?></div></div>
                                </div></div>
                            </div>
                        </td>
                        <?php if ($handovers_ready): $handover = $handovers[$id] ?? null; ?>
                            <td class="table-pin-1">
                                <?php if ($handover && $handover->received_at): ?>
                                    <?php $photo = $is_support ? '' : smb_protected_file('parcel_photos', $handover->photo); ?>
                                    <?php if ($photo !== ''): ?>
                                        <a class="smb-parcel-photo" href="<?php echo html_escape($photo); ?>" target="_blank" rel="noopener" title="Open photo"><img src="<?php echo html_escape($photo); ?>" alt="Parcel <?php echo $reference; ?>" loading="lazy"></a>
                                    <?php else: ?>
                                        <span class="smb-pill smb-pill-ok">Received</span>
                                    <?php endif; ?>
                                    <span class="smb-sub"><?php echo date('jS M, g:i A', strtotime($handover->received_at)); ?></span>
                                <?php elseif ($handover && !(int) $handover->photo_required): ?>
                                    <span class="smb-na">Not needed</span>
                                <?php elseif ($completed && $handover && $handover->token && !$has_shipping): ?>
                                    <button type="button" class="btn btn-default btn-sm clipboard_copy smb-copy-link" data-clipboard-text="<?php echo base_url('parcel-photo/' . $handover->token); ?>"><i class="las la-link" aria-hidden="true"></i> <span>Copy link</span></button>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td class="table-pin-<?php echo $handovers_ready ? 2 : 1; ?>"><a class="smb-mono" href="<?php echo base_url('admin_bookings/view_booking/' . $id); ?>"><?php echo $reference; ?></a><?php if ($needs_shipping): ?> <span class="smb-pill smb-pill-warn">Needs shipping</span><?php endif; ?><span class="smb-sub"><?php echo date('jS M, Y g:i A', strtotime($booking->date_added)); ?></span></td>
                        <td><?php echo html_escape(($booking->need_help ?? '') ?: '—'); ?></td>
                        <td><?php echo $contact($booking->user_fullname, $sender_lines); ?></td>
                        <td><?php echo $contact($booking->agent_name, array($booking->agent_phone, $booking->agent_email, $agent_address)); ?></td>
                        <td><?php echo $contact($booking->receiver_name, array($booking->receiver_phone, $booking->receiver_email, $receiver_address)); ?></td>
                        <td><?php echo $count . ($count === 1 ? ' item' : ' items'); ?><span class="smb-sub"><?php echo $presenter->format_item_size($metrics, $booking->selected_space ?? null); ?></span><?php if (royal_mail_label($booking) !== ''): ?><span class="smb-pill smb-pill-warn">Royal Mail <?php echo royal_mail_label($booking); ?></span><?php endif; ?></td>
                        <td class="smb-num"><?php echo $presenter->format_money($booking->currency, $booking->total_amount); ?></td>
                        <td class="smb-num"><?php echo $presenter->format_commission($booking->currency, $booking->payment_status, booking_stored_traveller_commission($booking)); ?></td>
                        <td><?php echo $presenter->format_payment_method(strtolower($booking->payment_method ?? ''), html_escape(ucfirst($booking->payment_method ?: 'offline'))); ?></td>
                        <td><?php echo $presenter->format_payment_status_badge($booking->payment_status); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$bag_options = '<option value="">Select</option>';
foreach (kilogram() as $space) {
    $bag_options .= '<option value="' . (int) $space . '">' . (int) $space . ' KG</option>';
}
$bag_space = smb_bag_space($y->original_bag_space, $y->used_space, $y->available_space);
foreach (array('add' => 'Add', 'remove' => 'Remove') as $kind => $verb):
    $modal_id = $kind . 'TravellerBagSpaceModal';
    $field_id = $kind . 'TravellerBagSpace';
?>
<div class="modal fade admin-form-modal smb-modal smb-modal-sm" id="<?php echo $modal_id; ?>" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="<?php echo $modal_id; ?>Title">
    <div class="modal-dialog">
        <div class="modal-content">
            <?php echo smb_modal_header($verb . ' bag space', html_escape($y->fullname), $modal_id . 'Title'); ?>
            <?php echo form_open_multipart('admin_travellers/' . $kind . '_traveller_bag_space/' . $y->id, 'class="admin-form-modal__form"'); ?>
            <div class="modal-body">
                <?php echo $bag_space; ?>
                <div class="form-group">
                    <label class="form-control-label" for="<?php echo $field_id; ?>">Bag space to <?php echo $kind; ?></label>
                    <select class="form-control smb-bag-change" name="selected_space" id="<?php echo $field_id; ?>" data-original="<?php echo (float) $y->original_bag_space; ?>" data-direction="<?php echo $kind === 'add' ? '1' : '-1'; ?>" required>
                        <?php echo $bag_options; ?>
                    </select>
                </div>
                <div class="smb-result"><span>Original after this change</span><b data-bag-result></b></div>
                <small class="admin-form-modal__note">Selected space will be <?php echo $kind === 'add' ? 'added to' : 'removed from'; ?> the traveller’s original and available bag space.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary smb-dark"><?php echo $verb; ?> bag space</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php $this->load->view('admin/bookings/modal/add_remove_parcel'); ?>
<?php if (!empty($is_super_admin)) $this->load->view('admin/bookings/modal/cancel_parcel'); ?>
<?php if (!empty($is_super_admin)) $this->load->view('admin/bookings/modal/move_parcel'); ?>
<?php if ($is_arrival_profile) {
    $this->load->view('admin/shipping/modal/manage_shipping', array(
        'staff_options' => $staff_options,
        'courier_options' => $courier_options,
        'current_admin_id' => $current_admin_id,
        'lock_staff_selection' => $lock_staff_selection,
        'prefill_shipping_only' => true,
    ));
} ?>
