<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Migration_Add_delivery_proofs extends CI_Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS delivery_proofs (
            booking_id INT UNSIGNED NOT NULL PRIMARY KEY,
            admin_id INT UNSIGNED NOT NULL,
            delivered_at DATETIME NOT NULL,
            photo_base64 MEDIUMTEXT CHARACTER SET ascii NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function down()
    {
        $this->dbforge->drop_table('delivery_proofs', true);
    }
}
