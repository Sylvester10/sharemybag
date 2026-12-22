<?php
$is_arrival_profile = !empty($is_arrival_profile);
$handovers_ready = isset($handovers);
?>
<div class="new-item admin-page-actions">
    <?php if (get_instance()->get_admin_role() !== 'customer_support'): ?>
    <a class="btn btn-default btn-sm button-adjust"
        href="<?php echo base_url('admin_travellers/update_traveller/' . $y->id); ?>"><i class="las la-pen"></i> Edit
        Traveller</a>
    <?php endif; ?>
    <?php if ($is_arrival_profile): ?>
    <button type="button" class="btn btn-default btn-sm button-adjust" data-toggle="modal" data-target="#travellerCollectionAddressModal"><i class="las la-map-marker"></i> Edit Collection Address</button>
    <?php endif; ?>
    <a class="btn btn-primary btn-sm button-adjust" href="#" data-toggle="modal" data-target="#addTravellerBagSpaceModal"><i class="las la-plus"></i> Add Bag Space</a>
    <a class="btn btn-danger btn-sm button-adjust" href="#" data-toggle="modal" data-target="#removeTravellerBagSpaceModal"><i class="las la-minus"></i> Remove Bag Space</a>
    <?php if ($is_arrival_profile && !empty($is_super_admin)): ?>
    <button type="button" class="btn btn-primary btn-sm button-adjust open-traveller-payout" data-traveller-id="<?php echo (int) $y->id; ?>"><i class="las la-money-check"></i> Traveller Payout</button>
    <?php endif; ?>
    <a class="btn btn-default btn-sm button-adjust admin-back-btn" data-traveller-back href="<?php echo base_url($is_arrival_profile ? 'shipping/arrivals' : 'admin_travellers'); ?>"><i
            class="las la-arrow-left"></i> Back</a>
</div>

<input type="hidden" id="csrf_hash" value="<?php echo html_escape($this->security->get_csrf_hash()); ?>" />


<p class="admin-status-line"><b>Status:</b>
    <?php

    if ($y->available_space > 0) {
        echo smb_badge('Available', 'badge-success');
    } else {
        echo smb_badge('Unavailable', 'badge-danger');
    }

    ?>
</p>

<div class="admin-summary-chip">
    <i class="las la-briefcase"></i>
    <span><strong>Original:</strong> <?php echo (float) $y->original_bag_space; ?> KG</span>
    <span><strong>Used:</strong> <?php echo (float) $y->used_space; ?> KG</span>
    <span><strong>Available:</strong> <?php echo (float) $y->available_space; ?> KG</span>
</div>

