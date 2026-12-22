<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Migration_Add_parcel_handovers extends CI_Migration
{
    public function up()
    {
        if ($this->db->table_exists('parcel_handovers')) { return; }
        $this->db->query('CREATE TABLE IF NOT EXISTS parcel_handovers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    traveller_id INT NOT NULL,
    token CHAR(40) NULL,
    photo VARCHAR(100) NULL,
    photo_required TINYINT(1) NOT NULL DEFAULT 1,
    received_at DATETIME NULL,
    arrived_at DATETIME NULL,
    arrived_by INT NULL,
    UNIQUE KEY booking_traveller (booking_id, traveller_id),
    UNIQUE KEY token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        // Travellers who have already left can't take a photo, so their parcels don't need one.
        $this->db->query('INSERT IGNORE INTO parcel_handovers (booking_id, traveller_id, photo_required)
SELECT bookings.id, bookings.traveller_id, 0 FROM bookings
JOIN travellers ON travellers.id = bookings.traveller_id
WHERE travellers.travel_date < CURDATE()');
    }

    public function down()
    {
        $this->dbforge->drop_table('parcel_handovers', true);
    }
}
