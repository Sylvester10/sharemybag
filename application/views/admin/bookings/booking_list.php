<?php
$can_bulk = !empty($bulk_options) && get_instance()->get_admin_role() !== 'customer_support';
if ($can_bulk) {
    echo form_open('admin_bookings/bulk_actions_booking'); ?>
    <div class="booking-bulk-controls" hidden>
        <button type="submit" name="bulk_action_type" value="confirm" class="btn btn-sm">Confirm</button>
    </div>
<?php
}
$labels = array('', 'Actions', 'Booking reference', 'Help', 'Traveller', 'SMB user', 'Agent', 'Receiver', 'Items', 'Amount', 'Traveller payout', 'Payment method', 'Payment status');
$columns = array();
foreach ($labels as $i => $label) {
    $columns[] = array('label' => $label, 'select_all' => $i === 0 && $can_bulk, 'num' => in_array($i, array(9, 10), true));
}
$this->load->view('admin/partials/smb_datatable', array(
    'table_id' => $table_id,
    'columns' => $columns,
    'table_attrs' => $table_attrs ?? '',
    'csrf_hash' => $this->security->get_csrf_hash(),
));
if ($can_bulk) echo form_close();
if ($table_id !== 'canceled_bookings_table') {
    if (!empty($is_super_admin)) {
        $this->load->view('admin/bookings/modal/cancel_parcel');
        $this->load->view('admin/bookings/modal/move_parcel');
    }
}
