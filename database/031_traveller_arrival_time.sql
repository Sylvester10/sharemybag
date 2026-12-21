-- Estimated arrival time for travellers (matches migration 029). Safe to run more than once.
SET @add_arrival_time = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'travellers' AND COLUMN_NAME = 'arrival_time') = 0,
    'ALTER TABLE travellers ADD COLUMN arrival_time TIME NULL AFTER arrival_date',
    'SELECT 1'
);
PREPARE add_arrival_time FROM @add_arrival_time;
EXECUTE add_arrival_time;
DEALLOCATE PREPARE add_arrival_time;
UPDATE migrations SET version = 29 WHERE version = 28;
