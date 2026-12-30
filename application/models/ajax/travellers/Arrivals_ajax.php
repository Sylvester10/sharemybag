<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Arrivals_ajax extends CI_Model
{
    private $column_order = array(
        null,
        'travellers.arrival_date',
        'travellers.fullname',
        'travellers.destination',
        'booking_count',
        'arrival_lifecycle',
    );

    private $column_search = array(
        'travellers.fullname',
        'travellers.phone',
        'travellers.alt_phone',
        'travellers.email',
        'travellers.location',
        'travellers.current_state',
        'travellers.destination',
        'travellers.arrival_state',
        'travellers.arrival_airport',
        'bookings.tracking_id',
        'bookings.user_fullname',
    );

    private function buildEligibleQuery($includeSearch = true)
    {
        $this->db->from('travellers');
        $this->db->join('bookings', 'bookings.traveller_id = travellers.id', 'inner');
        $this->db->join('shipping_records', 'shipping_records.booking_id = bookings.id', 'left');
        if ($this->db->table_exists('historical_delivery_confirmations')) {
            $this->db->join('historical_delivery_confirmations', 'historical_delivery_confirmations.booking_id = bookings.id', 'left');
        }
        if ($this->db->table_exists('delivery_proofs')) {
            $this->db->join('delivery_proofs', 'delivery_proofs.booking_id = bookings.id', 'left');
        }
        ci_where_not_deleted($this->db, 'travellers');
        ci_where_not_deleted($this->db, 'bookings');
        $this->db->where('travellers.travel_date <', date('Y-m-d'));
        $this->db->where('bookings.payment_status', 'completed');

        $destination = trim((string) $this->input->post('destination', true));
        if ($destination !== '') {
            $this->db->where('travellers.destination', $destination);
        }

        if (!$includeSearch) {
            return;
        }

        $searchValue = datatable_search_value();
        if ($searchValue === '') {
            return;
        }

        // Search the grouped traveller without excluding their other bookings
        // from the shipping totals used for lifecycle and Action button color.
        $pattern = "'%" . $this->db->escape_like_str($searchValue) . "%'";
        $matches = array();
        foreach ($this->column_search as $column) {
            $matches[] = "MAX(CASE WHEN {$column} LIKE {$pattern} ESCAPE '!' THEN 1 ELSE 0 END) = 1";
        }
        $this->db->having('(' . implode(' OR ', $matches) . ')', null, false);
    }

    private function lifecycleSelect()
    {
        // A confirmed direct handoff needs no further shipping arrangement.
        $status = $this->db->table_exists('delivery_proofs')
            ? "CASE WHEN delivery_proofs.booking_id IS NOT NULL THEN 'Completed' ELSE shipping_records.status END"
            : 'shipping_records.status';
        $arranged = $this->db->table_exists('delivery_proofs')
            ? 'COALESCE(shipping_records.id, delivery_proofs.booking_id)' : 'shipping_records.id';
        if ($this->db->table_exists('historical_delivery_confirmations')) {
            $status = "CASE WHEN historical_delivery_confirmations.booking_id IS NOT NULL THEN 'Completed' ELSE $status END";
            $arranged = "COALESCE($arranged, historical_delivery_confirmations.booking_id)";
        }
        $required = "COUNT(DISTINCT CASE WHEN COALESCE(bookings.delivery_status, '') <> 'Not Received' THEN bookings.id END)";
        $shippingCount = "COUNT(DISTINCT CASE WHEN $arranged IS NOT NULL THEN bookings.id END)";
        return "
            COUNT(DISTINCT bookings.id) AS booking_count,
            $required AS required_count,
            SUM(COALESCE(bookings.selected_space, 0)) AS booked_kg,
            $shippingCount AS shipping_count,
            COUNT(DISTINCT CASE WHEN ($status) = 'Awaiting Collection' THEN bookings.id END) AS awaiting_collection_count,
            COUNT(DISTINCT CASE WHEN ($status) = 'In Transit' THEN bookings.id END) AS in_transit_count,
            COUNT(DISTINCT CASE WHEN ($status) = 'Completed' THEN bookings.id END) AS completed_shipping_count,
            CASE
                WHEN $required = 0 THEN 'Cleared'
                WHEN $shippingCount = 0 THEN 'Needs Shipping'
                WHEN $shippingCount < $required THEN 'Partially Arranged'
                WHEN COUNT(DISTINCT CASE WHEN ($status) IN ('In Transit', 'Completed') THEN bookings.id END)
                    = $required THEN 'Cleared'
                ELSE 'Fully Arranged'
            END AS arrival_lifecycle
        ";
    }

    private function applyLifecycleFilter()
    {
        $lifecycle = trim((string) $this->input->post('lifecycle', true));
        $allowed = array('Needs Shipping', 'Partially Arranged', 'Fully Arranged', 'Cleared');
        if (in_array($lifecycle, $allowed, true)) {
            $this->db->having('arrival_lifecycle', $lifecycle);
        }
    }

    public function get_records()
    {
        $this->db->select('travellers.*, ' . $this->lifecycleSelect(), false);
        $this->buildEligibleQuery(true);
        $this->db->group_by('travellers.id');
        $this->applyLifecycleFilter();

        if (isset($_POST['order'][0]['column'], $_POST['order'][0]['dir'])) {
            $index = (int) $_POST['order'][0]['column'];
            $direction = strtolower($_POST['order'][0]['dir']) === 'asc' ? 'asc' : 'desc';
            if (isset($this->column_order[$index]) && $this->column_order[$index]) {
                $this->db->order_by($this->column_order[$index], $direction);
            }
        } else {
            $this->db->order_by('travellers.arrival_date', 'desc');
        }

        $length = isset($_POST['length']) ? (int) $_POST['length'] : 10;
        $start = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        if ($length !== -1) {
            $this->db->limit($length, $start);
        }

        return $this->db->get()->result();
    }

    public function count_filtered_records()
    {
        $this->db->select('travellers.id, ' . $this->lifecycleSelect(), false);
        $this->buildEligibleQuery(true);
        $this->db->group_by('travellers.id');
        $this->applyLifecycleFilter();
        return $this->db->get()->num_rows();
    }

    public function count_all_records()
    {
        $this->db->select('COUNT(DISTINCT travellers.id) AS total', false);
        $this->buildEligibleQuery(false);
        $row = $this->db->get()->row();
        return $row ? (int) $row->total : 0;
    }

    public function get_eligible_traveller($travellerId)
    {
        $this->db->select('travellers.*, ' . $this->lifecycleSelect(), false);
        $this->buildEligibleQuery(false);
        $this->db->where('travellers.id', (int) $travellerId);
        $this->db->group_by('travellers.id');
        return $this->db->get()->row();
    }

    public function action_menu($traveller, $canRecordPayout = false)
    {
        $id = (int) $traveller->id;
        $modalId = 'arrivalOptions' . $id;
        $bookingCount = (int) ($traveller->required_count ?? $traveller->booking_count);
        $allShippingArranged = (int) $traveller->shipping_count === $bookingCount;
        $buttonClass = $allShippingArranged ? 'btn-success' : 'btn-danger';
        $buttonLabel = $allShippingArranged ? 'Options: all shipping arranged' : 'Options: shipping still needed';
        $button = '<div class="text-center"><a href="#" class="btn ' . $buttonClass . ' btn-sm modal-toggle-btn clickable" data-toggle="modal" data-target="#' . $modalId . '" title="' . $buttonLabel . '" aria-label="' . $buttonLabel . '"><i class="las la-ellipsis-v" aria-hidden="true"></i></a></div>';
        $payoutAction = $canRecordPayout
            ? smb_action('Traveller Payout', '<i class="las la-money-check" style="color: green"></i>', 'href="#" data-traveller-id="' . $id . '"', 'open-traveller-payout')
            : '';
        $modal = '<div class="modal fade smb-modal smb-modal-sm" id="' . $modalId . '" tabindex="-1" role="dialog">
            <div class="modal-dialog"><div class="modal-content">
                ' . smb_modal_header('Actions: ' . html_escape($traveller->fullname)) . '
                <div class="modal-body">
                    ' . smb_action('View Traveller', '<i class="las la-user" style="color: green"></i>', 'href="' . base_url('shipping/arrival_traveller/' . $id) . '"') . '
                    ' . $payoutAction . '
                </div>
            </div></div>
        </div>';

        return $button . $modal;
    }
}
