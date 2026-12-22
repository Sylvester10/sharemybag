<?php
defined('BASEPATH') or exit('No direct script access allowed');


class Approved_travellers_ajax extends CI_Model
{
    private $approved_user_options = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('user_read_model');
    }

    var $table = 'travellers';
    var $column_order = array(null, null, 'travellers.travel_date', null, 'travellers.fullname', 'travellers.location', 'travellers.arrival_airport', 'travellers.original_bag_space', 'travellers.status', 'travellers.date_added');
    var $column_search = array('travellers.travel_date', 'travellers.fullname', 'travellers.phone', 'travellers.alt_phone', 'travellers.email', 'travellers.location', 'travellers.arrival_airport', 'travellers.destination', 'travellers.address', 'travellers.airline', 'travellers.arrival_date', 'travellers.status', 'travellers.date_added');
    var $order = array('travellers.travel_date' => 'desc');


    private function the_query()
    {
        $search_value = datatable_search_value();
        // Referral feature suspended.
        // $this->db->select('travellers.*, users.firstname AS referrer_firstname');
        $this->db->select('travellers.*');
        $this->db->from($this->table);
        // $this->db->join('users', 'travellers.referred_by = users.username', 'left');
        ci_where_not_deleted($this->db, $this->table);
        // ci_where_not_deleted($this->db, 'users');
        $i = 0;
        foreach ($this->column_search as $item) // loop column
        {
            if ($search_value !== '') // if datatable send POST for search
            {
                if ($i === 0) // first loop
                {
                    $this->db->group_start(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $this->db->like($item, $search_value);
                } else {
                    $this->db->or_like($item, $search_value);
                }
                if (count($this->column_search) - 1 == $i) //last loop
                    $this->db->group_end(); //close bracket
            }
            $i++;
        }
        if (isset($_POST['order'])) { // here order processing
            $column = $this->column_order[(int) $_POST['order'][0]['column']] ?? null;
            if ($column) $this->db->order_by($column, strtolower($_POST['order'][0]['dir']) === 'asc' ? 'asc' : 'desc');
        } else if (isset($this->order)) {
            $order = $this->order;
            $this->db->order_by(key($order), $order[key($order)]);
        }
    }


    public function get_records($destination = null)
    {
        // This line runs the query builder that includes sorting and searching
        $this->the_query();

        $this->db->where_in('travellers.status', array('Approved', 'Unapproved'));

        if (!empty($destination)) {
            $this->db->where('travellers.destination', $destination);
        }

        if ($_POST['length'] != -1)
            $this->db->limit($_POST['length'], $_POST['start']);

        $query = $this->db->get();
        return $query->result();
    }

    public function count_all_records($destination = null)
    {
        $this->db->from('travellers');
        ci_where_not_deleted($this->db, 'travellers');
        $this->db->where_in('travellers.status', array('Approved', 'Unapproved'));

        if (!empty($destination)) {
            $this->db->where('travellers.destination', $destination);
        }
        return $this->db->count_all_results();
    }

    public function count_filtered_records($destination = null)
    {
        // Same search as get_records(), so the count matches the rows shown.
        $this->the_query();
        $this->db->where_in('travellers.status', array('Approved', 'Unapproved'));

        if (!empty($destination)) {
            $this->db->where('travellers.destination', $destination);
        }

        return $this->db->count_all_results();
    }


    public function actions($traveller)
    {
        return smb_traveller_actions($traveller);
    }


    public function options($id)
    {
        return '<button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#options' . (int) $id
            . '" aria-label="More traveller actions"><i class="las la-ellipsis-v" aria-hidden="true"></i></button>';
    }


    private function generate_bag_space_options($selected_value, $max_space)
    {
        $max_space = (int) $max_space;

        $options = '<option value="">Select</option>';
        for ($i = 1; $i <= $max_space; $i++) {
            $selected = ($i == $selected_value) ? 'selected' : '';
            $options .= '<option value="' . $i . '" ' . $selected . ' data-max-space="' . $max_space . '">' . $i . 'KG</option>';
        }

        return $options;
    }

    private function get_approved_user_options()
    {
        if ($this->approved_user_options !== null) {
            return $this->approved_user_options;
        }

        $users = $this->user_read_model->get_approved_users();
        usort($users, function ($a, $b) {
            return strcmp($a->firstname, $b->firstname);
        });

        $options = '';
        foreach ($users as $u) {
            $options .= '<option value="' . $u->id . '">' . htmlspecialchars($u->firstname . ' ' . $u->lastname . ' (' . $u->email . ')') . '</option>';
        }

        $this->approved_user_options = $options;
        return $this->approved_user_options;
    }


    public function modal_options($traveller)
    {
        $bag_space_options = $this->generate_bag_space_options($traveller->available_space, $traveller->available_space);
        $original_space = '<option selected value="' . $traveller->original_bag_space . '">' . $traveller->original_bag_space . ' KG</option>';
        foreach ((array) kilogram() as $space) {
            $original_space .= '<option value="' . $space . '">' . $space . ' KG</option>';
        }
        return smb_traveller_modals($traveller, $this->actions($traveller), $original_space, $this->get_approved_user_options(), $bag_space_options);
    }

    public function modals($traveller)
    {
        $modal_delete_confirm = modal_delete_confirm($traveller->id, $traveller->fullname, 'travellers', 'admin_travellers/delete_traveller');
        return $this->modal_options($traveller) . $modal_delete_confirm;
    }
}
