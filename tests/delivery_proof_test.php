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
$db->where('booking_id', 1)->update('shipping_records', ['status' => 'In Transit']);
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
foreach (['In Transit', 'Completed'] as $status) {
    $db->trans_begin();
    $db->where('booking_id', 2)->update('shipping_records', ['status' => $status]);
    support_check(!$model->confirm_delivery(2, 9, null)['status'], "$status still requires a photo.");
    support_check($model->confirm_delivery(2, 9, $photo)['status'], "Allow proof from $status.");
    $db->trans_rollback();
}
echo "PASS: proof validation, public lookup, confirmation, delivery stage and duplicate prevention.\n";
