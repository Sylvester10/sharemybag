-- Display-only drop-off badge for each trip (migration 034). Safe to run more than once.
SET @add_in_person_only = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'travellers' AND COLUMN_NAME = 'in_person_only') = 0,
    'ALTER TABLE travellers ADD COLUMN in_person_only TINYINT(1) NOT NULL DEFAULT 0',
    'SELECT 1'
);
PREPARE add_in_person_only FROM @add_in_person_only;
EXECUTE add_in_person_only;
DEALLOCATE PREPARE add_in_person_only;
UPDATE migrations SET version = 34 WHERE version = 33;
