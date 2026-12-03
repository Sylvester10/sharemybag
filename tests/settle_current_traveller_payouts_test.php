<?php
// Execute the real pasteable SQL and real summary model in a disposable database only.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
error_reporting(E_ALL & ~E_DEPRECATED);
$root = dirname(__DIR__);
define('BASEPATH', $root . '/system/');
define('APPPATH', $root . '/application/');
class CI_Model { public $db; }
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
function show_error($message) { throw new RuntimeException($message); }
function settlement_check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
require BASEPATH . 'database/DB.php';
require APPPATH . 'models/Traveller_payout_model.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$socket = getenv('SMB_PAYOUT_SQL_SOCKET');
settlement_check(is_string($socket) && preg_match('#^/private/tmp/smb-payout-sql\.[A-Za-z0-9]+/mysql\.sock$#D', $socket), 'An isolated payout verification socket is required; application database fallback is forbidden.');
function settlement_connection($database) {
    global $socket;
    $connection = new mysqli('localhost', 'root', '', $database, 0, $socket);
    $directory = rtrim($connection->query('SELECT @@datadir directory')->fetch_assoc()['directory'], '/');
    settlement_check(realpath($directory) === realpath(dirname($socket) . '/data'), 'Test server must own its isolated data directory.');
    $connection->set_charset('utf8mb4');
    $connection->query("SET collation_connection='utf8mb4_unicode_ci'");
    return $connection;
}
function settlement_execute($db, $sql) {
    $delimiter = ';'; $statement = ''; $results = array();
    foreach (preg_split('/\r?\n/', $sql) as $line) {
        if (preg_match('/^DELIMITER\s+(\S+)\s*$/i', trim($line), $match)) {
            settlement_check(trim($statement) === '', 'Delimiter must not split a pending statement.');
            $delimiter = $match[1]; continue;
        }
        if (trim($statement) === '' && preg_match('/^\s*--/', $line)) continue;
        $statement .= $line . "\n";
        $trimmed = rtrim($statement);
        if (substr($trimmed, -strlen($delimiter)) !== $delimiter) continue;
        $query = substr($trimmed, 0, -strlen($delimiter)); $statement = '';
        if (trim($query) === '') continue;
        $result = $db->query($query);
        if ($result instanceof mysqli_result) { $results[] = $result->fetch_all(MYSQLI_ASSOC); $result->free(); }
        while ($db->more_results()) {
            $db->next_result(); $result = $db->store_result();
            if ($result instanceof mysqli_result) { $results[] = $result->fetch_all(MYSQLI_ASSOC); $result->free(); }
        }
    }
    settlement_check(trim($statement) === '', 'All SQL statements must terminate.');
    return $results;
}
function settlement_fingerprint($db) {
    $hash = hash_init('sha256');
    foreach (array('bookings','travellers','migrations','traveller_payout_opening_balances') as $table) {
        foreach ($db->query('SELECT * FROM ' . $table . ($table === 'migrations' ? '' : ' ORDER BY id'))->fetch_all(MYSQLI_ASSOC) as $row) hash_update($hash, json_encode($row));
    }
    return hash_final($hash);
}
$database = 'smb_settle_current_' . bin2hex(random_bytes(6));
$admin = settlement_connection('mysql');
$admin->query('CREATE DATABASE `' . $database . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
try {
    $db = settlement_connection($database);
    $db->query('CREATE TABLE migrations (version BIGINT NOT NULL) ENGINE=InnoDB');
    $db->query('INSERT INTO migrations VALUES (28)');
    $db->query('CREATE TABLE travellers (id INT PRIMARY KEY,fullname VARCHAR(100),travel_date VARCHAR(100),arrival_date VARCHAR(100),deleted_at DATETIME) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    $db->query('CREATE TABLE bookings (id INT PRIMARY KEY,traveller_id INT,tracking_id VARCHAR(50),traveller_commission VARCHAR(40),currency VARCHAR(40),payment_status VARCHAR(20),payment_method VARCHAR(20),date_added DATETIME,deleted_at DATETIME) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    settlement_execute($db, file_get_contents($root . '/database/028_traveller_payouts.sql'));
    $db->query("UPDATE traveller_payout_opening_balances SET status='applied',snapshot_booking_id=1,audit_snapshot='{\"existing\":true}',applied_at='2026-11-13 12:00:00'");
    $db->query("INSERT INTO travellers VALUES (1,'Arrived Traveller','2026-11-28','2026-11-29',NULL),(2,'Upcoming Traveller','2026-12-20','2026-12-21',NULL),(3,'Archived Traveller','','','2026-12-01'),(4,'Repeated Name','','',NULL),(5,NULL,NULL,NULL,NULL)");
    $rows = array(
        array(1,1,'10.00','GBP','completed','stripe',null), array(2,1,'3.25','POUNDS','completed','offline',null),
        array(3,2,'20.00','CAD','completed','paystack',null), array(4,3,'5.00','GBP','completed','bank',null),
        array(5,1,'100.00','GBP','pending','stripe',null), array(6,1,'100.00','GBP','canceled','stripe',null),
        array(7,1,'100.00','GBP','completed','stripe','2026-12-01'), array(8,2,'100.00','GBP','completed','',null),
        array(9,2,'7.00',null,'completed',null,null), array(10,4,'2.00','gbp','completed','STRIPE',null),
        array(11,5,'1.50',"\t CAD\n",'completed','stripe',null), array(12,2,'00000000000.00','GBP','completed','stripe',null),
        array(13,1,'2.00','GBP','completed','stripe',null), array(14,4,'4.00','GBP','completed','stripe',null),
        array(15,1,'2.00','DOLLARS','completed','stripe',null), array(16,1,'0.50','','completed','bank',null),
        array(17,1,'0.75',"\t \n",'completed','stripe',null), array(18,1,'100.00','EUR','completed','unsupported',null),
    );
    $insert = $db->prepare('INSERT INTO bookings VALUES (?,?,?,?,?,?,?,?,?)');
    foreach ($rows as $row) {
        list($id,$traveller,$amount,$currency,$status,$method,$deleted) = $row;
        $reference = 'FIX' . $id; $created = '2026-12-01 10:00:00';
        $insert->bind_param('iisssssss',$id,$traveller,$reference,$amount,$currency,$status,$method,$created,$deleted); $insert->execute();
    }
    foreach (array(array(1,1,4),array(2,13,5),array(3,14,4),array(4,15,2)) as $prior) {
        list($id,$booking,$amount) = $prior;
        $db->query("INSERT INTO traveller_payouts (id,operation_key,traveller_id,traveller_name,currency,amount,source,recorded_at,note) VALUES ($id,'previous:$id',1,'Original Traveller','GBP',$amount,'manual','2026-12-01 10:00:00','Existing immutable settlement')");
        $db->query("INSERT INTO traveller_payout_items (payout_id,booking_id,booking_reference,traveller_id,currency,commission_snapshot,amount) VALUES ($id,$booking,'FIX$booking',1,'GBP',10,$amount)");
    }
    $ciDb = DB(array('dbdriver'=>'mysqli','hostname'=>$socket,'username'=>'root','password'=>'','database'=>$database,'db_debug'=>false,'char_set'=>'utf8mb4'), true);
    // CI3 disables mysqli reporting globally during connection setup; restore strict test errors.
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $model = (new ReflectionClass('Traveller_payout_model'))->newInstanceWithoutConstructor(); $model->db = $ciDb;
    $before = $model->get_outstanding_summary();
    settlement_check($before['currencies']['GBP']['outstanding']==='28.50' && $before['currencies']['CAD']['outstanding']==='23.50', 'Fixture matches the actual card amounts.');
    settlement_check($before['currencies']['GBP']['unpaid_booking_count']===8 && $before['currencies']['CAD']['unpaid_booking_count']===3, 'Fixture matches the actual card counts.');
    $sql = str_replace('USE `u543551821_sharemybag`;', 'USE `' . $database . '`;', file_get_contents($root . '/database/030_settle_current_traveller_payouts.sql'), $replacements);
    settlement_check($replacements===1, 'Substitute exactly the production database selector for the disposable database.');
    $source = settlement_fingerprint($db);
    $headers = $db->query('SELECT * FROM traveller_payouts ORDER BY id')->fetch_all(MYSQLI_ASSOC);
    $items = $db->query('SELECT * FROM traveller_payout_items ORDER BY id')->fetch_all(MYSQLI_ASSOC);
    $failure = function ($expected) use ($db,$sql) {
        $headers = $db->query('SELECT * FROM traveller_payouts ORDER BY id')->fetch_all(MYSQLI_ASSOC);
        $items = $db->query('SELECT * FROM traveller_payout_items ORDER BY id')->fetch_all(MYSQLI_ASSOC);
        try { $result=settlement_execute($db,$sql); throw new RuntimeException('Expected failure ' . $expected . '; SQL returned ' . json_encode($result)); }
        catch (mysqli_sql_exception $error) { settlement_check(strpos($error->getMessage(),$expected)!==false, $error->getMessage()); }
        settlement_check($db->query('SELECT * FROM traveller_payouts ORDER BY id')->fetch_all(MYSQLI_ASSOC)===$headers, 'Failure rolls back new headers.');
        settlement_check($db->query('SELECT * FROM traveller_payout_items ORDER BY id')->fetch_all(MYSQLI_ASSOC)===$items, 'Failure rolls back new allocations.');
        settlement_check((int)$db->query('SELECT COUNT(*) n FROM traveller_payout_reconciliations')->fetch_assoc()['n']===0, 'Failure rolls back its marker.');
    };
    $db->query('UPDATE bookings SET traveller_id=999 WHERE id=2'); $failure('BOOKING_2_MISSING_TRAVELLER');
    $db->query('UPDATE bookings SET traveller_id=1 WHERE id=2');
    $badCurrency = $db->prepare('UPDATE bookings SET currency=? WHERE id=2');
    foreach (array('EUR','ĜBP','POUNDſ') as $invalidCurrency) {
        $badCurrency->bind_param('s',$invalidCurrency); $badCurrency->execute(); $failure('BOOKING_2_UNSUPPORTED_CURRENCY');
    }
    $db->query("UPDATE bookings SET currency='POUNDS' WHERE id=2");
    $badAmount = $db->prepare('UPDATE bookings SET traveller_commission=? WHERE id=2');
    foreach (array(null,' 3.25',"3.25\n",'3.250','-3.25','10000000000.00') as $invalid) {
        $badAmount->bind_param('s',$invalid); $badAmount->execute(); $failure('BOOKING_2_COMMISSION_OR_LEDGER_LIMIT');
    }
    $db->query("UPDATE bookings SET traveller_commission='3.25' WHERE id=2");
    $db->query("UPDATE traveller_payout_items SET currency='gbp' WHERE id=1"); $failure('BOOKING_1_EXISTING_ALLOCATIONS');
    $db->query("UPDATE traveller_payout_items SET currency='GBP' WHERE id=1");
    $db->query('UPDATE traveller_payout_items SET amount=-1 WHERE id=1'); $failure('BOOKING_1_EXISTING_ALLOCATIONS');
    $db->query('UPDATE traveller_payout_items SET amount=4 WHERE id=1');
    $db->query("UPDATE traveller_payout_opening_balances SET status='pending' WHERE id=1"); $failure('APPLY_PAYOUT_OPENING_028_FIRST');
    $db->query("UPDATE traveller_payout_opening_balances SET status='applied' WHERE id=1");
    $db->query('CREATE UNIQUE INDEX fixture_allocation_failure ON traveller_payout_items (booking_id)'); $failure('Duplicate entry');
    $db->query('DROP INDEX fixture_allocation_failure ON traveller_payout_items');
    $db->query("SET time_zone='+00:00'"); $db->query("SET timestamp=UNIX_TIMESTAMP('2026-12-05 12:00:00')");
    settlement_execute($db,$sql);
    $after = $model->get_outstanding_summary();
    foreach (array('GBP','CAD') as $currency) settlement_check($after['currencies'][$currency]['outstanding']==='0.00' && $after['currencies'][$currency]['unpaid_booking_count']===0, 'Actual finance model now reports both zero for ' . $currency);
    settlement_check(in_array(4,$after['review_booking_ids'],true), 'Archived traveler review warning remains truthful, independent of settled money.');
    $marker = $db->query('SELECT * FROM traveller_payout_reconciliations')->fetch_assoc(); $audit = json_decode($marker['audit_snapshot'],true);
    settlement_check($marker['cutoff_date']==='2026-12-05' && $audit['requested_on']==='2026-12-02', 'First execution snapshot is not incorrectly restricted to the request date.');
    settlement_check($audit['settled_totals']===array('GBP'=>'28.50','CAD'=>'23.50') && count($audit['settled_booking_ids'])===11, 'Exact amounts and allocation cohort audited.');
    settlement_check($audit['archived_traveller_booking_ids']===array(4), 'Archived liability is included and identified.');
    settlement_check(settlement_fingerprint($db)===$source, 'All source booking/traveler/opening/migration rows are unchanged.');
    settlement_check($db->query('SELECT * FROM traveller_payouts WHERE id<=4 ORDER BY id')->fetch_all(MYSQLI_ASSOC)===$headers && $db->query('SELECT * FROM traveller_payout_items WHERE id<=4 ORDER BY id')->fetch_all(MYSQLI_ASSOC)===$items, 'Prior history is immutable.');
    settlement_check((int)$db->query("SELECT COUNT(*) n FROM traveller_payouts WHERE source='owner_reconciliation' AND (paid_at IS NOT NULL OR admin_id IS NOT NULL)")->fetch_assoc()['n']===0, 'No bank timestamp or staff identity invented.');
    $settledItems = $db->query('SELECT * FROM traveller_payout_items ORDER BY id')->fetch_all(MYSQLI_ASSOC);
    $db->query("INSERT INTO bookings VALUES (19,1,'NEW',1,'GBP','completed','stripe','2026-12-06 10:00:00',NULL)");
    $db->query("UPDATE bookings SET traveller_commission='4.25' WHERE id=2");
    $db->query("UPDATE bookings SET payment_status='completed' WHERE id=5");
    settlement_execute($db,$sql);
    settlement_check($db->query('SELECT * FROM traveller_payout_reconciliations')->fetch_assoc()===$marker && $db->query('SELECT * FROM traveller_payout_items ORDER BY id')->fetch_all(MYSQLI_ASSOC)===$settledItems, 'Replay never settles new bookings, increases or newly completed payments.');
    $later = $model->get_outstanding_summary();
    settlement_check($later['currencies']['GBP']['outstanding']==='102.00' && $later['currencies']['GBP']['unpaid_booking_count']===3, 'Real future liability continues to appear on the card.');

    // In this disposable database only, reset the one-off batch and interleave a manual payout.
    $db->query("DELETE i FROM traveller_payout_items i JOIN traveller_payouts p ON p.id=i.payout_id WHERE p.source='owner_reconciliation'");
    $db->query("DELETE FROM traveller_payouts WHERE source='owner_reconciliation'");
    $db->query('DELETE FROM traveller_payout_reconciliations'); $db->query('DELETE FROM bookings WHERE id=19');
    $db->query("UPDATE bookings SET traveller_commission='3.25' WHERE id=2"); $db->query("UPDATE bookings SET payment_status='pending' WHERE id=5");
    $control = settlement_connection($database);
    $suffix = bin2hex(random_bytes(6)); $pause = 'smb030pause' . $suffix; $ready = 'smb030ready' . $suffix;
    $control->query("SELECT GET_LOCK('$pause',10)")->free();
    $race = str_replace('    OPEN booking_rows;', "    DO GET_LOCK('$ready',10);\n    DO GET_LOCK('$pause',10);\n    DO RELEASE_LOCK('$pause');\n    DO RELEASE_LOCK('$ready');\n    OPEN booking_rows;", $sql);
    settlement_execute($db,substr($race,0,strpos($race,'CALL smb_030_settle_current_payouts();')));
    $db->query('CALL smb_030_settle_current_payouts()',MYSQLI_ASYNC);
    $deadline = microtime(true)+5;
    do { $owner=$control->query("SELECT IS_USED_LOCK('$ready') owner")->fetch_assoc()['owner']; if ($owner!==null) break; usleep(10000); } while (microtime(true)<$deadline);
    settlement_check($owner!==null, 'Routine reached the old-snapshot race checkpoint.');
    $control->query("INSERT INTO traveller_payouts (operation_key,traveller_id,traveller_name,currency,amount,source,recorded_at,note) VALUES ('concurrent',1,'Arrived Traveller','GBP',2,'manual',UTC_TIMESTAMP(),'Concurrent confirmed payment')");
    $manualId = $control->insert_id;
    $control->query("INSERT INTO traveller_payout_items (payout_id,booking_id,booking_reference,traveller_id,currency,commission_snapshot,amount) VALUES ($manualId,1,'FIX1',1,'GBP',10,2)");
    $control->query("SELECT RELEASE_LOCK('$pause')")->free();
    $result=$db->reap_async_query(); if ($result instanceof mysqli_result) $result->free();
    while ($db->more_results()) { $db->next_result(); $result=$db->store_result(); if ($result instanceof mysqli_result) $result->free(); }
    settlement_check($db->query('SELECT SUM(amount) amount FROM traveller_payout_items WHERE booking_id=1')->fetch_assoc()['amount']==='10.00', 'Concurrent manual settlement is seen and not paid twice.');
    foreach ($model->get_outstanding_summary()['currencies'] as $currency) settlement_check($currency['outstanding']==='0.00' && $currency['unpaid_booking_count']===0, 'Concurrent settlement also yields zero in the actual model.');
    $control->close(); $ciDb->close(); $db->close();
    echo "PASS: actual SQL + finance model zero balances/counts, upcoming/archived inclusion, exact currencies/partials, guards, rollback, immutable sources, replay, new liability and concurrent settlement.\n";
} finally {
    $admin->query('DROP DATABASE `' . $database . '`'); $admin->close();
}
