<?php
// Exercises the real shipping and progress models without touching live shipments.
if (PHP_SAPI !== 'cli') { exit; }
require __DIR__ . '/shipping_workflow_test.php';
require_once APPPATH . 'models/Parcel_handover_model.php';
require_once APPPATH . 'models/Booking_read_model.php';
require_once APPPATH . 'libraries/Delivery_photo.php';
$db->query('CREATE TABLE delivery_proofs (booking_id INTEGER PRIMARY KEY, admin_id INTEGER, delivered_at TEXT, photo_base64 TEXT)');
$db->query('ALTER TABLE bookings ADD COLUMN status TEXT');
$db->query('ALTER TABLE bookings ADD COLUMN cancelled_at TEXT');
$db->data_cache = [];
$db->where('id', 1)->update('bookings', ['tracking_id' => 'SMBTEST001', 'payment_status' => 'completed', 'deleted_at' => null]);
$db->where('booking_id', 1)->update('shipping_records', ['status' => 'Awaiting Collection']);
$progress = (new ReflectionClass(Parcel_handover_model::class))->newInstanceWithoutConstructor();
$progress->db = $db;
$lookup = new class extends Booking_read_model {
    public function __construct() { $this->table = 'bookings'; }
};
$lookup->db = $db;
$booking = $lookup->trackable_booking('SMBTEST001');
support_check($booking && count((array) $booking) === 3, 'Only progress fields are queried.');
$encoder = new Delivery_photo();
support_check(!$encoder->encode(__FILE__), 'Reject invalid file contents.');
$photo = $encoder->encode(dirname(__DIR__) . '/assets/general/logo/colored_logo.png');
support_check($photo && getimagesizefromstring(base64_decode($photo))[2] === IMAGETYPE_JPEG, 'Re-encode proof as JPEG.');
support_check(!$model->confirm_delivery(1, 9, null)['status'], 'Awaiting Collection also requires a photo.');
support_check(!$model->confirm_delivery(3, 9, $photo)['status'], 'An existing shipment is required.');
support_check(!$model->add_tracking_update(1, 'Completed')['status'], 'Ordinary tracking cannot confirm delivery.');
support_check($model->add_tracking_update(1, 'In Transit')['status'], 'Collection does not require a heading or note.');
support_check(!$model->add_tracking_update(1, 'Delivered')['status'], 'Delivery requires a photo even after collection.');
support_check($progress->stages([$booking])[1] === 4, 'Collection is distinct from delivery.');
support_check(!$model->confirm_delivery(1, 9, null)['status'], 'Require a photo.');
foreach (['status' => 'Cancelled', 'payment_status' => 'pending', 'deleted_at' => '2026-12-01', 'cancelled_at' => '2026-12-01'] as $key => $value) {
    $db->where('id', 1)->update('bookings', [$key => $value]);
    support_check(!$lookup->trackable_booking('SMBTEST001'), 'Hide invalid bookings.');
    support_check(!$model->confirm_delivery(1, 9, $photo)['status'], 'Block delivery for invalid bookings.');
    $db->where('id', 1)->update('bookings', [$key => $key === 'payment_status' ? 'completed' : null]);
}
$db->where('booking_id', 1)->update('shipping_records', ['status' => 'Awaiting Collection']);
support_check($model->confirm_delivery(1, 9, $photo)['status'], 'Confirm delivery directly from Awaiting Collection.');
support_check($progress->stages([$booking])[1] === 5 && $progress->delivery_time(1), 'Expose confirmed delivery and timestamp.');
support_check($model->delivery_photo(1) === $photo && !$model->delivery_photo(2), 'Scope the image to the correct booking.');
support_check(!$model->confirm_delivery(1, 9, $photo)['status'], 'No duplicate delivery.');
support_check(!$model->delete_shipping_record(1)['status'], 'Preserve confirmed delivery.');
support_check($db->where('heading','Delivered')->count_all_results('shipping') === 1, 'Only one delivery event.');
$model->input = new class { function post($key, $clean = false) { return $key === 'body' ? 'Updated note' : 'Awaiting Collection'; } };
$historyId = $db->where('heading', 'Delivered')->get('shipping')->row()->id;
$model->edit_shipping($historyId);
support_check($lookup->trackable_booking('SMBTEST001')->delivery_status === 'Delivered', 'Editing history cannot reverse a confirmed delivery.');
foreach (['In Transit', 'Completed'] as $status) {
    $db->trans_begin();
    $db->where('booking_id', 2)->update('shipping_records', ['status' => $status]);
    support_check(!$model->confirm_delivery(2, 9, null)['status'], "$status still requires a photo.");
    support_check($model->confirm_delivery(2, 9, $photo)['status'], "Allow proof from $status.");
    $db->trans_rollback();
}
$_POST = ['shipping_status' => 'Delivered', 'length' => 10, 'start' => 0];
support_check(array_column($table->get_records(), 'booking_id') === [1], 'Delivered filter requires proof.');
support_check(!empty($read->get_booking_shipping_context(1)->confirmed_booking_id), 'Confirmed shipping context locks further tracking updates.');
foreach ([4, 5] as $stage) {
    $error = '';
    $delivered_at = $progress->delivery_time(1);
    ob_start();
    require APPPATH . 'views/website/tracking_result.php';
    $html = ob_get_clean();
    support_check(substr_count($html, '<li ') === 6 && strpos($html, 'aria-current="step">' . sender_steps()[$stage]) !== false, 'Public tracking shows six stages with the correct current step.');
}
// A direct handoff is scoped to its trip, with the same evidence requirement.
support_check(!$model->confirm_delivery(3, 9, null, 1)['status'], 'Arrival proof is mandatory.');
support_check(!$model->confirm_delivery(3, 9, $photo, 2)['status'], 'Reject another trip.');
support_check($model->confirm_delivery(3, 9, $photo, 1)['status'], 'Allow a direct delivery on the matching trip.');
support_check(!$read->get_shipping_record_by_booking_id(3), 'No courier record is invented.');
support_check(!$model->confirm_delivery(3, 9, $photo, 1)['status'], 'Do not overwrite a delivery.');
support_check($progress->stages([$bookingRead->get_booking_details_by_id(3)])[3] === 5, 'Direct handoff completes tracking.');
require_once APPPATH . 'models/ajax/travellers/Arrivals_ajax.php';
require_once APPPATH . 'models/Traveller_read_model.php';
$db->query("ALTER TABLE travellers ADD COLUMN travel_date TEXT DEFAULT '2020-01-01'");
$db->query("ALTER TABLE travellers ADD COLUMN deleted_at TEXT");
$db->query("ALTER TABLE bookings ADD COLUMN selected_space INTEGER DEFAULT 1");
$db->data_cache = [];
$arrivals = new Arrivals_ajax();
$arrivals->db = $db;
$arrivals->input = new class { public function post($key, $clean = false) { return ''; } };
$trip = $arrivals->get_eligible_traveller(1);
support_check($trip && $trip->arrival_lifecycle === 'Cleared' && (int) $trip->shipping_count === 3, 'Delivered parcels no longer need shipping.');
$travellers = (new ReflectionClass(Traveller_read_model::class))->newInstanceWithoutConstructor();
$travellers->db = $db;
$tripRows = array_column($travellers->get_booking_details_by_traveller_id(1), null, 'id');
support_check(!empty($tripRows[3]->proof_delivered_at) && !isset($tripRows[3]->photo_base64), 'Trip rows use proof timestamps only.');
$db->query('ALTER TABLE parcel_handovers ADD COLUMN arrived_at TEXT');
$db->query('CREATE TABLE historical_delivery_confirmations (booking_id INTEGER PRIMARY KEY)');
$db->query('INSERT INTO historical_delivery_confirmations VALUES (2)');
$db->data_cache = [];
support_check($progress->stages([$bookingRead->get_booking_details_by_id(2)])[2] === 5, 'Historical delivery closes tracking.');
support_check(!$progress->delivery_time(2) && !$model->delivery_photo(2), 'No fake timestamp or photo.');
support_check(!$model->confirm_delivery(2, 9, $photo)['status'], 'Historical confirmation cannot be overwritten.');
support_check($read->get_booking_shipping_context(2)->confirmed_booking_id == 2, 'Historical shipping is closed.');
support_check($arrivals->get_eligible_traveller(1)->arrival_lifecycle === 'Cleared', 'Historical deliveries count in Arrivals.');

$db->insert('bookings', ['id'=>44, 'traveller_id'=>1, 'user_id'=>44, 'tracking_id'=>'SMBMISS044',
    'payment_status'=>'completed', 'delivery_status'=>'Not Received']);
$not_received = parcel_not_received($lookup->trackable_booking('SMBMISS044'));
support_check($not_received && !$lookup->count_active_bookings_by_user_id(44) && !$lookup->count_delivered_parcels_by_user_id(44), 'Closed booking is trackable, neither Active nor Delivered.');
support_check(!$read->search_bookings_for_shipping('SMBMISS044') && !$read->get_booking_shipping_context(44), 'No shipping on a missed handover.');
$trip = $arrivals->get_eligible_traveller(1);
support_check($trip->booking_count == 4 && $trip->required_count == 3 && $trip->arrival_lifecycle === 'Cleared', 'Keep booking in trip without blocking shipping.');
ob_start();
require APPPATH . 'views/website/tracking_result.php';
$html = ob_get_clean();
support_check(strpos($html, 'Parcel Not Received') !== false && strpos($html, 'parcel-progress') === false, 'Public lookup shows closure without delivered bars.');
echo "PASS: proof validation, public lookup, confirmation, delivery stage and duplicate prevention.\n";
