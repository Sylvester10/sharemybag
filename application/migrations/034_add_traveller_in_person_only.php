<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Migration_Add_traveller_in_person_only extends CI_Migration
{
    public function up()
    {
        if ($this->db->table_exists('travellers') && !$this->db->field_exists('in_person_only', 'travellers')) {
            $this->dbforge->add_column('travellers', array(
                'in_person_only' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'null' => false),
            ));
        }
    }

    public function down()
    {
        if ($this->db->field_exists('in_person_only', 'travellers')) {
            $this->dbforge->drop_column('travellers', 'in_person_only');
        }
    }
}
