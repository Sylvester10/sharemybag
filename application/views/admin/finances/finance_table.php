<?php
/**
 * Finance table shared by the GBP and CAD pages.
 * $suffix  'gbp' | 'cad'   (filter ids stay month_filter_<suffix>, etc.)
 * $table_id, $routes (value => label)
 */
$month_options = array('' => 'All months');
for ($i = 1; $i <= 12; $i++) {
    $month_options[sprintf('%02d', $i)] = date('F', mktime(0, 0, 0, $i, 10));
}
$year_options = array('' => 'All years');
$currentYear = date('Y');
for ($y = $currentYear; $y >= $currentYear - 10; $y--) {
    $year_options[$y] = $y;
}
$route_options = array('' => 'All routes') + $routes;

$this->load->view('admin/partials/smb_datatable', array(
    'table_id' => $table_id,
    'pin_first' => true,
    'filters' => array(
        array('id' => 'month_filter_' . $suffix, 'label' => 'Month', 'options' => $month_options),
        array('id' => 'year_filter_' . $suffix, 'label' => 'Year', 'options' => $year_options),
        array('id' => 'route_filter_' . $suffix, 'label' => 'Route', 'options' => $route_options),
    ),
    'columns' => array(
        array('label' => 'Booking'),
        array('label' => 'Travel date'),
        array('label' => 'Traveller'),
        array('label' => 'KG offered', 'num' => true),
        array('label' => 'Total KG', 'num' => true),
        array('label' => 'Total', 'num' => true),
        array('label' => 'Service', 'num' => true),
        array('label' => 'Special fee', 'num' => true),
        array('label' => 'Premium', 'num' => true),
        array('label' => 'Insurance', 'num' => true),
        array('label' => 'Commission / KG', 'num' => true),
        array('label' => 'Total commission', 'num' => true),
        array('label' => 'Traveller payout', 'num' => true),
        array('label' => 'Rate', 'num' => true),
        array('label' => 'Method'),
    ),
    'csrf_hash' => $this->security->get_csrf_hash(),
));
