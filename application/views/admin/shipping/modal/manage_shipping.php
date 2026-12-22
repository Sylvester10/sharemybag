<?php
$current_admin_id = isset($current_admin_id) ? (int) $current_admin_id : 0;
$lock_staff_selection = !empty($lock_staff_selection);
$prefill_shipping_only = !empty($prefill_shipping_only);
?>
<div class="modal fade admin-form-modal admin-form-modal--wide admin-shipping-modal shipping-search-mode" id="manageShippingModal" data-prefill-only="<?php echo $prefill_shipping_only ? '1' : '0'; ?>" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="shippingModalTitle">
    <div class="modal-dialog modal-lg admin-form-modal__dialog" role="document">
        <div class="modal-content admin-form-modal__content">
            <div class="modal-header shipping-modal-heading">
                <h4 class="modal-title admin-form-modal__title" id="shippingModalTitle">Add shipping · find the booking</h4>
                <button type="button" class="btn btn-default modal_close_btn" data-dismiss="modal" aria-label="Close">&times;</button>
            </div>

            <div class="modal-body admin-form-modal__body admin-shipping-modal__body">
                <div class="alert alert-danger d-none admin-parcel-alert" id="shipping_modal_error"></div>
                <div class="alert alert-success d-none admin-parcel-alert" id="shipping_modal_success"></div>

                <input type="hidden" id="shipping_mode" value="create">
                <input type="hidden" id="shipping_booking_id" value="0">

                <div id="shipping_search_panel">
                    <label class="shipping-booking-search">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"></circle><path d="m16 16 5 5"></path></svg>
                        <span class="sr-only">Find booking</span>
                        <input type="search" id="shipping_search_query" placeholder="Booking or carrier tracking ID" autocomplete="off" aria-controls="shipping_search_results">
                    </label>
                    <div class="smb-card">
                        <div class="smb-scroll">
                            <table class="table smb-table" id="shipping_search_results">
                                <thead>
                                    <tr>
                                        <th>Booking ID</th>
                                        <th>User</th>
                                        <th>Traveller</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody aria-live="polite">
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">Enter a booking or carrier tracking ID.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="d-none" id="shipping_details_panel">
                    <div class="admin-shipping-context" id="shipping_selected_context">
                        <div class="admin-shipping-context__tracking">No booking selected yet.</div>
                    </div>

                    <div class="admin-parcel-modal__grid">
                        <div class="admin-parcel-field--full">
                            <label class="admin-parcel-field__label" for="shipping_carrier_tracking_id">Carrier Tracking ID</label>
                            <input type="text" id="shipping_carrier_tracking_id" required class="form-control admin-parcel-field__input" maxlength="150" placeholder="Enter the courier or carrier tracking ID">
                        </div>

                        <div class="admin-parcel-field--full">
                            <label class="admin-parcel-field__label" for="shipping_pickup_address">Traveler's Pickup Address</label>
                            <textarea id="shipping_pickup_address" required class="form-control admin-parcel-field__input admin-parcel-field__textarea" rows="2" <?php echo $prefill_shipping_only ? 'readonly' : ''; ?>></textarea>
                        </div>

                        <div class="admin-parcel-field--full">
                            <label class="admin-parcel-field__label" for="shipping_dropoff_address">Receiver's Drop-off Address</label>
                            <textarea id="shipping_dropoff_address" required class="form-control admin-parcel-field__input admin-parcel-field__textarea" rows="2" <?php echo $prefill_shipping_only ? 'readonly' : ''; ?>></textarea>
                        </div>

                        <div>
                            <label class="admin-parcel-field__label" for="shipping_pickup_country">Pickup Country</label>
                            <input type="text" id="shipping_pickup_country" required class="form-control admin-parcel-field__input" placeholder="Pickup country" <?php echo $prefill_shipping_only ? 'readonly' : ''; ?>>
                        </div>

                        <div>
                            <label class="admin-parcel-field__label" for="shipping_courier">Courier</label>
                            <select id="shipping_courier" required class="form-control admin-parcel-field__input">
                                <option value="">Select courier</option>
                                <?php foreach ($courier_options as $courier) { ?>
                                    <option value="<?php echo html_escape($courier); ?>"><?php echo html_escape($courier); ?></option>
                                <?php } ?>
                            </select>
                        </div>

                        <div>
                            <label class="admin-parcel-field__label" for="shipping_staff_admin_id">Staff</label>
                            <select id="shipping_staff_admin_id" required class="form-control admin-parcel-field__input" <?php echo $lock_staff_selection ? 'disabled' : ''; ?>>
                                <option value="">Select staff</option>
                                <?php foreach ($staff_options as $staff) { ?>
                                    <option value="<?php echo (int) $staff->id; ?>" <?php echo (int) $staff->id === $current_admin_id ? 'selected' : ''; ?>>
                                        <?php echo html_escape($staff->name); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div>
                            <label class="admin-parcel-field__label" for="shipping_status">Status</label>
                            <select id="shipping_status" required class="form-control admin-parcel-field__input">
                                <?php foreach (shipping_status_creation_options() as $statusOption) { ?>
                                    <option value="<?php echo html_escape($statusOption); ?>"><?php echo html_escape($statusOption); ?></option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="admin-parcel-field--full">
                            <label class="admin-parcel-field__label" for="shipping_tracking_note">Shipping Note</label>
                            <textarea id="shipping_tracking_note" class="form-control admin-parcel-field__input admin-parcel-field__textarea" rows="3" placeholder="Optional note to include in the shipping update history."></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer admin-form-modal__footer admin-shipping-modal__footer d-none" id="shipping_details_footer">
                <button type="button" class="btn btn-default admin-parcel-btn--muted d-none" id="shipping_back_btn">
                    <i class="las la-arrow-left"></i> Back
                </button>
                <button type="button" class="btn btn-primary smb-dark" id="shipping_submit_btn">
                    <i class="las la-save"></i> Save Shipping
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade admin-form-modal admin-form-modal--compact admin-shipping-modal" id="shippingStatusModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="shippingStatusModalTitle">
    <div class="modal-dialog admin-form-modal__dialog" role="document">
        <div class="modal-content admin-form-modal__content">
            <div class="modal-header shipping-modal-heading">
                <h4 class="modal-title" id="shippingStatusModalTitle">Add tracking update</h4>
                <button type="button" class="btn btn-danger btn-sm modal_close_btn" data-dismiss="modal" aria-label="Close" title="Close">&times;</button>
            </div>
            <div class="modal-body admin-form-modal__body admin-shipping-modal__body">
                <div class="alert alert-danger d-none admin-parcel-alert" id="shipping_status_error"></div>
                <input type="hidden" id="shipping_status_booking_id" value="0">

                <div class="admin-parcel-modal__grid">
                    <div>
                        <label class="admin-parcel-field__label" for="shipping_status_update">Status</label>
                        <select id="shipping_status_update" required class="form-control admin-parcel-field__input">
                            <option value="">Select the next status</option>
                        </select>
                    </div>

                    <div>
                        <label class="admin-parcel-field__label" for="shipping_status_heading">Heading</label>
                        <input type="text" id="shipping_status_heading" class="form-control admin-parcel-field__input" placeholder="Optional heading">
                    </div>

                    <div class="admin-parcel-field--full">
                        <label class="admin-parcel-field__label" for="shipping_status_body">Update Note</label>
                        <textarea id="shipping_status_body" class="form-control admin-parcel-field__input admin-parcel-field__textarea" rows="4" placeholder="Describe what changed for this shipment."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer admin-form-modal__footer admin-shipping-modal__footer">
                <button type="button" class="btn btn-default admin-parcel-btn--muted" data-dismiss="modal"><i class="las la-times" aria-hidden="true"></i> Close</button>
                <button type="button" class="btn btn-primary smb-dark" id="shipping_status_submit_btn">
                    <i class="las la-sync"></i> Add Update
                </button>
            </div>
        </div>
    </div>
</div>