<div class="row">

    <div class="col-lg-6 col-md-6 col-sm-12 col-xs-12 profile_details admin-detail-card">
        <div class="well profile_view">

            <div class="col-xs-12 bottom tw-flex tw-items-center tw-mt-[-10px]">
                <div class="tw-ml-4">
                    <p class="tw-text-[20px] tw-font-bold"><i class="las la-suitcase-rolling"></i> Traveller Information</p>
                </div>
            </div>

            <div class="col-xs-12 tw-mt-8">

                <p><b>Full Name:</b> <?= $y->fullname; ?></p>
                <p><b>Phone Number:</b> <?= $y->phone; ?></p>
                <p><b>Email Address:</b> <?= $y->email; ?></p>
                <p><b>Residential Country:</b> <?= $y->location; ?></p>
                <p><b>Residential State:</b> <?= $y->current_state; ?></p>
                <p><b>Residential Address:</b> <?= $y->address; ?></p>
                <p><b>1st Drop Off Date:</b> <?= x_date($y->drop_date1); ?></p>
                <p><b>1st Drop Off Address:</b> <?= $y->drop_address1; ?></p>
                <p><b>2nd Drop Off Date:</b> <?= ($y->drop_date2 == "") ? "N/A" : x_date($y->drop_date2); ?></p>
                <p><b>2nd Drop Off Address:</b> <?= ($y->drop_address2 == "") ? "N/A" : $y->drop_address2; ?></p>

            </div>

        </div>
    </div>

    <div class="col-lg-6 col-md-6 col-sm-12 col-xs-12 profile_details admin-detail-card">
        <div class="well profile_view">

            <div class="col-xs-12 bottom tw-flex tw-items-center tw-mt-[-10px]">
                <div class="tw-ml-4">
                    <p class="tw-text-[20px] tw-font-bold"><i class="las la-plane"></i> Travel Information</p>
                </div>
            </div>

            <div class="col-xs-12 tw-mt-8">

                <p><b>Original Bag Space:</b> <?= $y->original_bag_space; ?> KG </p>
                <p><b>Used Bag Space:</b> <?= $y->used_space; ?> KG </p>
                <p><b>Available Bag Space:</b> <?= $y->available_space; ?> KG </p>
                <p><b>Destination:</b> <?= $y->destination; ?></p>
                <p><b>Departure Airport:</b> <?= $y->departure_state; ?></p>
                <p><b>Airline:</b> <?= $y->airline; ?></p>
                <p><b>Travel Date:</b> <?= x_date($y->travel_date); ?></p>
                <p><b>Arrival Date:</b> <?= ($y->arrival_date == "") ? "N/A" : x_date($y->arrival_date); ?></p>
                <p><b>Unwanted Items:</b> <?= $y->unwanted_items; ?></p>
                <p><b>Additional Information:</b> <?= trim((string) $y->additional_info) === '' ? 'N/A' : nl2br(html_escape($y->additional_info)); ?></p>

            </div>
        </div>
    </div>

</div>

<h3 class="text-bold"><i class="las la-shopping-bag f-s-30"></i> Booking Information</h3>

<?php

?>

<?php
$traveller = $y;
//select options bulk actions
$options_array = array(
    //'value' => 'Caption'
);
if (get_instance()->get_admin_role() !== 'customer_support') echo modal_bulk_actions('admin_bookings/bulk_actions_booking', $options_array); ?>

