<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
ob_start();
require __DIR__ . '/shipping_workflow_test.php';
ob_end_clean();
require APPPATH . 'models/Dashboard_read_model.php';
require APPPATH . 'models/User_read_model.php';
require APPPATH . 'models/Finance_read_model.php';
if (!defined('VERIFY_PENDING')) define('VERIFY_PENDING', 1);
foreach (array('firstname TEXT', 'lastname TEXT', 'date_registered TEXT', 'is_verified INTEGER') as $field) $db->query('ALTER TABLE users ADD COLUMN ' . $field);
foreach (array('fullname TEXT', 'status TEXT', 'travel_date TEXT', 'date_added TEXT', 'deleted_at TEXT') as $field) $db->query('ALTER TABLE travellers ADD COLUMN ' . $field);
foreach (array('total_amount DECIMAL', 'selected_price DECIMAL', 'traveller_commission DECIMAL', 'vat DECIMAL', 'currency TEXT', 'payment_method TEXT', 'selected_space DECIMAL') as $field) $db->query('ALTER TABLE bookings ADD COLUMN ' . $field);
$now = date('Y-m-d H:i:s');
$db->where('id', 1)->update('users', array('firstname' => 'Alice', 'lastname' => 'Example', 'date_registered' => $now, 'is_verified' => VERIFY_PENDING));
$db->insert('users', array('id' => 2, 'firstname' => 'Old', 'lastname' => 'Example', 'date_registered' => date('Y-m-d H:i:s', strtotime('-6 days'))));
$db->insert('users', array('id' => 3, 'firstname' => 'Removed', 'lastname' => 'Example', 'date_registered' => $now, 'deleted_at' => $now));
$db->insert('users', array('id' => 4, 'firstname' => 'Year Old', 'lastname' => 'Example', 'date_registered' => date('Y-m-d H:i:s', strtotime('-260 days'))));
$db->where('id', 1)->update('travellers', array('fullname' => 'Upcoming Traveller', 'status' => 'Approved', 'travel_date' => date('Y-m-d', strtotime('+3 days')), 'date_added' => $now));
$db->insert('travellers', array('id' => 2, 'fullname' => 'Private Pending Traveller', 'status' => 'Pending', 'travel_date' => date('Y-m-d', strtotime('+3 days')), 'date_added' => $now));
$db->insert('travellers', array('id' => 3, 'fullname' => 'Past Traveller', 'status' => 'Approved', 'travel_date' => date('Y-m-d', strtotime('-3 days')), 'date_added' => $now));
$db->insert('travellers', array('id' => 4, 'fullname' => 'Deleted Traveller', 'status' => 'Approved', 'travel_date' => date('Y-m-d', strtotime('+3 days')), 'date_added' => $now, 'deleted_at' => $now));
$db->where('id', 1)->update('bookings', array('date_added' => $now, 'total_amount' => 100, 'selected_price' => 80, 'traveller_commission' => 30, 'vat' => 7, 'currency' => 'GBP', 'payment_method' => 'offline', 'user_fullname' => 'Alice Edokpayi', 'selected_space' => 5, 'traveller_destination' => 'Nigeria'));
$db->where('id', 2)->update('bookings', array('date_added' => date('Y-m-d H:i:s', strtotime('-2 days')), 'total_amount' => 60, 'selected_price' => 50, 'traveller_commission' => 20, 'currency' => 'GBP', 'payment_method' => 'stripe'));
$db->where('id', 3)->update('bookings', array('date_added' => $now, 'total_amount' => 500, 'selected_price' => 400, 'traveller_commission' => 100, 'currency' => 'GBP', 'payment_status' => 'canceled', 'payment_method' => 'paystack'));
$db->insert('bookings', array('id' => 4, 'date_added' => $now, 'payment_status' => 'completed', 'tracking_id' => 'CADTEST', 'total_amount' => 200, 'selected_price' => 150, 'traveller_commission' => 70, 'vat' => 12, 'currency' => 'CAD', 'payment_method' => 'paystack', 'user_id' => 1, 'traveller_id' => 1, 'user_fullname' => 'CAD User'));
$db->insert('bookings', array('id' => 5, 'date_added' => $now, 'payment_status' => 'completed', 'tracking_id' => 'DELETED', 'total_amount' => 999, 'selected_price' => 888, 'traveller_commission' => 777, 'currency' => 'GBP', 'payment_method' => 'stripe', 'deleted_at' => $now));
$users = (new ReflectionClass('User_read_model'))->newInstanceWithoutConstructor();
$users->db = $db;
$users->table = 'users';
support_check($users->count_recent_signups() === 1, 'Signup badge excludes old and deleted accounts.');
$dashboard = (new ReflectionClass('Dashboard_read_model'))->newInstanceWithoutConstructor();
$dashboard->db = $db;
$dashboard->user_read_model = $users;
$dashboard->load = $controller->load;
foreach (array('super_admin', 'customer_support', 'traveller_support') as $role) {
    $controller = support_controller('Admin_travellers', 'index', $role);
    $controller->user_read_model = $users;
    $result = $dashboard->get_overview($role, 7);
    support_check(count($result['daily']) === 7, 'Seven daily buckets including zero activity.');
    support_check(count($result['chart_daily']) === 30, 'Both chart ranges are preloaded for local switching.');
    support_check(strpos(json_encode($result['recent']), 'Year Old') === false, 'Recent activity excludes events older than seven days.');
    foreach ($result['recent'] as $activity) support_check(strtotime($activity['occurred_at']) >= strtotime('-7 days'), 'Every recent row is within seven days.');
    foreach ($result['attention'] as $item) support_check($item['count'] > 0, 'Zero-count attention items do not hide the empty state.');
    support_check(array_key_first($result['daily']) === date('Y-m-d', strtotime('-6 days')) && array_key_last($result['daily']) === date('Y-m-d'), 'Seven days ends today.');
    $html = $render('admin/dashboard/activity', array('overview' => $result));
    support_check(strpos($html, 'Activity Overview') !== false && strpos($html, 'Recent Activity') !== false && strpos($html, 'Needs Attention') !== false, 'Actual activity view renders.');
    support_check(strpos($html, 'View All') === false && strpos($html, 'Total Revenue') === false, 'No unwanted view-all button or finance cards on dashboard.');
    if ($role === 'customer_support') {
        support_check(array_column($result['tiles'], 'label') === array('Total Users', 'Upcoming Travellers', 'Total Bookings'), 'Customer Support retains only cards for its permitted records.');
        support_check(array_column($result['tiles'], 'value') === array('3', '1', '3'), 'Customer Support cannot count historical, pending or deleted travellers.');
        support_check(strpos(json_encode($result), 'Private Pending Traveller') === false && strpos(json_encode($result), 'Past Traveller') === false, 'Customer Support activity cannot reveal hidden travelers.');
        support_check(count($result['attention']) === 1 && $result['attention'][0]['count'] === 1, 'Support receives new-signup attention only.');
    } elseif ($role === 'traveller_support') {
        support_check(array_column($result['tiles'], 'label') === array('Approved Travellers', 'Pending Travellers'), 'Traveller Support sees only permitted original traveller cards.');
        support_check(array_column($result['tiles'], 'value') === array('2', '1'), 'Traveller counts exclude archived records.');
        support_check(array_keys($result['sources']) === array('travellers') && !in_array('Total Users', array_column($result['tiles'], 'label'), true) && !in_array('Completed Bookings', array_column($result['tiles'], 'label'), true), 'Traveller Support sees no user or booking activity.');
    } else {
        support_check(array_column($result['tiles'], 'label') === array('Total Users', 'Approved Travellers', 'Pending Travellers', 'Total Bookings'), 'Super Admin receives the four original stat cards in their original order.');
        support_check(array_column($result['tiles'], 'value') === array('3', '2', '1', '3'), 'Original cards count all approved/pending travellers and completed bookings, excluding deleted rows.');
        support_check(array_column($result['tiles'], 'icon') === array('las la-users', 'las la-suitcase-rolling', 'las la-history', 'las la-briefcase'), 'Original stat icons are retained.');
        support_check(count($result['sources']) === 3 && count($result['recent']) >= 6, 'Super Admin receives all three activity sources.');
        $bookingActivity = array_values(array_filter($result['recent'], function ($row) { return $row['type'] === 'bookings' && $row['id'] === 1; }))[0];
        support_check($bookingActivity['details'] === 'Alice E. booked a 5 kg parcel to Nigeria', 'Booking text abbreviates the last name and describes the parcel.');
        support_check(strpos($html, 'cf-16 cf-ng') !== false && strpos($html, 'cf-16 cf-gb') !== false, 'Existing flag plugin renders booking and traveler countries.');
    }
    $thirty = $dashboard->get_overview($role, 30);
    support_check(count($thirty['daily']) === 30, 'Thirty-day selection is supported.');
    support_check(array_key_first($thirty['daily']) === date('Y-m-d', strtotime('-29 days')) && array_key_last($thirty['daily']) === date('Y-m-d'), 'Thirty days ends today.');
    $queryStart = count($db->queries);
    $simple = $dashboard->get_overview($role, 7, false);
    support_check($simple['tiles'] === $result['tiles'] && $simple['attention'] === $result['attention'], 'Simplified dashboard preserves role-scoped stats and attention.');
    support_check($simple['recent'] === array() && $simple['chart_daily'] === array(), 'Suspended activity is not fetched.');
    foreach (array_slice($db->queries, $queryStart) as $query) support_check(strpos($query, 'activity_date') === false && strpos($query, 'occurred_at') === false, 'Hidden chart/recent activity queries are skipped.');
}
$controller->session = new class { public function userdata($key) { return 'test-mail-intent'; } };
$messaging = $render('admin/dashboard/dashboard', array('overview' => $result, 'can_message' => true, 'all_users' => 3, 'approved_users' => 2));
support_check(strpos($messaging, 'admin-dashboard-panel admin-messaging-panel') !== false && strpos($messaging, 'panel-heading admin-dashboard-heading admin-recent-heading') !== false && strpos($messaging, 'admin-messaging-tabs') !== false && strpos($messaging, 'with-nav-tabs') === false, 'Messaging uses the same header layout and panel styling as Recent Activity.');
support_check(strpos($messaging, 'col-md-8 col-sm-12') !== false && strpos($messaging, 'col-md-4 col-sm-12') !== false, 'Messaging and attention share the existing wide/narrow layout.');
support_check(strpos($messaging, 'Activity Overview') === false && strpos($messaging, 'Recent Activity') === false && strpos($messaging, 'apexcharts') === false, 'Suspended sections and chart assets are not emitted.');
$attention = $render('admin/dashboard/attention', array('overview' => array('attention' => array())));
support_check(strpos($attention, 'Needs Attention') !== false && strpos($attention, 'Nothing to show') !== false, 'Attention keeps the existing empty state.');
$restrictedDashboard = $render('admin/dashboard/dashboard', array('overview' => $simple, 'can_message' => false, 'all_users' => 0, 'approved_users' => 0));
support_check(strpos($restrictedDashboard, 'Quick Mail') === false && strpos($restrictedDashboard, 'col-md-12 col-sm-12') !== false, 'Roles without messaging retain a full-width attention panel.');
$finance = (new ReflectionClass('Finance_read_model'))->newInstanceWithoutConstructor();
$finance->db = $db;
$finance->table = 'bookings';
$gbp = $finance->get_finance_cards('GBP');
support_check((float) $gbp->payments === 160.0 && (float) $gbp->commission === 103.0 && (float) $gbp->payouts === 50.0, 'GBP gross profit retains total payments minus traveller payouts and stored VAT, including legacy NULL VAT and excluding canceled/deleted/CAD rows.');
support_check((float) $gbp->payments_today === 100.0 && (float) $gbp->commission_today === 63.0 && (float) $gbp->payouts_today === 30.0, 'Created-today amounts use the same gross profit formula without including older bookings.');
$cad = $finance->get_finance_cards('CAD');
support_check((float) $cad->payments === 200.0 && (float) $cad->commission === 118.0 && (float) $cad->payouts === 70.0, 'CAD gross profit deducts its own payout and stored VAT without mixing currencies.');
$cards = $render('admin/finances/summary_cards', array('summary' => $gbp, 'sign' => '&pound;'));
preg_match_all('#<div class="smb-stat">\s*<span>(.*?)</span>\s*<b>(.*?)</b>\s*(?:<small>(.*?)</small>)?#s', $cards, $tileMatches, PREG_SET_ORDER);
$tiles = array_map(function ($t) { return array('label' => html_entity_decode($t[1]), 'value' => $t[2], 'detail' => html_entity_decode($t[3] ?? '')); }, $tileMatches);
support_check(array_column($tiles, 'label') === array('Total Revenue', 'Gross Profit', 'Traveller Payouts', 'Outstanding Traveller Payouts') && $tiles[0]['detail'] === 'Bookings created today: £100.00' && $tiles[3]['value'] === 'N/A', 'Finance retains the summary cards and explicitly labels its creation-date cohort, with uninitialized payouts unavailable.');
$db->where('id', 2)->update('bookings', array('payment_status' => 'pending'));
$beforeConfirmation = $finance->get_finance_cards('GBP');
$db->where('id', 2)->update('bookings', array('payment_status' => 'completed'));
$afterConfirmation = $finance->get_finance_cards('GBP');
support_check((float) $afterConfirmation->commission - (float) $beforeConfirmation->commission === 40.0
    && (float) $afterConfirmation->payments_today === (float) $beforeConfirmation->payments_today,
    'Confirming an older booking increases all-time profit while the explicitly labelled created-today cohort remains unchanged.');
foreach (array('pound_finances', 'dollar_finances') as $view) {
    $render('admin/finances/' . $view, array('finance_cards' => $gbp));
    $render('admin/finances/finance_table', $controller->load->views['admin/finances/finance_table']);
    $filters = $controller->load->views['admin/partials/smb_datatable']['filters'];
    support_check(count($filters) === 3 && strpos($filters[0]['id'], 'month_filter') === 0 && strpos($filters[1]['id'], 'year_filter') === 0 && strpos($filters[2]['id'], 'route_filter') === 0, 'Month, Year and Route controls remain intact.');
}
echo "PASS: role-scoped activity, chart periods, recent-signup expiry, real view rendering, isolated currency totals and retained finance filters (temporary database only).\n";
