-- Royal Mail delivery, Nigeria to UK (matches migration 032). Safe to run more than once. Run 033 first.
SET @add_rm_service = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bookings' AND COLUMN_NAME = 'royal_mail_service') = 0,
    'ALTER TABLE bookings ADD COLUMN royal_mail_service VARCHAR(20) NULL AFTER insurance',
    'SELECT 1'
);
PREPARE add_rm_service FROM @add_rm_service;
EXECUTE add_rm_service;
DEALLOCATE PREPARE add_rm_service;
SET @add_rm_fee = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bookings' AND COLUMN_NAME = 'royal_mail_fee') = 0,
    'ALTER TABLE bookings ADD COLUMN royal_mail_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER royal_mail_service',
    'SELECT 1'
);
PREPARE add_rm_fee FROM @add_rm_fee;
EXECUTE add_rm_fee;
DEALLOCATE PREPARE add_rm_fee;
-- Created last: the booking page offers Royal Mail as soon as this table has prices.
CREATE TABLE IF NOT EXISTS royal_mail_rates (
    service VARCHAR(20) NOT NULL,
    max_kg INT NOT NULL,
    price DECIMAL(8,2) NOT NULL,
    updated_by INT NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (service, max_kg)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO royal_mail_rates (service, max_kg, price) VALUES
    ('tracked_24', 2, 5.30), ('tracked_24', 10, 9.30), ('tracked_24', 15, 19.80),
    ('special', 2, 16.05), ('special', 10, 22.95);
UPDATE migrations SET version = 32 WHERE version = 31;