<div class="table-scroll admin-inline-table">

    <table id="table" class="table table-bordered table-hover cell-text-middle" style="text-align: left">

        <thead>
            <tr>
                <th class="w-15-p"> <?php if (get_instance()->get_admin_role() !== 'customer_support'): ?><input type="checkbox" class="radio-box select_all" /><?php endif; ?> </th>
                <th> Actions </th>
                <?php if ($handovers_ready): ?><th class="min-w-150">Parcel Photo</th><?php endif; ?>
                <th class="min-w-300">SMB User Details</th>
                <th class="min-w-300">Agent Details</th>
                <th class="min-w-300">Receiver Details</th>
                <th class="min-w-300">Item Details</th>
                <th class="min-w-150">Traveller Payout</th>
                <th class="min-w-150">Payment Method</th>
                <th class="min-w-150">Payment Status</th>
                <th class="min-w-150">Date</th>
            </tr>
        </thead>

        <tbody>
            <?php if (!empty($booking_details)) { ?>
                <?php foreach ($booking_details as $booking) { ?>
					<?php
                    $shipping_booking_action = '';
                    $needs_shipping = false;
                    if ($is_arrival_profile && payment_status_normalize($booking->payment_status) === 'completed') {
                        $has_shipping = !empty($booking->shipping_record_id);
                        $needs_shipping = !$has_shipping;
                        $shipping_booking_action = '<p><button type="button" class="btn btn-primary btn-sm btn-block action-btn '
                            . ($has_shipping ? 'open-edit-shipping' : 'open-create-shipping')
                            . '" data-booking-id="' . (int) $booking->id . '" data-dismiss="modal"><i class="las la-truck"></i> &nbsp; '
                            . ($has_shipping ? 'Edit Shipping' : 'Book Shipping') . '</button></p>';
                    }
					$sensitive_booking_actions = '';
					if (!empty($is_super_admin)) {
						$move_booking_action = empty($booking->shipping_record_id)
							? '<p><button type="button" class="btn btn-primary btn-sm btn-block action-btn clickable open-move-parcel" data-booking-id="' . (int) $booking->id . '" data-booking-reference="' . html_escape($booking->tracking_id) . '"><i class="las la-exchange-alt"></i> &nbsp; Move Parcel</button></p>'
							: '';
						$sensitive_booking_actions = '<p><a type="button" href="#" class="btn btn-danger btn-sm btn-block action-btn clickable" onclick="openRemoveParcelModal(' . $booking->id . ', \'' . htmlspecialchars(addslashes($booking->items), ENT_QUOTES, 'UTF-8') . '\')" data-dismiss="modal"> <i class="las la-minus"></i> &nbsp; Remove Parcel </a></p>
							<p><button type="button" class="btn btn-danger btn-sm btn-block action-btn clickable open-cancel-parcel" data-booking-id="' . (int) $booking->id . '" data-booking-reference="' . html_escape($booking->tracking_id) . '" data-refund-amount="' . html_escape(number_format((float) $booking->total_amount, 2, '.', '')) . '" data-currency="' . html_escape(strtoupper((string) $booking->currency)) . '"><i class="las la-times"></i> &nbsp; Cancel Parcel</button></p>
							' . $move_booking_action;
					}
					?>

                    <tr>
                        <td> <?php if (get_instance()->get_admin_role() !== 'customer_support') echo checkbox_bulk_action($booking->id); ?></td>

                        <?php echo '<td> <div class="text-center"><a type="button" href="#" class="btn ' . ($needs_shipping ? 'btn-danger' : 'btn-primary') . ' btn-sm modal-toggle-btn clickable" data-toggle="modal" data-target="#options' . $booking->id . '" title="' . ($needs_shipping ? 'Options — shipping not booked' : 'Options') . '"> <i class="las la-bars"></i> </a></div>';

                        echo '<div class="modal fade" id="options' . $booking->id . '" role="dialog">
							<div class="modal-dialog">
								<div class="modal-content modal-width">
									<div class="modal-header">
										<div class="pull-right">
											<button class="btn btn-danger btn-sm modal_close_btn" data-dismiss="modal" aria-label="Close" title="Close">&times;</button>
										</div>
										<h4 class="modal-title">Actions:' . $booking->tracking_id . '</h4>
									</div><!--/.modal-header-->
									<div class="modal-body">

										<p><a type="button" href="' . base_url('admin_bookings/view_booking/' . $booking->id) . '" class="btn btn-default btn-sm btn-block action-btn clickable"> <i class="las la-eye" style="color: green"></i> &nbsp; View Booking </a></p>

										' . $shipping_booking_action . '

										<p><a type="button" href="#" class="btn btn-primary btn-sm btn-block action-btn clickable" onclick="openAddParcelModal(' . $booking->id . ')" data-dismiss="modal"> <i class="las la-plus"></i> &nbsp; Add Parcel </a></p>

										' . $sensitive_booking_actions . '

									</div>
								</div>
							</div>
						</div>

						</td>'


                        ?>
                        <?php if ($handovers_ready): $handover = $handovers[(int) $booking->id] ?? null; ?>
                            <td>
                                <?php if ($handover && $handover->received_at): ?>
                                    <?php $photo = get_instance()->get_admin_role() === 'customer_support' ? '' : smb_protected_file('parcel_photos', $handover->photo); ?>
                                    <?php if ($photo !== ''): ?>
                                        <a class="admin-parcel-photo" href="<?php echo html_escape($photo); ?>" target="_blank" rel="noopener" title="Open photo"><img src="<?php echo html_escape($photo); ?>" alt="Parcel <?php echo html_escape($booking->tracking_id); ?>" loading="lazy"></a>
                                    <?php else: ?>
                                        <?php echo smb_badge('Received', 'badge-success'); ?>
                                    <?php endif; ?>
                                    <br><small class="text-muted"><?php echo date('jS M, Y g:i A', strtotime($handover->received_at)); ?></small>
                                <?php elseif ($handover && !(int) $handover->photo_required): ?>
                                    Not needed
                                <?php elseif ($handover && $handover->token): ?>
                                    <button type="button" class="btn btn-default btn-sm clipboard_copy admin-copy-link" data-clipboard-text="<?php echo base_url('parcel-photo/' . $handover->token); ?>"><i class="las la-link" aria-hidden="true"></i> <span>Copy link</span></button>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>

                        <?php

                        $user_details = $booking->payment_method == 'offline'
                            ? '<i class="las la-user"></i> ' . $booking->user_fullname . '<br />
							<i class="las la-at"></i> ' . $booking->user_email . ' <br /> <i class="las la-exclamation-circle"></i> This is an offline booking'
                            : '<i class="las la-user"></i> ' . $booking->user_fullname . '<br />
							<i class="las la-at"></i> ' . $booking->user_email;

                        $agent_details = '<i class="las la-user"></i> ' . $booking->agent_name . '<br />
							<i class="las la-phone"></i> ' . $booking->agent_phone . '<br />
							<i class="las la-at"></i> ' . $booking->agent_email . '<br />
							<i class="las la-map-marker-alt"></i> ' . $booking->agent_address;

                        // receiver details
                        $receiver_details = '<i class="las la-user"></i> ' . $booking->receiver_name . ' <br />
								<i class="las la-phone"></i> ' . $booking->receiver_phone . ' <br />
								<i class="las la-at"></i> ' . $booking->receiver_email . ' <br />
								<i class="las la-map-marker-alt"></i> ' . $booking->receiver_address . ', ' . $booking->receiver_locality . ', ' . $booking->receiver_postcode . '';

                        // item details
                        $items = ''; // Initialize $items variable

                        $items .= '<table class="table text-nowrap fs-2">';
                        $items .= '<thead><tr><th>Item</th><th>Category</th><th>Size</th><th>Price</th></tr></thead>';
                        $items .= '<tbody>';

                        $decoded_items = json_decode($booking->items);

                        if (is_array($decoded_items) || is_object($decoded_items)) {
                            foreach ($decoded_items as $item) {
                                $items .= '<tr>';
                                $items .= '<td>' . $item->item_name . '</td>';
                                $items .= '<td>' . $item->category . '</td>';
                                $items .= '<td>' . $item->size . 'KG</td>';
                                $items .= '<td> ' . currency_symbol($booking->currency) . number_format($item->price, 2) . '</td>';
                                $items .= '</tr>';
                            }
                        } else {
                            $items .= '<tr><td colspan="4">No items found</td></tr>';
                        }

                        $items .= '</tbody>';
                        $items .= '</table>';
                        if (royal_mail_label($booking) !== '') {
                            $items .= smb_badge('Royal Mail ' . royal_mail_label($booking), 'badge-warning');
                        }

                        switch ($booking->payment_method) {
                            case 'stripe':
                                $payment_method = '<img src="' . base_url('assets/general/stripe.svg') . '" alt="Stripe" width="40" height="20">';
                                break;
                            case 'paystack':
                                $payment_method = '<img src="' . base_url('assets/general/paystack.svg') . '" alt="Paystack" width="80" height="20">';
                                break;
                            default:
                                $payment_method = 'Offline';
                                break;
                        }

                        // payment status
                        $payment_status = (payment_status_normalize($booking->payment_status) == 'completed') ? '<span class="badge badge-success"><b>Paid</span>' : '<span class="badge badge-danger"><b>Canceled</b></span>';

                        // delivery status
                        $delivery_status = delivery_status_badge($booking->delivery_status);

                        ?>

                        <td> <?= $user_details ?> </td>
                        <td> <?= $agent_details ?> </td>
                        <td> <?= $receiver_details ?> </td>
                        <td> <?= $items ?> </td>
                        <td> <?= currency_symbol($booking->currency) ?><?= number_format(booking_stored_traveller_commission($booking), 2) ?> </td>
                        <td> <?= $payment_method ?></td>
                        <td> <?= $payment_status ?></td>
                        <td> <?= x_date($booking->date_added) ?> </td>
                    </tr>

                <?php } ?>
            <?php } else { ?>
                <tr>
                    <td colspan="<?php echo $handovers_ready ? 11 : 10; ?>" class="text-center text-muted">No completed bookings are currently attached to this traveller.</td>
                </tr>
            <?php } ?>

        </tbody>

    </table>

