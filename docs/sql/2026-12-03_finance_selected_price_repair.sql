-- Finance repair: selected_price on bookings where an admin added a parcel item
-- but selected_price kept only the first item's price.
--
-- Each UPDATE only changes the row if it still holds the value from the export
-- (id AND current selected_price must match), so running it twice is harmless
-- and a booking that has changed since the export is left alone.
--
-- Bookings 511, 512, 437, 302, 294 need no data change: their selected_price is
-- already correct; the code fix adds their special/legacy fee on the finance page.
-- Booking 478 is not touched: its traveller payout (10.00 for 1KG) needs a manual check.

START TRANSACTION;

-- 1. Preview (should list 6 rows with old -> new)
SELECT id, tracking_id, selected_price AS old_price,
       CASE id WHEN 716 THEN 42.00 WHEN 633 THEN 35.00 WHEN 629 THEN 17.98
               WHEN 592 THEN 35.00 WHEN 588 THEN 48.99 WHEN 523 THEN 251.72 END AS new_price
FROM bookings
WHERE (id, selected_price) IN ((716, 14.00), (633, 21.00), (629, 8.99), (592, 21.00), (588, 6.99), (523, 98.89));

-- 2. Repair
UPDATE bookings SET selected_price = 42.00  WHERE id = 716 AND tracking_id = 'SMBM5XZFU2' AND selected_price = 14.00;
UPDATE bookings SET selected_price = 35.00  WHERE id = 633 AND tracking_id = 'SMBJC53Z5X' AND selected_price = 21.00;
UPDATE bookings SET selected_price = 17.98  WHERE id = 629 AND tracking_id = 'SMBWHLUH0H' AND selected_price = 8.99;
UPDATE bookings SET selected_price = 35.00  WHERE id = 592 AND tracking_id = 'SMB57WI7TA' AND selected_price = 21.00;
UPDATE bookings SET selected_price = 48.99  WHERE id = 588 AND tracking_id = 'SMBZCMDHWF' AND selected_price = 6.99;
UPDATE bookings SET selected_price = 251.72 WHERE id = 523 AND tracking_id = 'SMBW814ZBM' AND selected_price = 98.89;

-- 3. Check (should list the same 6 rows with the new prices)
SELECT id, tracking_id, selected_price, traveller_commission
FROM bookings WHERE id IN (716, 633, 629, 592, 588, 523);

-- If step 3 looks right:
COMMIT;
-- If anything looks wrong, run ROLLBACK; instead of COMMIT;
