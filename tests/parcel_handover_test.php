<?php
// Real tracking model and shipping rule against an isolated in-memory database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
ob_start();
require __DIR__ . '/shipping_workflow_test.php';
ob_end_clean();
require APPPATH . 'models/Parcel_handover_model.php';
require_once APPPATH . 'helpers/sender_helper.php';
$db = DB(array('dbdriver' => 'sqlite3', 'database' => ':memory:', 'db_debug' => true), true);
$db->query('CREATE TABLE bookings (id INTEGER PRIMARY KEY, traveller_id INTEGER, tracking_id TEXT, items TEXT, user_fullname TEXT, payment_status TEXT, delivery_status TEXT, cancelled_at TEXT, deleted_at TEXT)');
$db->query('CREATE TABLE travellers (id INTEGER PRIMARY KEY, location TEXT, destination TEXT, travel_date TEXT)');
$db->query('CREATE TABLE parcel_photos (id INTEGER PRIMARY KEY, handover_id INTEGER, photo TEXT, photo_hash TEXT, items TEXT, received_at TEXT, UNIQUE (handover_id, photo_hash))');
$db->query('CREATE TABLE shipping_records (id INTEGER PRIMARY KEY, booking_id INTEGER, status TEXT)');
$db->query('CREATE TABLE parcel_handovers (id INTEGER PRIMARY KEY, booking_id INTEGER, traveller_id INTEGER, token TEXT UNIQUE, photo TEXT, photo_required INTEGER DEFAULT 1, received_at TEXT, arrived_at TEXT, arrived_by INTEGER, UNIQUE (booking_id, traveller_id))');
foreach (array(1, 2) as $id) $db->insert('travellers', array('id' => $id, 'location' => 'Nigeria', 'destination' => 'United Kingdom'));
foreach (array(1 => 'completed', 2 => 'completed', 3 => 'pending', 4 => 'completed') as $id => $payment) {
    $db->insert('bookings', array('id' => $id, 'traveller_id' => 1, 'tracking_id' => 'SMB' . $id, 'items' => '[]', 'user_fullname' => 'Ada Example', 'payment_status' => $payment));
}
$db->insert('parcel_handovers', array('booking_id' => 4, 'traveller_id' => 1, 'photo_required' => 0)); // left before tracking began
$model = (new ReflectionClass('Parcel_handover_model'))->newInstanceWithoutConstructor();
$model->db = $db;
$bookings = function () use ($db) { return $db->order_by('id')->get('bookings')->result(); };

