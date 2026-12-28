<?php
// Real booking reads and parcel presentation against an isolated SQLite database.
error_reporting(E_ALL & ~E_DEPRECATED);
define('BASEPATH', dirname(__DIR__) . '/system/');
define('APPPATH', dirname(__DIR__) . '/application/');

class MY_Model
{
    public $db;
    protected $table;
    protected $primary_cols;
    public function __construct() {}
    protected function applyNotDeleted() { $this->db->where('deleted_at IS NULL', null, false); }
}

function log_message($level, $message) {}
function show_error($message) { throw new RuntimeException($message); }
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
function base_url($path) { return '/' . $path; }
function sender_check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

require BASEPATH . 'database/DB.php';
require APPPATH . 'models/Booking_read_model.php';
require APPPATH . 'helpers/sender_helper.php';

$db = DB(['dbdriver' => 'sqlite3', 'database' => ':memory:', 'db_debug' => true], true);
$db->query('CREATE TABLE bookings (
    id INTEGER PRIMARY KEY, user_id INTEGER, traveller_id INTEGER, traveller_name TEXT,
    traveller_current_state TEXT, traveller_destination TEXT, traveller_arrival_state TEXT,
    traveller_departure_date TEXT, traveller_arrival_date TEXT, traveller_drop_date1 TEXT, traveller_drop_date2 TEXT,
    traveller_drop_address1 TEXT, traveller_drop_address2 TEXT, selected_space REAL, items TEXT, date_added TEXT,
    payment_status TEXT, delivery_status TEXT, status TEXT, cancelled_at TEXT, deleted_at TEXT
)');
$parcel = [
    'user_id' => 7, 'traveller_id' => 50, 'traveller_name' => 'Adaeze Example', 'traveller_current_state' => 'London',
    'traveller_destination' => 'Nigeria', 'traveller_arrival_state' => 'Lagos', 'traveller_departure_date' => '2026-12-03',
    'traveller_arrival_date' => '2026-12-04', 'traveller_drop_date1' => '2026-12-02', 'traveller_drop_date2' => '2026-12-01',
    'traveller_drop_address1' => '16 Sample Street', 'traveller_drop_address2' => '14 Sample Street',
    'selected_space' => 3, 'items' => '[{"size":2,"unit":"kg"},{"size":1,"unit":"piece"}]',
    'date_added' => '2026-11-28', 'payment_status' => ' paid ', 'delivery_status' => 'In Transit', 'status' => '',
];
foreach ([
    ['id' => 10],
    ['id' => 11, 'user_id' => 8],
    ['id' => 12, 'delivery_status' => 'Delivered', 'traveller_id' => 51, 'date_added' => '2026-11-30'],
    ['id' => 13, 'delivery_status' => 'Delivered', 'cancelled_at' => '2026-11-29'],
    ['id' => 14, 'deleted_at' => '2026-11-29'],
    ['id' => 15, 'payment_status' => 'pending'],
] as $fields) {
    $db->insert('bookings', $fields + $parcel);
}
$model = new Booking_read_model();
$model->db = $db;
sender_check($model->count_active_bookings_by_user_id(7) === 2, 'Legacy delivery without proof remains active.');
$db->query('CREATE TABLE delivery_proofs (booking_id INTEGER PRIMARY KEY)');
$db->query('CREATE TABLE historical_delivery_confirmations (booking_id INTEGER PRIMARY KEY)');
$db->query('INSERT INTO historical_delivery_confirmations VALUES (12)');
$db->data_cache = [];
sender_check($model->count_active_bookings_by_user_id(7) === 1, 'Historical confirmations leave Active.');
$db->query('DELETE FROM historical_delivery_confirmations');
$db->query('INSERT INTO delivery_proofs VALUES (12)');
$db->data_cache = [];
$active = $model->get_active_parcels_by_user_id(7);
sender_check(array_column($active, 'id') === [10], 'Only current, paid parcels from the current account appear on Home.');
sender_check($model->count_delivered_parcels_by_user_id(7) === 1, 'Delivered excludes other customers, expired cancellations and unpaid bookings.');
sender_check($model->get_recent_traveller_ids_by_user_id(7) === [51, 50], 'Recent booked routes use the current account and newest trip first.');
sender_check($model->get_bookings_by_user_id(7, false, 11) === [], 'The Home booking link remains scoped to the signed-in owner.');
sender_check(array_column($model->get_bookings_by_user_id(7, false, 10), 'id') === [10], 'The Home booking link resolves the selected booking.');
$today = new DateTimeImmutable('2026-12-01', new DateTimeZone('Europe/London'));
$home = sender_home_parcels($active, [], [], $today);
sender_check($home['next']['address'] === '14 Sample Street' && $home['next']['title'] === 'Drop off with Adaeze E. today', 'Up next uses the earliest eligible drop-off and its own address.');
sender_check($home['cards'][0]['size'] === '2 KG · 1 pc', 'Mixed parcel units retain their meaning.');
$shipped = sender_home_parcels($active, [], [10 => 1], $today);
sender_check($shipped['next']['title'] === 'Arrives in Lagos on Friday' && $shipped['next']['address'] === '', 'A parcel already with the traveller does not prompt another drop-off.');
sender_check($home['cards'][0]['status'] === 'Paid' && $shipped['cards'][0]['status'] === 'With traveller', 'Home names the real step.');
sender_check(sender_home_parcels($active, [], [10 => 2], $today)['next'] === null, 'An arrived parcel has no upcoming arrival.');
sender_check(sender_date('2026-11-31', $today->getTimezone()) === null, 'Invalid legacy dates do not become scheduled events.');
echo "PASS: owner-scoped Home activity and booking links, delivered counts, recent trips, and drop-off/arrival selection.\n";
