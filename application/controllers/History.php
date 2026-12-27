<?php
defined('BASEPATH') or die('Direct access not allowed');


class History extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->user_restricted(); //allow only logged in users to access this class
        $this->load->model('users_model');
        $this->load->model('user_read_model');
        $this->load->model('traveller_read_model');
        $this->load->model('booking_read_model');
        $this->load->model('user_bookings_model');
        $this->load->model('travellers_model');
        $this->user_details = $this->user_read_model->get_user_details($this->session->email);
        $this->traveller_details = $this->traveller_read_model->get_traveller_details_by_id($this->session->id);
    }


    public function index()
    {
        $this->load->helper('sender');
        $this->load->model('parcel_handover_model');
        $this->load->library('booking_checkout_flow');
        $this->load->model('booking_checkout_model');
        $user_id = $this->user_details->id;
        $bookingId = filter_var($this->input->get('booking', true), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $filter = $this->input->get('filter', true);
        $bookings = $this->booking_read_model->get_bookings_by_user_id($user_id);
        $routes = $this->traveller_read_model->get_routes_by_ids(array_map(static function ($booking) { return (int) $booking->traveller_id; }, $bookings));
        $stages = $this->parcel_handover_model->stages($bookings);
        // Senders see how many parcels came in and when, never the photos.
        $handovers = $this->parcel_handover_model->rows($bookings);
        $photos = $this->parcel_handover_model->photos($handovers);
        $received = [];
        foreach ($bookings as $booking) {
            $sent = isset($handovers[(int) $booking->id]) ? $photos[(int) $handovers[(int) $booking->id]->id] : [];
            if ($sent) { $received[(int) $booking->id] = array_map(static function ($item) { return parcel_received_text($item['photos']); }, parcel_items_received($booking->items, $sent)); }
        }

        $checkouts = [];
        if ($this->booking_checkout_model->ready()) {
            foreach ($bookings as $booking) {
                if (payment_status_normalize($booking->payment_status) === 'completed' || !$this->booking_checkout_model->checkout($booking->id, $user_id)) { continue; }
                $checkouts[$booking->id] = $this->booking_checkout_model->resume_state($booking, $user_id);
            }
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('Europe/London'));
        $rows = sender_bookings($bookings, $routes, $stages, $checkouts, $now->setTime(0, 0), $received);
        $counts = ['active' => 0, 'past' => 0];
        foreach ($rows as $row) { $counts[$row['group']]++; }
        $open = null;
        foreach ($rows as $row) {
            if ($bookingId && $row['id'] === $bookingId) { $open = $row; }
        }
        if (!in_array($filter, ['active', 'past', 'all'], true)) {
            $filter = $open ? $open['group'] : ($counts['active'] ? 'active' : 'all');
        }

        $data = [
            'title' => 'Bookings',
            'current_page' => 'bookings',
            'user_details' => $this->user_details,
            'support_url' => sender_support_url(),
            'rows' => $rows,
            'counts' => $counts,
            'filter' => $filter,
            'open_id' => $open ? $open['id'] : 0,
            'resume_token' => $this->booking_checkout_flow->intent(),
        ];
        $this->load->view('users/layout/sender_header', $data);
        $this->load->view('users/history', $data);
        $this->load->view('users/layout/sender_footer', $data);
    }
}
