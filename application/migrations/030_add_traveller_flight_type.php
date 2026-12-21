<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Migration_Add_traveller_flight_type extends CI_Migration
{
    public function up()
    {
        if ($this->db->table_exists('travellers') && !$this->db->field_exists('flight_type', 'travellers')) {
            $this->dbforge->add_column('travellers', array(
                'flight_type' => array('type' => 'VARCHAR', 'constraint' => 10, 'null' => true, 'after' => 'airline'),
            ));
        }
    }

    public function down()
    {
        if ($this->db->field_exists('flight_type', 'travellers')) {
            $this->dbforge->drop_column('travellers', 'flight_type');
        }
    }
}