$rows = $model->rows_with_links($bookings());
support_check(isset($rows[1]->token, $rows[2]->token) && !isset($rows[3]) && $rows[1]->token !== $rows[2]->token, 'Each paid booking gets its own link; unpaid bookings get none.');
support_check($model->rows_with_links($bookings())[1]->token === $rows[1]->token, 'A link stays the same each time admin opens the page.');
support_check($model->stages($bookings()) === array(1 => 0, 2 => 0, 3 => 0, 4 => 0), 'Nothing has happened yet.');
support_check($model->find_by_token('nope') === null && $model->find_by_token(str_repeat('a', 40)) === null, 'Unknown links open nothing.');
support_check((int) $model->find_by_token($rows[1]->token)->id === 1, 'A link opens its own booking.');
$list = '[{"item_name":"Clothes","category":"Normal","size":"10","unit":"KG"},{"item_name":"Laptop","category":"Laptop","size":1,"unit":"pc"},{"item_name":"Clothes","category":"Normal","size":10,"unit":"KG"}]';
$items = parcel_item_list($list);
$keys = array_keys($items);
support_check(count($items) === 3 && $items[$keys[0]] === array('name' => 'Clothes', 'size' => '10 KG'), 'Every item can be chosen, even two with the same name.');
$handover = (int) $rows[1]->id;
$clothes = array($keys[0] => $items[$keys[0]]);
support_check($model->receive($handover, 'one.jpg', 'h1', $clothes) && $model->receive($handover, 'two.jpg', 'h2', $clothes) && $model->receive($handover, 'three.jpg', 'h3', $clothes), 'The same item takes as many photos as needed.');
support_check(!$model->receive($handover, 'again.jpg', 'h3', $clothes) && $model->has_photo($handover, 'h3') && !$model->has_photo($handover, 'h4'), 'The same photo sent twice is counted once.');
support_check($db->where('booking_id', 1)->get('parcel_handovers')->row()->photo === 'one.jpg' && $model->stages($bookings())[1] === 1, 'The first photo moves the booking to With traveller.');
$photos = $model->photos($model->rows($bookings()))[$handover];
$received = parcel_items_received($list, $photos);
support_check(count($photos) === 3 && count($received[$keys[0]]['photos']) === 3 && !$received[$keys[1]]['photos'], 'Photos count only for the item they were sent for.');
support_check(strpos(parcel_received_text($received[$keys[0]]['photos']), '3 parcels received · ') === 0, 'The count reads as plain words.');
$after = parcel_items_received('[{"item_name":"Laptop","category":"Laptop","size":1,"unit":"pc"}]', $photos);
support_check($after[$keys[0]]['listed'] === false && count($after[$keys[0]]['photos']) === 3, 'Photos of an item later removed are kept.');
$old = $model->photos(array((object) array('id' => 999, 'photo' => 'old.jpg', 'received_at' => '2026-12-22 01:00:00')))[999];
support_check(count(array_filter(array_column(parcel_items_received($list, $old), 'photos'))) === 3, 'A photo from before this change covers the whole parcel.');
$booking = $bookings()[0]; $booking->items = $list; $row = $model->rows($bookings())[1];
$cell = parcel_photo_cell_html($booking, $row, $photos, (object) array('travel_date' => '2020-01-01', 'phone' => '+447700900123', 'fullname' => 'Test'), true);
support_check(strpos($cell, '<img') === false && strpos($cell, '3 parcels received') !== false && strpos($cell, 'Waiting for: Laptop, Clothes') !== false && strpos($cell, 'smb-copy-link') !== false, 'Customer Support sees counts, not photos, and the link stays available after the flight date.');
// No trip view or photo link has ever been opened for booking 5.
$db->insert('bookings', ['id' => 5, 'traveller_id' => 1, 'tracking_id' => 'SMB5', 'payment_status' => 'completed']);
$db->insert('shipping_records', ['booking_id' => 5, 'status' => 'In Transit']);
$summary = $model->arrival_summary(array(1))[1];
support_check(array_keys($summary['ready']) === [1, 2, 4, 5], 'All paid parcels can be marked arrived, including those with shipping.');
$result = $model->mark_arrived(1, 9);
support_check($result['msg'] === '4 parcels marked as arrived.', 'All eligible bookings are updated.');
support_check($model->stages($bookings()) === [1=>2, 2=>2, 3=>0, 4=>2, 5=>4], 'Arrival skips unpaid parcels and never reverses later shipping progress.');
$firstArrival = $model->rows($bookings())[5];
support_check(!$firstArrival->received_at && !$firstArrival->photo && (int) $firstArrival->arrived_by === 9, 'Arrival does not fabricate a receipt.');
$late = $model->rows_with_links($bookings())[5];
support_check($late->token && $model->receive($late->id, 'late.jpg', 'late', $clothes) && $model->stages($bookings())[5] === 4, 'Late photos are accepted without reversing shipping.');
support_check(!$model->mark_arrived(1, 10)['status'] && (int) $model->rows($bookings())[5]->arrived_by === 9, 'Repeated arrival preserves original admin.');
support_check($model->rows($bookings())[1]->token === $rows[1]->token, 'Arrival preserves the original photo link.');

$db->insert('shipping_records', array('booking_id' => 1, 'status' => 'Awaiting Collection'));
support_check($model->stages($bookings())[1] === 3, 'Booking shipping means awaiting collection.');
$db->where('booking_id', 1)->update('shipping_records', array('status' => 'In Transit'));
support_check(sender_steps()[$model->stages($bookings())[1]] === 'Collected by courier', 'In transit means collected by courier.');

$db->query('ALTER TABLE parcel_photos RENAME TO parcel_photos_off');
$db->data_cache = array();
$second = (int) $model->rows($bookings())[2]->id;
support_check($model->receive($second, 'x.jpg', 'x', $clothes) && !$model->receive($second, 'y.jpg', 'y', $clothes) && count($model->photos($model->rows($bookings()))[$second]) === 1, 'Before the photos table exists a link still takes one photo.');
$db->query('ALTER TABLE parcel_photos_off RENAME TO parcel_photos');
$db->data_cache = array();
$db->where('id', 2)->update('bookings', array('traveller_id' => 2));
support_check($model->find_by_token($rows[2]->token) === null, 'Moving a parcel to another traveller ends the old link.');
support_check($model->rows_with_links($bookings())[2]->token !== $rows[2]->token, 'The new traveller gets a new link.');
$db->where('id', 1)->update('bookings', array('cancelled_at' => '2026-12-01'));
support_check($model->find_by_token($rows[1]->token) === null, 'A cancelled booking has no working link.');
support_check(array_keys($model->arrival_summary(array(1))[1]['arrived']) === array(4, 5), 'A cancelled booking is left out of Arrivals.');

echo "PASS: independent shipping, arrival and traveller receipt, late photos and link privacy.\n";
