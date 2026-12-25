<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Migration_Add_parcel_photos extends CI_Migration
{
    public function up()
    {
        $this->db->query('CREATE TABLE IF NOT EXISTS parcel_photos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    handover_id INT UNSIGNED NOT NULL,
    photo VARCHAR(100) NOT NULL,
    photo_hash CHAR(32) NOT NULL,
    items TEXT NOT NULL,
    received_at DATETIME NOT NULL,
    UNIQUE KEY handover_photo (handover_id, photo_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    public function down()
    {
        $this->dbforge->drop_table('parcel_photos', true);
    }
}
