-- Several photos per parcel link (matches migration 033). Safe to run more than once. Run 033 and 034 first.
CREATE TABLE IF NOT EXISTS parcel_photos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    handover_id INT UNSIGNED NOT NULL,
    photo VARCHAR(100) NOT NULL,
    photo_hash CHAR(32) NOT NULL,
    items TEXT NOT NULL,
    received_at DATETIME NOT NULL,
    UNIQUE KEY handover_photo (handover_id, photo_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
UPDATE migrations SET version = 33 WHERE version = 32;
