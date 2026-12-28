<?php
defined('BASEPATH') or exit('Direct access to script not allowed');

class Traveller_read_model extends \MY_Model
{
    const TRAVELLER_COUNT_CACHE_TTL = 300;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'travellers';
        $this->primary_cols = array('id');
    }

    public function get_traveller_details_by_id($id)
    {
        return $this->dataById($id);
    }

    public function get_traveller_details_by_hash($hash)
    {
        return $this->dataByHash($hash);
    }

    /** Public route metadata for an already owner-scoped booking list, including past trips. */
    public function get_routes_by_ids(array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static function ($id) { return $id > 0; })));
        if (!$ids) { return []; }
        // Retain historical route labels even after a traveller is archived.
        $fields = array_flip(['id', 'location', 'destination', 'area', 'current_state', 'destination_area', 'arrival_state',
            'departure_state', 'arrival_airport', 'airline', 'flight_type', 'travel_date', 'arrival_date', 'arrival_time']);
        $routes = [];
        foreach ($this->db->where_in('id', $ids)->get($this->table)->result_array() as $row) {
            $routes[(int) $row['id']] = (object) array_intersect_key($row, $fields);
        }
        return $routes;
    }

    public function get_active_approved_travellers()
    {
        $this->db->where('status', 'Approved');
        $this->db->where('travel_date >=', date('Y-m-d'));
        $this->applyNotDeleted();
        return $this->db->get($this->table)->result();
    }

    public function count_active_approved_travellers()
    {
        $cache_key = 'travellers.summary.active_approved.' . date('Ymd');

        return $this->rememberCache($cache_key, self::TRAVELLER_COUNT_CACHE_TTL, function () {
            $this->db->where('status', 'Approved');
            $this->db->where('travel_date >=', date('Y-m-d'));
            $this->applyNotDeleted();
            return (int) $this->db->count_all_results($this->table);
        });
    }

    public function clearTravellerCountCaches()
    {
        $this->forgetCache('travellers.summary.status_counts');
        $this->forgetCache('travellers.summary.active_approved.' . date('Ymd'));
    }

    public function getTravellerStatusCountSummary()
    {
        return $this->rememberCache('travellers.summary.status_counts', self::TRAVELLER_COUNT_CACHE_TTL, function () {
            $this->db->select("
                SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) AS approved_travellers,
                SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending_travellers,
                SUM(CASE WHEN status = 'Unapproved' THEN 1 ELSE 0 END) AS unapproved_travellers
            ", false);
            $this->applyNotDeleted();
            $row = $this->db->get($this->table)->row();

            return (object) array(
                'approved_travellers' => $row ? (int) $row->approved_travellers : 0,
                'pending_travellers' => $row ? (int) $row->pending_travellers : 0,
                'unapproved_travellers' => $row ? (int) $row->unapproved_travellers : 0,
            );
        });
    }

    public function get_travellers_by_destination($destination)
    {
        $this->db->where('destination', $destination);
        $this->db->where('status', 'Approved');
        $this->db->where('available_space >=', 0);
        $this->db->where('travel_date >=', traveller_minimum_bookable_date());
        $this->applyNotDeleted();
        $this->db->order_by('travel_date', 'ASC');
        return $this->db->get($this->table)->result();
    }

    public function get_travellers_by_route($location, $destination)
    {
        $this->db->where('location', $location);
        $this->db->where('destination', $destination);
        $this->db->where('status', 'Approved');
        $this->db->where('available_space >=', 0);
        $this->db->where('travel_date >=', traveller_minimum_bookable_date());
        $this->applyNotDeleted();
        $this->db->order_by('travel_date', 'ASC');
        return $this->db->get($this->table)->result();
    }

    public function is_bookable_by_cutoff($traveller, $now = null)
    {
        return $traveller && traveller_is_bookable_by_cutoff($traveller->travel_date, $now);
    }

    public function get_booking_details_by_traveller_id($travellerId)
    {
        $confirmation = join_parcel_confirmations($this->db, 'bookings.id');
        $this->db->select("$confirmation AS confirmed_booking_id", false);
        if ($this->db->table_exists('delivery_proofs')) {
            $this->db->select('delivery_proofs.delivered_at AS proof_delivered_at');
        }
        $this->db->select('bookings.*, shipping_records.id AS shipping_record_id, shipping_records.status AS shipping_status');
        $this->db->from('bookings');
        $this->db->join('shipping_records', 'shipping_records.booking_id = bookings.id', 'left');
        $this->db->order_by('bookings.date_added', 'desc');
        $this->db->where('bookings.traveller_id', $travellerId);
        $this->db->where('bookings.payment_status', 'completed');
        $this->applyNotDeleted('bookings');
        return $this->db->get()->result();
    }

    /* Referral feature suspended.
    public function get_referrer_details($travellerId)
    {
        $this->db->select('referred_by');
        $this->db->from($this->table);
        $this->db->where('id', $travellerId);
        $this->applyNotDeleted();
        $traveller = $this->db->get()->row();

        if (!$traveller || !$traveller->referred_by) {
            return null;
        }

        $this->db->select('*');
        $this->db->from('users');
        $this->db->where('username', $traveller->referred_by);
        $this->applyNotDeleted('users');
        return $this->db->get()->row();
    }
    */
}