</div>

<?php if (get_instance()->get_admin_role() !== 'customer_support') echo form_close(); ?>

<?php
$bag_options = '<option value="">Select</option>';
foreach (kilogram() as $space) {
    $bag_options .= '<option value="' . (int) $space . '">' . (int) $space . ' KG</option>';
}
?>

<div class="modal fade admin-form-modal admin-form-modal--compact" id="addTravellerBagSpaceModal" role="dialog" aria-modal="true" aria-labelledby="addTravellerBagSpaceTitle">
    <div class="modal-dialog modal-md admin-form-modal__dialog">
        <div class="modal-content admin-form-modal__content">
            <div class="modal-header ">
                <div class="pull-right">
                    <button class="btn btn-danger btn-sm modal_close_btn" data-dismiss="modal" aria-label="Close" title="Close">&times;</button>
                </div>
                <h4 class="modal-title admin-form-modal__title" id="addTravellerBagSpaceTitle">Add Bag Space: <?php echo html_escape($traveller->fullname); ?></h4>
            </div>
            <?php echo form_open_multipart('admin_travellers/add_traveller_bag_space/' . $traveller->id, 'class="admin-form-modal__form"'); ?>
            <div class="modal-body admin-form-modal__body">
                <div class="form-group admin-form-modal__section">
                    <label class="form-control-label" for="addTravellerBagSpace">Select Bag Space</label>
                    <select class="form-control" name="selected_space" id="addTravellerBagSpace" required>
                        <?php echo $bag_options; ?>
                    </select>
                    <small class="admin-form-modal__note">Selected space will be added to the traveller’s original and available bag space.</small>
                </div>
            </div>
            <div class="modal-footer admin-form-modal__footer">
                <button type="submit" class="btn btn-md btn-primary">Update Bag Space</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<div class="modal fade admin-form-modal admin-form-modal--compact" id="removeTravellerBagSpaceModal" role="dialog" aria-modal="true" aria-labelledby="removeTravellerBagSpaceTitle">
    <div class="modal-dialog modal-md admin-form-modal__dialog">
        <div class="modal-content admin-form-modal__content">
            <div class="modal-header ">
                <div class="pull-right">
                    <button class="btn btn-danger btn-sm modal_close_btn" data-dismiss="modal" aria-label="Close" title="Close">&times;</button>
                </div>
                <h4 class="modal-title admin-form-modal__title" id="removeTravellerBagSpaceTitle">Remove Bag Space: <?php echo html_escape($traveller->fullname); ?></h4>
            </div>
            <?php echo form_open_multipart('admin_travellers/remove_traveller_bag_space/' . $traveller->id, 'class="admin-form-modal__form"'); ?>
            <div class="modal-body admin-form-modal__body">
                <div class="form-group admin-form-modal__section">
                    <label class="form-control-label" for="removeTravellerBagSpace">Select Bag Space</label>
                    <select class="form-control" name="selected_space" id="removeTravellerBagSpace" required>
                        <?php echo $bag_options; ?>
                    </select>
                    <small class="admin-form-modal__note">Selected space will be removed from the traveller’s original and available bag space.</small>
                </div>
            </div>
            <div class="modal-footer admin-form-modal__footer">
                <button type="submit" class="btn btn-md btn-primary">Update Bag Space</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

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
