<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Migration_Add_traveller_arrival_time extends CI_Migration
{
    public function up()
    {
        if ($this->db->table_exists('travellers') && !$this->db->field_exists('arrival_time', 'travellers')) {
            $this->dbforge->add_column('travellers', array(
                'arrival_time' => array('type' => 'TIME', 'null' => true, 'after' => 'arrival_date'),
            ));
        }
    }

    public function down()
    {
        if ($this->db->field_exists('arrival_time', 'travellers')) {
            $this->dbforge->drop_column('travellers', 'arrival_time');
        }
    }
}
