<?php
$columns = array();
foreach (array('Actions', 'Arrival date', 'Traveller', 'Destination', 'Bookings', 'Shipping') as $label) {
    $columns[] = array('label' => $label);
}
if (!empty($can_record_payout)) $columns[] = array('label' => 'Payout');

$this->load->view('admin/partials/smb_datatable', array(
    'table_id' => 'arrivals_travellers_table',
    'columns' => $columns,
    'filters' => array(array(
        'id' => 'arrivals_destination_filter',
        'label' => 'Filter arrivals by destination',
        'options' => array('' => 'All Arrivals', 'Nigeria' => 'Nigeria Arrivals', 'United Kingdom' => 'UK Arrivals'),
    )),
    'csrf_hash' => $this->security->get_csrf_hash(),
));
if (!empty($can_record_payout)) {
    $this->load->view('admin/travellers/modal/traveller_payout');
}
?>
