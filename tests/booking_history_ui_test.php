<?php
// Actual Bookings view, synthetic owner-scoped rows, no DB/provider/SMTP.
require __DIR__.'/booking_recovery_view_test.php';
function history_text($xpath, $query) { $node = $xpath->query($query)->item(0); return $node ? preg_replace('/\s+/u', ' ', trim($node->textContent)) : null; }
$state=['resume_available'=>true,'checking_payment'=>false,'message'=>'','resume_until'=>time()+900];
$routes=[81=>(object)['location'=>'United Kingdom','destination'=>'Nigeria','current_state'=>'Greater London','arrival_state'=>'Lagos']];
$pending=recovery_history($state,['tracking_id'=>'SMB7654321','traveller_id'=>81,'selected_space'=>3,'agent_name'=>'<img src=x onerror=alert(1)>',
    'traveller_drop_address1'=>'Must not be exposed','traveller_drop_date1'=>'2026-11-05',
    'items'=>'[{"item_name":"<script>alert(1)</script>","category":"Normal","size":2,"unit_price":6.5,"unit":"KG"},{"item_name":"Laptop","category":"Laptop","size":1,"unit_price":30,"unit":"PC"}]'],$routes);
recovery_view_check($pending->query('//*[@data-history-row]')->length===1,'Each booking renders one row.');
recovery_view_check($pending->query('//*[@data-history-row]//button[@data-bookings-open][@aria-controls="bk-detail"]')->length===1,'Each row has one accessible details trigger.');
recovery_view_check($pending->query('//dialog[@id="bk-detail"]')->length===1,'All rows share one details dialog.');
recovery_view_check($pending->query('//*[@data-bookings-tab]')->length===3,'Active, Past and All tabs are offered.');
recovery_view_check($pending->query('//input[@type="search"][@data-bookings-search]')->length===1,'Bookings can be searched.');
recovery_view_check(history_text($pending,'//*[@data-bookings-open]')==='United Kingdom → Nigeria' && $pending->query('//*[@data-bookings-open]//i[contains(@class,"cf-gb")]')->length===1,'Rows name the countries with flags.');
recovery_view_check(history_text($pending,'//*[contains(@class,"bk-ref")]')==='SMB7654321','The tracking reference is shown.');
recovery_view_check(strpos($pending->query('//*[@data-history-row]')->item(0)->getAttribute('data-search'),'nigeria')!==false,'Country names stay searchable.');
recovery_view_check(history_text($pending,'//*[contains(@class,"bk-row")]/*[contains(@class,"bk-num")]')==='2 KG · 1 pc','Purchased weight is visible without mislabelling pieces as KG.');
recovery_view_check(history_text($pending,'//*[@data-history-status]')==='Unpaid','The incomplete checkout status is short.');
recovery_view_check($pending->query('//*[@data-history-row]')->item(0)->getAttribute('data-group')==='active','A resumable checkout sits with active bookings.');
$detail=$pending->query('//template[@data-bookings-detail]')->item(0);
$detailText=$detail ? $detail->textContent : '';
recovery_view_check(strpos($detailText,'Must not be exposed')===false,'Unpaid traveller drop-off details stay withheld.');
recovery_view_check(strpos($pending->query('//body')->item(0)->C14N(),'<img src="x"')===false && strpos($pending->query('//body')->item(0)->C14N(),'<script>alert')===false,'Customer text stays escaped.');
recovery_view_check(strpos($detailText,'1 pc')!==false && strpos($detailText,'2 KG')!==false,'Piece and weight units remain intact in details.');
recovery_view_check(strpos($detailText,'Invoice')===false,'An unpaid booking cannot acquire an invoice action.');

$paid=recovery_history([],['payment_status'=>'completed','tracking_id'=>'SMB7654308','traveller_id'=>81,'traveller_drop_address1'=>'Existing first drop',
    'traveller_drop_address2'=>'Existing second drop','traveller_drop_date1'=>'2026-11-03','traveller_drop_date2'=>'2026-11-04','traveller_departure_date'=>'2026-11-06'],$routes);
