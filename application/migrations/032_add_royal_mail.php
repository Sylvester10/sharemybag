<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Migration_Add_royal_mail extends CI_Migration
{
    public function up()
    {
        if (!$this->db->field_exists('royal_mail_service', 'bookings')) {
            $this->db->query('ALTER TABLE bookings ADD COLUMN royal_mail_service VARCHAR(20) NULL AFTER insurance');
        }
        if (!$this->db->field_exists('royal_mail_fee', 'bookings')) {
            $this->db->query('ALTER TABLE bookings ADD COLUMN royal_mail_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER royal_mail_service');
        }
        // Created last: the booking page offers Royal Mail as soon as this table has prices.
        $this->db->query('CREATE TABLE IF NOT EXISTS royal_mail_rates (
    service VARCHAR(20) NOT NULL,
    max_kg INT NOT NULL,
    price DECIMAL(8,2) NOT NULL,
    updated_by INT NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (service, max_kg)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->db->query("INSERT IGNORE INTO royal_mail_rates (service, max_kg, price) VALUES
    ('tracked_24', 2, 5.30), ('tracked_24', 10, 9.30), ('tracked_24', 15, 19.80),
    ('special', 2, 16.05), ('special', 10, 22.95)");
    }

    public function down()
    {
        $this->dbforge->drop_table('royal_mail_rates', true);
        foreach (array('royal_mail_fee', 'royal_mail_service') as $column) {
            if ($this->db->field_exists($column, 'bookings')) { $this->dbforge->drop_column('bookings', $column); }
        }
    }
}
