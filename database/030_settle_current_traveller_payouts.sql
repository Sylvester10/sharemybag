-- Owner-requested one-time settlement of ALL current outstanding traveller payouts.
-- Back up the live database, then paste this ENTIRE file into phpMyAdmin SQL.
-- Scope: the finance card's paid bookings at first execution, INCLUDING upcoming trips.
-- This records the owner's paid declaration; it does not transfer money or send email.
-- Earlier payout history, booking payment status, trip dates and shipping stay unchanged.
-- New bookings/commission increases remain outstanding. Re-running this batch cannot settle them.
-- No dependency on SQL029, traveller names, travel dates or a same-day deployment window.
-- Application migration version remains unchanged.
USE `u543551821_sharemybag`;

CREATE TABLE IF NOT EXISTS traveller_payout_reconciliations (
    operation_key VARCHAR(100) NOT NULL,
    cutoff_date DATE NOT NULL,
    status VARCHAR(16) NOT NULL,
    snapshot_booking_id INT DEFAULT NULL,
    audit_snapshot LONGTEXT DEFAULT NULL,
    applied_at DATETIME DEFAULT NULL,
    PRIMARY KEY (operation_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP PROCEDURE IF EXISTS smb_030_settle_current_payouts;
DELIMITER $$
CREATE PROCEDURE smb_030_settle_current_payouts()
settlement: BEGIN
    DECLARE v_done TINYINT DEFAULT 0;
    DECLARE v_count INT DEFAULT 0;
    DECLARE v_status VARCHAR(16) DEFAULT NULL;
    DECLARE v_highwater INT DEFAULT 0;
    DECLARE v_booking INT;
    DECLARE v_traveller INT;
    DECLARE v_current_traveller INT;
    DECLARE v_reference VARCHAR(50);
    DECLARE v_name VARCHAR(100);
    DECLARE v_archived DATETIME;
    DECLARE v_currency_raw VARCHAR(100);
    DECLARE v_currency CHAR(3);
    DECLARE v_letter_index INT;
    DECLARE v_letter_code INT;
    DECLARE v_commission_raw VARCHAR(100);
    DECLARE v_commission_wide DECIMAL(16,2);
    DECLARE v_commission DECIMAL(12,2);
    DECLARE v_paid DECIMAL(20,2);
    DECLARE v_owing DECIMAL(12,2);
    DECLARE v_recorded DATETIME;
    DECLARE v_message VARCHAR(128);
    DECLARE v_cohort LONGTEXT DEFAULT '[]';
    DECLARE v_settled LONGTEXT DEFAULT '[]';
    DECLARE v_archived_bookings LONGTEXT DEFAULT '[]';
    DECLARE v_gbp DECIMAL(24,2) DEFAULT 0;
    DECLARE v_cad DECIMAL(24,2) DEFAULT 0;
    DECLARE booking_rows CURSOR FOR
        SELECT b.id,b.traveller_id,t.id,b.tracking_id,
            LEFT(COALESCE(NULLIF(t.fullname,''),CONCAT('Traveller #',b.traveller_id)),100),t.deleted_at,
            COALESCE(CAST(b.currency AS CHAR),''),CAST(b.traveller_commission AS CHAR)
        FROM bookings b LEFT JOIN travellers t ON t.id=b.traveller_id
        WHERE b.id<=v_highwater AND b.deleted_at IS NULL AND b.payment_status='completed'
            AND (LOWER(COALESCE(b.payment_method,'')) IN ('paystack','stripe','offline','bank') OR b.payment_method IS NULL)
        ORDER BY b.id FOR UPDATE;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done=1;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        DROP TEMPORARY TABLE IF EXISTS smb_030_payout_snapshot;
        RESIGNAL;
    END;

    SELECT COUNT(*) INTO v_count FROM information_schema.TABLES
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN
        ('bookings','travellers','traveller_payout_opening_balances','traveller_payouts','traveller_payout_items','traveller_payout_reconciliations')
        AND ENGINE='InnoDB';
    IF v_count<>6 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='SMB_030_PAYOUT_SCHEMA_AND_INNODB_REQUIRED';
    END IF;
    START TRANSACTION;
    INSERT IGNORE INTO traveller_payout_reconciliations (operation_key,cutoff_date,status)
    VALUES ('owner-settle-all:2026-12-02',DATE(UTC_TIMESTAMP()+INTERVAL 1 HOUR),'pending');
    SELECT status INTO v_status FROM traveller_payout_reconciliations
    WHERE operation_key='owner-settle-all:2026-12-02' FOR UPDATE;
    IF v_status='applied' THEN
        COMMIT;
        SELECT 'already_applied' AS settlement_status,
            'Original settlement preserved. Later bookings or increases were not marked paid.' AS message,
            audit_snapshot FROM traveller_payout_reconciliations WHERE operation_key='owner-settle-all:2026-12-02';
        LEAVE settlement;
    END IF;
    IF v_status IS NULL OR v_status<>'pending' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='SMB_030_SETTLEMENT_STATE_REQUIRES_REVIEW';
    END IF;
    SELECT COUNT(*),MIN(status) INTO v_count,v_status FROM traveller_payout_opening_balances WHERE id=1 FOR UPDATE;
    IF v_count<>1 OR v_status<>'applied' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='SMB_030_APPLY_PAYOUT_OPENING_028_FIRST';
    END IF;
    SELECT COUNT(*) INTO v_count FROM traveller_payouts WHERE operation_key LIKE 'settle-all:2026-12-02:%';
    IF v_count<>0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='SMB_030_EXISTING_BATCH_HEADERS_REQUIRE_REVIEW';
    END IF;
    SELECT COALESCE(MAX(id),0) INTO v_highwater FROM bookings;
    SET v_recorded=UTC_TIMESTAMP();
    CREATE TEMPORARY TABLE smb_030_payout_snapshot (
        booking_id INT PRIMARY KEY,booking_reference VARCHAR(50),traveller_id INT NOT NULL,
        traveller_name VARCHAR(100) NOT NULL,currency CHAR(3) NOT NULL,
        commission DECIMAL(12,2) NOT NULL,owing DECIMAL(12,2) NOT NULL
    ) ENGINE=InnoDB;
    SET v_done=0;
    OPEN booking_rows;
    booking_loop: LOOP
        FETCH booking_rows INTO v_booking,v_traveller,v_current_traveller,v_reference,v_name,v_archived,v_currency_raw,v_commission_raw;
        IF v_done=1 THEN LEAVE booking_loop; END IF;
        IF v_traveller IS NULL OR v_traveller<=0 OR v_current_traveller IS NULL THEN
            SET v_message=CONCAT('SMB_030_BOOKING_',v_booking,'_MISSING_TRAVELLER_REQUIRES_REVIEW');
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT=v_message;
        END IF;
        -- Match PHP trim() rather than trimming only ordinary spaces.
        WHILE CHAR_LENGTH(v_currency_raw)>0 AND ASCII(LEFT(v_currency_raw,1)) IN (0,9,10,11,13,32) DO
            SET v_currency_raw=SUBSTRING(v_currency_raw,2);
        END WHILE;
        WHILE CHAR_LENGTH(v_currency_raw)>0 AND ASCII(RIGHT(v_currency_raw,1)) IN (0,9,10,11,13,32) DO
            SET v_currency_raw=LEFT(v_currency_raw,CHAR_LENGTH(v_currency_raw)-1);
        END WHILE;
        -- ASCII checks avoid collation/Unicode folding and binary-regexp engine differences.
        SET v_letter_index=1;
        WHILE v_letter_index<=CHAR_LENGTH(v_currency_raw) DO
            SET v_letter_code=ASCII(SUBSTRING(v_currency_raw,v_letter_index,1));
            IF NOT (v_letter_code BETWEEN 65 AND 90 OR v_letter_code BETWEEN 97 AND 122) THEN
                SET v_message=CONCAT('SMB_030_BOOKING_',v_booking,'_UNSUPPORTED_CURRENCY_REQUIRES_REVIEW');
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT=v_message;
            END IF;
            SET v_letter_index=v_letter_index+1;
        END WHILE;
        SET v_currency=CASE WHEN CAST(UPPER(v_currency_raw) AS BINARY) IN
            (CAST('' AS BINARY),CAST('GBP' AS BINARY),CAST('POU' AS BINARY),CAST('POUND' AS BINARY),CAST('POUNDS' AS BINARY)) THEN 'GBP'
            WHEN CAST(UPPER(v_currency_raw) AS BINARY) IN
            (CAST('CAD' AS BINARY),CAST('DOLLAR' AS BINARY),CAST('DOLLARS' AS BINARY)) THEN 'CAD' ELSE NULL END;
        IF v_currency IS NULL THEN
            SET v_message=CONCAT('SMB_030_BOOKING_',v_booking,'_UNSUPPORTED_CURRENCY_REQUIRES_REVIEW');
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT=v_message;
        END IF;
        -- Do not trim commission: the finance model rejects whitespace/malformed values.
        IF v_commission_raw IS NULL OR v_commission_raw REGEXP '[^0-9.]'
            OR v_commission_raw NOT REGEXP '^[0-9]{1,14}([.][0-9]{1,2})?$' THEN
            SET v_message=CONCAT('SMB_030_BOOKING_',v_booking,'_COMMISSION_OR_LEDGER_LIMIT_REQUIRES_REVIEW');
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT=v_message;
        END IF;
        SET v_commission_wide=CAST(v_commission_raw AS DECIMAL(16,2));
        IF v_commission_wide>9999999999.99 THEN
            SET v_message=CONCAT('SMB_030_BOOKING_',v_booking,'_COMMISSION_OR_LEDGER_LIMIT_REQUIRES_REVIEW');
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT=v_message;
        END IF;
        SET v_commission=v_commission_wide;
        SELECT COUNT(*) INTO v_count FROM traveller_payout_items
        WHERE booking_id=v_booking AND traveller_id=v_traveller
            AND (CAST(currency AS BINARY) NOT IN (CAST('GBP' AS BINARY),CAST('CAD' AS BINARY)) OR amount<0) FOR UPDATE;
        IF v_count<>0 THEN
            SET v_message=CONCAT('SMB_030_BOOKING_',v_booking,'_EXISTING_ALLOCATIONS_REQUIRE_REVIEW');
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT=v_message;
        END IF;
        -- A locking current read sees payouts committed after an earlier repeatable-read snapshot.
        SELECT COALESCE(SUM(amount),0) INTO v_paid FROM traveller_payout_items
        WHERE booking_id=v_booking AND traveller_id=v_traveller
            AND CAST(currency AS BINARY)=CAST(v_currency AS BINARY) FOR UPDATE;
        IF v_paid>99999999999999.99 THEN
            SET v_message=CONCAT('SMB_030_BOOKING_',v_booking,'_EXISTING_ALLOCATION_TOTAL_REQUIRES_REVIEW');
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT=v_message;
        END IF;
        SET v_owing=GREATEST(v_commission-v_paid,0);
        INSERT INTO smb_030_payout_snapshot VALUES (v_booking,v_reference,v_traveller,v_name,v_currency,v_commission,v_owing);
        SET v_cohort=JSON_ARRAY_APPEND(v_cohort,'$',v_booking);
        IF v_owing>0 THEN SET v_settled=JSON_ARRAY_APPEND(v_settled,'$',v_booking); END IF;
        IF v_archived IS NOT NULL THEN SET v_archived_bookings=JSON_ARRAY_APPEND(v_archived_bookings,'$',v_booking); END IF;
    END LOOP;
    CLOSE booking_rows;
    SELECT COUNT(*) INTO v_count FROM (
        SELECT traveller_id,currency FROM smb_030_payout_snapshot GROUP BY traveller_id,currency
        HAVING SUM(owing)>999999999999.99
    ) overflowing_groups;
    IF v_count>0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='SMB_030_GROUP_AMOUNT_EXCEEDS_LEDGER_LIMIT'; END IF;
    -- Currency totals are reported in the audit; do not silently overflow them.
    SELECT COALESCE(SUM(CASE WHEN currency='GBP' THEN owing ELSE 0 END),0),
        COALESCE(SUM(CASE WHEN currency='CAD' THEN owing ELSE 0 END),0) INTO v_gbp,v_cad FROM smb_030_payout_snapshot;
    INSERT INTO traveller_payouts (operation_key,opening_balance_id,traveller_id,traveller_name,currency,amount,source,admin_id,paid_at,recorded_at,note)
    SELECT CONCAT('settle-all:2026-12-02:',traveller_id,':',currency),NULL,traveller_id,MAX(traveller_name),currency,SUM(owing),
        'owner_reconciliation',NULL,NULL,v_recorded,
        'Owner requested all outstanding traveller commissions on current paid bookings to be recorded paid at first execution, including upcoming trips. Actual bank payment date unknown; no funds transferred.'
    FROM smb_030_payout_snapshot WHERE owing>0 GROUP BY traveller_id,currency;
    INSERT INTO traveller_payout_items (payout_id,booking_id,booking_reference,traveller_id,currency,commission_snapshot,amount)
    SELECT p.id,s.booking_id,s.booking_reference,s.traveller_id,s.currency,s.commission,s.owing
    FROM smb_030_payout_snapshot s INNER JOIN traveller_payouts p
        ON CAST(p.operation_key AS BINARY)=CAST(CONCAT('settle-all:2026-12-02:',s.traveller_id,':',s.currency) AS BINARY)
    WHERE s.owing>0;
    UPDATE traveller_payout_reconciliations SET status='applied',snapshot_booking_id=v_highwater,applied_at=v_recorded,
        audit_snapshot=JSON_OBJECT('requested_on','2026-12-02','recorded_at_utc',v_recorded,
            'scope','All finance-eligible paid bookings at first execution, including upcoming trips. No later reclassification.',
            'basis','Owner declaration that current outstanding traveller payouts should be recorded as paid; actual bank dates unknown.',
            'snapshot_booking_id',v_highwater,'snapshot_booking_ids',JSON_EXTRACT(v_cohort,'$'),
            'settled_booking_ids',JSON_EXTRACT(v_settled,'$'),'archived_traveller_booking_ids',JSON_EXTRACT(v_archived_bookings,'$'),
            'settled_totals',JSON_OBJECT('GBP',CAST(v_gbp AS CHAR),'CAD',CAST(v_cad AS CHAR)))
    WHERE operation_key='owner-settle-all:2026-12-02';
    COMMIT;
    DROP TEMPORARY TABLE smb_030_payout_snapshot;
    SELECT 'applied' AS settlement_status,JSON_LENGTH(v_settled) AS bookings_recorded_paid,
        v_gbp AS gbp_recorded_paid,v_cad AS cad_recorded_paid,
        'Snapshot settled. Refresh Finances; later bookings or changes can create a new outstanding balance.' AS message;
END$$
DELIMITER ;
CALL smb_030_settle_current_payouts();
DROP PROCEDURE IF EXISTS smb_030_settle_current_payouts;
