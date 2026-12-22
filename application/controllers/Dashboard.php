<?php
defined('BASEPATH') or die('Direct access not allowed');


class Dashboard extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->user_restricted(); //allow only logged in users to access this class
        $this->load->model('users_model');
        $this->load->model('user_read_model');
        $this->load->model('booking_read_model');
        $this->load->model('traveller_read_model');
        $this->load->model('shipping_model');
        $this->user_details = $this->user_read_model->get_user_details($this->session->email);
    }



    public function index()
    {
        $this->load->helper('sender');
        $this->load->model('parcel_handover_model');
        $id = $this->user_details->id;
        $held = (int) $this->user_details->account_status === 0;
        $now = new DateTimeImmutable('now', new DateTimeZone('Europe/London'));
        $parcels = $held ? [] : $this->booking_read_model->get_active_parcels_by_user_id($id);
        $stages = $this->parcel_handover_model->stages($parcels);
        // Collected by courier is the last step, so those parcels are no longer active.
        $parcels = array_values(array_filter($parcels, static function ($parcel) use ($stages) { return $stages[(int) $parcel->id] < 4; }));
        $routes = $this->traveller_read_model->get_routes_by_ids(array_column($parcels, 'traveller_id'));
        $data = [
            'title' => 'Home',
            'current_page' => 'home',
            'user_details' => $this->user_details,
            'support_url' => sender_support_url(),
            'account_on_hold' => $held,
            'profile_incomplete' => $this->users_model->is_profile_incomplete($id),
            'now' => $now,
            'active_bookings' => count($parcels),
            'available_travellers' => $this->traveller_read_model->count_active_approved_travellers(),
            'parcels' => sender_home_parcels($parcels, $routes, $stages, $now->setTime(0, 0)),
            'recent_routes' => !$held && !$parcels ? sender_recent_routes($id) : [],
        ];
        $this->load->view('users/layout/sender_header', $data);
        $this->load->view('users/dashboard', $data);
        $this->load->view('users/layout/sender_footer', $data);
    }


    public function kyc()
    {
        redirect(base_url('kyc'));
    }


    // Track parcel
    public function track_parcel()
    {
        $tracking_id = $this->input->post('parcel');
        echo json_encode($this->shipping_model->get_tracking_payload($tracking_id));
    }


    public function profile_update()
    {
        $this->form_validation->set_rules('country_code', 'Country code', 'trim|required');
        $this->form_validation->set_rules('number', 'Phone Number', 'trim|required');
        $this->form_validation->set_rules('address', 'Address', 'trim|required');
        $this->form_validation->set_rules('state', 'State', 'trim|required');
        $this->form_validation->set_rules('post_code', 'Post Code', 'trim|required');

        if ($this->form_validation->run()) {
            $id = $this->user_details->id;
            $this->users_model->update_profile_to_db($id);
            $this->session->set_flashdata('status_msg', "Profile Updated");
        } else {
            $this->session->set_flashdata('status_msg_error', validation_errors());
        }
        redirect('profile');
    }


    public function change_password($id)
    {
        //check user exists
        $this->check_data_exists($id, 'id', 'users', 'profile');
        // validation rules
        $this->form_validation->set_rules('password', 'Password', 'trim|required|min_length[6]');
        $this->form_validation->set_rules(
            'confirm_password',
            'Confirm Password',
            'trim|required|matches[password]',
            array('matches' => 'Passwords do not match')
        );

        if ($this->form_validation->run()) {
            $this->users_model->change_password($id); //insert the data into db
            $this->session->set_flashdata('status_msg', "Password Updated");
            redirect('profile');
        } else {
            $this->session->set_flashdata('status_msg_error', validation_errors());
            redirect('profile');
        }
    }


}
