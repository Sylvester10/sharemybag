-- One admin-confirmed delivery per booking. Never expose the JPEG in a public query.
CREATE TABLE IF NOT EXISTS delivery_proofs (
    booking_id INT UNSIGNED NOT NULL PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    delivered_at DATETIME NOT NULL,
    photo_base64 MEDIUMTEXT CHARACTER SET ascii NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
UPDATE migrations SET version = 35 WHERE version = 34;
