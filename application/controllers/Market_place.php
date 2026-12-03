<?php
defined('BASEPATH') or die('Direct access not allowed');


class Market_place extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->user_restricted(); //allow only logged in users to access this class
        $this->load->model('users_model');
        $this->load->model('user_read_model');
        $this->load->model('traveller_read_model');
        $this->load->model('user_bookings_model');
        $this->load->model('travellers_model');
        $this->user_details = $this->user_read_model->get_user_details($this->session->email);
        $this->traveller_details = $this->traveller_read_model->get_traveller_details_by_id($this->session->id);
    }



    public function index()
    {
        $this->load->helper('sender');
        $data = [
            'title' => 'Traveller’s Market',
            'current_page' => 'market',
            'user_details' => $this->user_details,
            'support_url' => sender_support_url(),
        ];
        $this->load->view('users/layout/sender_header', $data);
        $this->load->view('users/market_place', $data);
        $this->load->view('users/layout/sender_footer', $data);
    }
}
