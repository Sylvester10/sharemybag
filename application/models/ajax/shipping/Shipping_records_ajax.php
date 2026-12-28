<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Shipping_records_ajax extends CI_Model
{
    private $table = 'shipping_records';
    private $column_order = array(
        null,
        'shipping_records.status',
        'bookings.tracking_id',
        'shipping_records.courier',
        'bookings.user_fullname',
        'bookings.traveller_name',
        'shipping_records.pickup_address',
        'display_country',
        'shipping_records.date_added',
        'shipping_records.staff_name',
    );
    private $column_search = array(
        'bookings.tracking_id',
        'shipping_records.staff_name',
        'admins.role',
        'bookings.user_fullname',
        'users.number',
        'bookings.user_email',
        'bookings.traveller_name',
        'bookings.traveller_email',
        'shipping_records.pickup_address',
        'shipping_records.dropoff_address',
        'shipping_records.pickup_country',
        'shipping_records.courier',
        'shipping_records.carrier_tracking_id',
        'shipping_records.status',
    );
    private $order = array('shipping_records.date_added' => 'desc');

    private function the_query()
    {
        $hasProofTable = $this->db->table_exists('delivery_proofs');
        if ($hasProofTable) {
            $this->db->select('delivery_proofs.delivered_at')
                ->join('delivery_proofs', 'delivery_proofs.booking_id = shipping_records.booking_id', 'left');
        }
        $search_value = datatable_search_value();

        $this->db->select('
            bookings.id AS booking_id,
            bookings.user_fullname,
            bookings.user_email,
            users.number AS user_phone,
            bookings.traveller_name,
            bookings.traveller_contact,
            bookings.traveller_email,
            bookings.agent_name,
            bookings.agent_phone,
            bookings.agent_email,
            bookings.agent_address,
            bookings.agent_locality,
            bookings.agent_postcode,
            bookings.receiver_name,
            bookings.receiver_phone,
            bookings.receiver_email,
            bookings.receiver_address,
            bookings.receiver_locality,
            bookings.receiver_postcode,
            bookings.tracking_id,
            bookings.delivery_status AS booking_delivery_status,
            bookings.date_added AS booking_date_added,
            shipping_records.id AS shipping_record_id,
            shipping_records.carrier_tracking_id,
            shipping_records.pickup_address,
            shipping_records.dropoff_address,
            shipping_records.pickup_country,
            shipping_records.courier,
            shipping_records.staff_name,
            admins.role AS staff_role,
            shipping_records.status,
            shipping_records.date_added
        ');
        $country = $this->country_expression();
        $this->db->select($country . ' AS display_country', false);
        $this->records_scope();

        $country_filter = $_POST['shipping_country'] ?? '';
        if (is_string($country_filter) && $country_filter !== '') {
            $this->db->where($country . ' = ' . $this->db->escape($country_filter), null, false);
        }

        $status = $_POST['shipping_status'] ?? '';
        $status_column = "LOWER(TRIM(COALESCE(shipping_records.status, '')))";
        $active_statuses = array('in transit', 'completed', 'delivered');
        if ($status === 'Delivered') {
            $this->db->where($hasProofTable ? 'delivery_proofs.booking_id IS NOT NULL' : '1 = 0', null, false);
        } elseif (in_array($status, shipping_status_creation_options(), true)) {
            if ($hasProofTable) { $this->db->where('delivery_proofs.booking_id IS NULL', null, false); }
            if ($status === 'Awaiting Collection') {
                $this->db->where_not_in($status_column, $active_statuses);
            } else {
                $this->db->where_in($status_column, $active_statuses);
            }
        }

        $i = 0;
        foreach ($this->column_search as $item) {
            if ($search_value !== '') {
                if ($i === 0) {
                    $this->db->group_start();
                    $this->db->like($item, $search_value);
                } else {
                    $this->db->or_like($item, $search_value);
                }
                if (count($this->column_search) - 1 == $i) {
                    $this->db->group_end();
                }
            }
            $i++;
        }

        if (isset($_POST['order']['0']['column'], $_POST['order']['0']['dir'])) {
            $order_column_index = (int) $_POST['order']['0']['column'];
            $order_direction = strtolower($_POST['order']['0']['dir']) === 'asc' ? 'asc' : 'desc';
            if (isset($this->column_order[$order_column_index]) && $this->column_order[$order_column_index] !== null) {
                $this->db->order_by($this->column_order[$order_column_index], $order_direction);
            }
        } else {
            $order = $this->order;
            $this->db->order_by(key($order), $order[key($order)]);
        }
    }

    public function get_records()
    {
        $this->the_query();
        $length = isset($_POST['length']) ? (int) $_POST['length'] : 10;
        $start = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        if ($length !== -1) {
            $this->db->limit($length, $start);
        }
        return $this->db->get()->result();
    }

    public function count_filtered_records()
    {
        $this->the_query();
        return $this->db->count_all_results();
    }

    public function count_all_records()
    {
        $this->records_scope();
        return $this->db->count_all_results();
    }

    public function country_options()
    {
        $this->records_scope();
        $this->db->distinct()->select($this->country_expression() . ' AS display_country', false);
        $countries = array_column($this->db->order_by('display_country')->get()->result_array(), 'display_country');
        return array_combine($countries, $countries);
    }

    private function records_scope()
    {
        $this->db->from($this->table);
        $this->db->join('bookings', 'bookings.id = shipping_records.booking_id', 'inner');
        $this->db->join('users', 'users.id = bookings.user_id', 'left');
        $this->db->join('admins', 'admins.id = shipping_records.staff_admin_id', 'left');
        ci_where_not_deleted($this->db, 'bookings');
        ci_where_not_deleted($this->db, 'users');
        $this->db->where('bookings.payment_status', 'completed');
    }

    private function country_expression()
    {
        // Older records without a saved country are displayed using the booking's pickup details.
        $countries = array(
            'Canada' => array('canada', 'toronto', 'calgary', 'ottawa'),
            'United Kingdom' => array('uk', 'united kingdom', 'england', 'london', 'manchester'),
        );
        $expression = "CASE WHEN TRIM(COALESCE(shipping_records.pickup_country, '')) <> '' THEN TRIM(shipping_records.pickup_country)";
        foreach ($countries as $country => $terms) {
            $matches = array();
            foreach (array('bookings.agent_address', 'bookings.agent_locality') as $column) {
                foreach ($terms as $term) {
                    $matches[] = "LOWER($column) LIKE '%$term%'";
                }
            }
            $expression .= ' WHEN ' . implode(' OR ', $matches) . " THEN '$country'";
        }
        return $expression . " ELSE 'Nigeria' END";
    }
}
