<?php
$this->load->view('admin/travellers/modal/collection_address', array('y' => $y));
if (!empty($is_super_admin)) {
    $this->load->view('admin/travellers/modal/traveller_payout');
    $this->load->view('admin/travellers/modal/not_received', ['trip_id' => (int) $y->id]);
}
$this->load->view('admin/travellers/traveller_profile', array(
    'y' => $y,
    'booking_details' => $booking_details,
    'handovers' => $handovers ?? null,
    'is_super_admin' => $is_super_admin,
    'is_arrival_profile' => true,
    'staff_options' => $staff_options,
    'courier_options' => $courier_options,
    'current_admin_id' => $current_admin_id,
    'lock_staff_selection' => $lock_staff_selection,
));