$paidDetail=$paid->query('//template[@data-bookings-detail]')->item(0)->textContent;
recovery_view_check(strpos($paidDetail,'Existing first drop')!==false && strpos($paidDetail,'Existing second drop')!==false,'Details keep every permitted drop-off.');
recovery_view_check(history_text($paid,'//*[@data-history-status]')==='Paid','A drop-off date never moves the tracking on by itself.');
recovery_view_check($paid->query('//template[@data-bookings-detail]//a[contains(@href,"invoice/7")]')->length===1,'A paid booking keeps its invoice link.');
recovery_view_check(strpos($paidDetail,'Help with this parcel')!==false,'A paid booking offers WhatsApp help.');
recovery_view_check($paid->query('//*[@data-booking-resume]')->length===0,'A paid booking has no recovery action.');
recovery_view_check($paid->query('//template[@data-bookings-detail]//li[@aria-current="step"]')->length===1,'Progress marks the current step.');

$named=recovery_history([],['payment_status'=>'completed','receiver_name'=>'Funmilayo Grace Adebayo','receiver_locality'=>'Lekki']);
$namedDetail=$named->query('//template[@data-bookings-detail]')->item(0)->textContent;
recovery_view_check(strpos($namedDetail,'Fixture A.')!==false && strpos($namedDetail,'Fixture Agent')===false,'Agent shows a first name and last initial only.');
recovery_view_check(strpos($namedDetail,'Funmilayo')===false && strpos($namedDetail,'Receiver')===false && strpos($namedDetail,'Agent details')!==false,'Agent has its own card and the receiver is not shown.');
recovery_view_check(history_text($named,'//*[@data-history-status]')==='Paid','A paid booking awaiting drop-off dates reads Paid.');
// Traveller, flight and drop-off details stay for good on a paid booking.
$trip=[81=>(object)['location'=>'United Kingdom','destination'=>'Nigeria','area'=>'Hayes','current_state'=>'Greater London','destination_area'=>'Oshodi','arrival_state'=>'Lagos',
    'departure_state'=>'London Heathrow Airport','arrival_airport'=>'Lagos International Airport','airline'=>'British Airways','flight_type'=>'Transit','travel_date'=>'2026-10-19','arrival_date'=>'2026-10-20','arrival_time'=>'14:30:00']];
$old=['traveller_id'=>81,'traveller_drop_address1'=>'Existing first drop','traveller_drop_address2'=>'Existing second drop','traveller_drop_date1'=>'2026-10-16',
    'traveller_drop_date2'=>'2026-10-17','traveller_departure_date'=>'2026-10-19','traveller_arrival_date'=>'2026-09-20'];
