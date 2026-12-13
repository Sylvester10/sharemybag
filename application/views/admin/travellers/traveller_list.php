<?php
$restricted_support = $list === 'upcoming' && get_instance()->get_admin_role() === 'customer_support';
if (!$restricted_support) {
    echo modal_bulk_actions('admin_travellers/bulk_actions_traveller', array('unapprove' => 'Unapprove', 'delete' => 'Delete'));
}
$filters = array();
$labels = array('', 'Actions', 'Travel date', 'Itinerary', 'Traveller', 'Route', 'Airport / airline', 'Bag space');
if ($list !== 'pending') {
    $destinations = array('' => 'All destinations');
    foreach (countries() as $country) {
        $destinations[$country] = $country;
    }
    $filters[] = array('id' => 'destination_filter', 'label' => 'Filter by destination', 'options' => $destinations);
}
$labels[] = 'Status';
$labels[] = 'Date added';
$columns = array();
foreach ($labels as $label) {
    if ($restricted_support && $label === 'Itinerary') continue;
    $columns[] = array('label' => $label, 'select_all' => $label === '' && !$restricted_support);
}
$this->load->view('admin/partials/smb_datatable', array(
    'table_id' => $list . '_travellers_table',
    'columns' => $columns,
    'filters' => $filters,
    'csrf_hash' => $this->security->get_csrf_hash(),
));
if (!$restricted_support) echo form_close();
