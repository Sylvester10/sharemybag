-- Direct or transit flight for travellers (matches migration 030). Safe to run more than once.
SET @add_flight_type = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'travellers' AND COLUMN_NAME = 'flight_type') = 0,
    'ALTER TABLE travellers ADD COLUMN flight_type VARCHAR(10) NULL AFTER airline',
    'SELECT 1'
);
PREPARE add_flight_type FROM @add_flight_type;
EXECUTE add_flight_type;
DEALLOCATE PREPARE add_flight_type;
UPDATE migrations SET version = 30 WHERE version = 29;