foreach (['Departed'=>[], 'Delivered'=>['delivery_status'=>'Delivered']] as $case=>$extra) {
    $text=preg_replace('/\s+/u',' ',recovery_history([],$old+['payment_status'=>'completed']+$extra,$trip)->query('//template[@data-bookings-detail]')->item(0)->textContent);
    foreach (['Existing first drop','Oct 16','First drop off · Fri','Existing second drop','Oct 17','Second drop off · Sat','Missed drop-offs','British Airways','Transit','Mon 19 Oct 2026','Tue 20 Oct 2026','2:30 PM','fixture@example.invalid','Fixture address, London, SW1A 1AA','2 KG','£13.00'] as $needle) {
        recovery_view_check(strpos($text,$needle)!==false,"{$case} booking still shows {$needle}.");
    }
    recovery_view_check(strpos($text,'Current location')===false && strpos($text,'Final destination')===false,'Location rows are not shown.');
    recovery_view_check(strpos($text,'20 Sep')===false,'A corrected arrival date replaces the copy saved with the booking.');
}
$reused=[81=>(object)array_merge((array)$trip[81],['travel_date'=>'2027-01-05','arrival_date'=>'2027-01-06'])];
$reusedText=recovery_history([],$old+['payment_status'=>'completed'],$reused)->query('//template[@data-bookings-detail]')->item(0)->textContent;
recovery_view_check(strpos($reusedText,'2027')===false && strpos($reusedText,'British Airways')===false,'Details of a later trip never appear on an old booking.');
recovery_view_check(strpos(history_text(recovery_history([],$old+['payment_status'=>'completed'],$trip),'//*[contains(@class,"bk-desktop-meta")]'),' · Transit')!==false,'The list shows direct or transit.');
$unpaidText=recovery_history([],$old,$trip)->query('//template[@data-bookings-detail]')->item(0)->textContent;
recovery_view_check(strpos($unpaidText,'British Airways')===false && strpos($unpaidText,'Existing first drop')===false,'Unpaid bookings never show traveller details.');
$cancelled=recovery_history([],['payment_status'=>'canceled']);
recovery_view_check(strpos($cancelled->query('//template[@data-bookings-detail]')->item(0)->textContent,'once payment')===false,'Canceled details need no payment note.');
$delivered=recovery_history([],['payment_status'=>'completed','delivery_status'=>'Delivered'],[],[7=>4]);
recovery_view_check(history_text($delivered,'//*[@data-history-status]')==='Collected by courier' && $delivered->query('//*[@data-history-row][@data-group="active"]')->length===1,'Collection stays active until proof is recorded.');
$legacy=recovery_history([],['items'=>'[]','selected_space'=>8,'traveller_current_state'=>'Nigeria','traveller_destination'=>'United Kingdom']);
recovery_view_check(history_text($legacy,'//*[contains(@class,"bk-row")]/*[contains(@class,"bk-num")]')==='8 KG','Legacy bookings without item JSON keep the stored space.');
recovery_view_check(history_text($legacy,'//*[@data-bookings-open]')==='Nigeria → United Kingdom','Legacy country fields remain usable.');
recovery_view_check(history_text($legacy,'//*[@data-history-status]')==='Canceled','An unpaid booking without a live checkout shows Canceled.');
$unknown=recovery_history([],[]);
recovery_view_check(history_text($unknown,'//*[@data-bookings-open]')==='Route unavailable','Missing route metadata is not invented.');

$rows=[];$counts=['active'=>0,'past'=>0];$filter='active';$open_id=0;$resume_token='';
ob_start();include dirname(__DIR__).'/application/views/users/history.php';$empty=ob_get_clean();
recovery_view_check(strpos($empty,'No bookings yet')!==false && strpos($empty,'user_bookings')!==false && strpos($empty,'data-bookings-tab')===false,'An empty history offers Send a parcel without tabs.');
$confirmed = recovery_history([], ['payment_status'=>'completed','delivery_status'=>'Delivered'], [], [7=>5]);
recovery_view_check($confirmed->query('//*[@data-history-row][@data-group="past"]')->length===1, 'Delivery proof moves bookings to Past.');
recovery_view_check(history_text($confirmed,'//*[@data-history-status]') === 'Delivered', 'Confirmed delivery appears in the user booking list.');
recovery_view_check($confirmed->query('//ol[@class="bk-steps"]/li[@class="is-done"]')->length === 6, 'All six bars are complete after photo confirmation.');
recovery_view_check(history_text($confirmed, '//ol[@class="bk-steps"]/li[@aria-current="step"]') === 'Delivered', 'Final step is Delivered.');

$missed = recovery_history([], ['payment_status'=>'completed', 'delivery_status'=>'Not Received',
    'tracking_id'=>'SMB7654308', 'traveller_id'=>81, 'traveller_drop_address1'=>'Expired drop-off'], $routes, [7=>2]);
recovery_view_check(history_text($missed, '//*[@data-history-status]') === 'Parcel Not Received'
    && $missed->query('//*[@data-history-row and @data-group="past"]')->length === 1, 'Missed handover overrides trip arrival and closes into Past.');
recovery_view_check($missed->query('//template//a[contains(@href,"invoice/7")]')->length === 1
    && !$missed->query('//template//ol[@aria-label="Progress"]')->length
    && strpos($missed->query('//template')->item(0)->textContent, 'Expired drop-off') === false, 'Keep invoice without live tracking or drop-off instructions.');
echo "PASS: Bookings list, tabs, search, shared details dialog, financial actions, safe permitted details and empty state.\n";
