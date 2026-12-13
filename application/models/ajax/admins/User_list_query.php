<?php
defined('BASEPATH') or exit('No direct script access allowed');

trait User_list_query
{
    private function user_scope()
    {
        $this->db->from('users');
        ci_where_not_deleted($this->db, 'users');
        if ($this->verification_scope !== null) {
            $this->db->where('is_verified', $this->verification_scope);
        }
    }

    private function filtered_users()
    {
        $this->user_scope();
        $country = $this->input->post('country');
        if (is_string($country) && $country !== '') $this->db->where('country', $country);
        $verification = $this->input->post('verification');
        if ($this->verification_scope === null && in_array($verification, array(strval(VERIFY_NONE), strval(VERIFY_PENDING), strval(VERIFY_APPROVED)), true)) {
            $this->db->where('is_verified', (int) $verification);
        }
        $search = datatable_search_value();
        if ($search !== '') {
            $this->db->group_start();
            $this->db->like('firstname', $search);
            foreach (array('lastname', 'number', 'email', 'country', 'address', 'account_status', 'last_login', 'date_registered') as $field) {
                $this->db->or_like($field, $search);
            }
            $this->db->group_end();
        }
    }

    public function get_records()
    {
        $this->filtered_users();
        $columns = array(null, null, 'firstname', 'email', 'country');
        if (get_instance()->get_admin_role() !== 'customer_support') $columns[] = null;
        $columns = array_merge($columns, array('is_verified', 'account_status', 'last_login', 'date_registered'));
        $order = $_POST['order'][0] ?? array();
        $column = $columns[(int) ($order['column'] ?? -1)] ?? 'date_registered';
        $this->db->order_by($column, ($order['dir'] ?? '') === 'asc' ? 'asc' : 'desc');
        $this->db->order_by('id', 'desc');
        if ((int) $_POST['length'] !== -1) $this->db->limit((int) $_POST['length'], (int) $_POST['start']);
        return $this->db->get()->result();
    }

    public function count_filtered_records()
    {
        $this->filtered_users();
        return $this->db->count_all_results();
    }

    public function count_all_records()
    {
        $this->user_scope();
        return $this->db->count_all_results();
    }
}
