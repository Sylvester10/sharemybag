<?php
// Real booking, audit and payout models, isolated SQLite only.
if (PHP_SAPI !== 'cli' || getenv('SMB_PAYOUT_MYSQL') === '1') exit;
ob_start();
require __DIR__ . '/traveller_payout_workflow_test.php';
ob_end_clean();
require APPPATH . 'core/MY_Model.php';
require APPPATH . 'models/Bookings_model.php';
require APPPATH . 'models/Booking_action_log_model.php';
require APPPATH . 'models/Parcel_handover_model.php';
require APPPATH . 'models/Shipping_model.php';
[$payout, $db] = manual_payout_fixture();
$db->query('CREATE TABLE delivery_proofs (booking_id INTEGER PRIMARY KEY)');
$db->query('CREATE TABLE historical_delivery_confirmations (booking_id INTEGER PRIMARY KEY)');
$db->query('CREATE TABLE booking_action_logs (id INTEGER PRIMARY KEY, booking_id INTEGER, booking_reference TEXT, action TEXT, from_traveller_id INTEGER, to_traveller_id INTEGER, admin_id INTEGER, reason TEXT, refund_status TEXT, refund_reference TEXT, refund_amount NUMERIC, currency TEXT, before_snapshot TEXT, after_snapshot TEXT)');
$db->query('CREATE TABLE parcel_handovers (id INTEGER PRIMARY KEY, booking_id INTEGER, traveller_id INTEGER, received_at TEXT, photo TEXT, arrived_at TEXT, arrived_by INTEGER, UNIQUE(booking_id, traveller_id))');
$db->query('ALTER TABLE bookings ADD COLUMN cancelled_at TEXT');
$db->query("INSERT INTO parcel_handovers (id, booking_id, traveller_id) VALUES (1,13,3)");
$db->insert('shipping_records', ['id'=>1, 'booking_id'=>5, 'status'=>'Awaiting Collection']);
$db->data_cache = [];
$instance = function ($name) use ($db) {
    $model = (new ReflectionClass($name))->newInstanceWithoutConstructor();
    $model->db = $db;
    return $model;
};
$bookings = $instance(Bookings_model::class);
$bookings->booking_action_log_model = $instance(Booking_action_log_model::class);
$bookings->finance_read_model = new class { public function clearFinanceSummaryCaches() {} };
$close = function () use ($bookings) { return $bookings->mark_not_received(13, 3, 9)['status']; };
payout_check(!$payout->get_payout_context(3)['context']['eligible'], 'Unshipped booking must block payout.');
payout_check(!$bookings->mark_not_received(13, 4, 9)['status'], 'Wrong trip.');
payout_check(!$bookings->mark_not_received(5, 3, 9)['status'], 'Shipping exists.');
foreach (['delivery_proofs', 'historical_delivery_confirmations', 'traveller_payout_items'] as $table) {
    $db->insert($table, ['booking_id'=>13]);
    payout_check(!$close(), 'Existing evidence must block closure: ' . $table);
    $db->where('booking_id', 13)->delete($table);
}
$db->where('id', 1)->update('parcel_handovers', ['received_at'=>'2026-11-11']);
payout_check(!$close(), 'Received by traveller.');
$db->where('id', 1)->update('parcel_handovers', ['received_at'=>null]);
$log = $bookings->booking_action_log_model;
$bookings->booking_action_log_model = new class { public function record($event) { return false; } };
payout_check(!$close() && $db->where('id', 13)->get('bookings')->row()->traveller_commission == 4.75, 'Failed audit rolls back.');
$bookings->booking_action_log_model = $log;
payout_check($close() && !$close(), 'Exactly one permanent closure.');
$closed = $db->where('id', 13)->get('bookings')->row();
payout_check(parcel_not_received($closed) && $closed->payment_status === 'completed' && $closed->traveller_id == 3 && $closed->traveller_commission == 0, 'Paid, attached and excluded.');
$audit = $db->get('booking_action_logs')->row();
payout_check($audit->admin_id == 9 && json_decode($audit->before_snapshot)->traveller_commission == 4.75, 'Audit records original commission.');
$handovers = $instance(Parcel_handover_model::class);
payout_check(!$handovers->receive(1,'late.jpg','hash',[]), 'Stale photo submission rejected.');
payout_check(!isset($handovers->arrival_summary([3])[3]['ready'][13]), 'No arrival action.');
payout_check(!$instance(Shipping_model::class)->confirm_delivery(13,9,'photo',3)['status'], 'Direct delivery rejected.');
$context = $payout->get_payout_context(3)['context'];
payout_check($context['eligible'] && $context['booking_count'] === 1 && $context['currencies']['GBP']['amount'] === '30.25' && $context['currencies']['CAD']['amount'] === '0.00', 'Only the shipped booking is payable.');
payout_check($payout->record_manual_payout(3,9,['request_key'=>str_repeat('d',32),'confirm_paid'=>'1','snapshot_token'=>$context['snapshot_token']])['status'], 'Remaining payout records successfully.');
payout_check(!$db->where('booking_id',13)->count_all_results('traveller_payout_items'), 'No allocation to closed booking.');
foreach ([['super_admin','GET',405], ['traveller_support','POST',403], ['super_admin','POST',400]] as [$role,$method,$code]) {
    $_POST = [];
    try {
        payout_controller($payout,$role,$method)->mark_not_received();
        throw new RuntimeException('Unexpected access to permanent closure.');
    } catch (RuntimeException $e) {
        payout_check($e->getCode() === $code, 'Enforce role, POST and explicit confirmation.');
    }
}
echo "PASS: permanent missed handover, audit, trip retention and payout.\n";
