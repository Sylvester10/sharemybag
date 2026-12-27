<?php
defined('BASEPATH') or die('Direct access not allowed');


/* ===== Documentation =====
Name: Admin_travellers
Role: Controller
Description: Controls access to Travellers pages and functions in admin panel
Models: Traveller_model
Date Created: 10th May, 2023

UPDATED:
  - traveller_support: full access to travellers section
  - customer_support: upcoming travellers and explicitly permitted bag/booking actions
  - super_admin:       full access
*/



class Admin_travellers extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->admin_restricted();
        $this->admin_role_restricted(['super_admin', 'traveller_support', 'customer_support']);
        $this->customer_support_restricted();
        $this->load->model('travellers_model');
        $this->load->model('users_model');
        $this->load->model('user_read_model');
        $this->load->model('booking_read_model');
        $this->load->model('traveller_read_model');
        if ($this->get_admin_role() === 'customer_support'
            && !in_array($this->router->fetch_method(), array('index', 'upcoming_travellers_ajax', 'get_user_details'), true)) {
            $traveller = $this->traveller_read_model->get_traveller_details_by_id((int) $this->uri->rsegment(3));
            if (!$this->customer_support_policy->can_access_traveller($traveller, date('Y-m-d'))) {
                show_error('Only upcoming approved travellers are available to Customer Support.', 403, 'Access Denied');
            }
        }
        $this->admin_details = $this->common_model->get_admin_details($this->session->admin_email);
    }



    /* ========== Upcoming travellers ========== */
    public function index()
    {
        $inner_page_title = 'Upcoming Travellers';
        $this->admin_header($inner_page_title, $inner_page_title, true);
        $this->load->view('admin/travellers/upcoming_travellers');
        $this->admin_footer();
    }


    private function traveller_list_row($traveller)
    {
        $support = $this->get_admin_role() === 'customer_support';
        $dateLine = static function ($date, $icon, $label) {
            $timestamp = $date ? strtotime($date) : false;
            $formatted = $timestamp && $timestamp > 0 ? date('jS M, Y', $timestamp) : '—';
            return '<span class="trip-date"><i class="las la-plane-' . $icon . '" aria-hidden="true"></i><span class="sr-only">' . $label . ' </span>' . $formatted . '</span>';
        };
        $row = array(
            $support ? '' : checkbox_bulk_action($traveller->id),
            $this->current_model->options($traveller->id) . $this->current_model->modals($traveller),
            $dateLine($traveller->travel_date, 'departure', 'Departure') . $dateLine($traveller->arrival_date, 'arrival', 'Arrival'),
        );
        if (!$support) {
            $row[] = traveller_itinerary_table_link($traveller->itinerary_photo, base_url('assets/itinerary/' . $traveller->itinerary_photo), user_avatar);
        }
        $sub = static function ($value) {
            return trim((string) $value) === '' ? '' : '<span class="smb-sub">' . html_escape($value) . '</span>';
        };
        $locked = !empty($traveller->bag_locked) ? ' <i class="las la-lock" aria-label="Bag locked"></i>' : '';
        $row[] = html_escape(ucwords($traveller->fullname)) . $locked . smb_contact('phone', $traveller->phone) . smb_contact('phone', $traveller->alt_phone) . smb_contact('email', $traveller->email);
        $places = static function ($from, $to) {
            return implode(' → ', array_filter(array($from, $to)));
        };
        $origin = implode(', ', array_filter(array($traveller->area, $traveller->current_state)));
        $destination = implode(', ', array_filter(array($traveller->destination_area ?? '', $traveller->arrival_state)));
        $row[] = '<span class="smb-route">' . implode(' <span aria-hidden="true">→</span> ', array_filter(array(smb_country($traveller->location), smb_country($traveller->destination)))) . '</span>' . $sub($places($origin, $destination)) . $sub($traveller->address);
        $row[] = html_escape($traveller->arrival_airport ?: '—') . $sub($traveller->airline);
        $used = (float) $traveller->used_space;
        $total = (float) $traveller->original_bag_space;
        $percent = $total > 0 ? min(100, max(0, 100 * $used / $total)) : 0;
        $available = (float) $traveller->available_space;
        $row[] = '<div class="trip-total">Total ' . $total . ' KG</div>'
            . '<div class="trip-meter" role="img" aria-label="' . $used . ' KG used, ' . $available . ' KG available of ' . $total . ' KG"><span style="width:' . $percent . '%"></span></div>'
            . '<div class="trip-capacity"><span><i class="is-used" aria-hidden="true"></i>' . $used . ' KG</span><span><i aria-hidden="true"></i>' . $available . ' KG</span></div>';
        $row[] = admin_record_status_pill(traveller_status_normalize($traveller->status));
        $row[] = x_date($traveller->date_added);
        return $row;
    }

    public function upcoming_travellers_ajax()
    {
        $this->load->model('ajax/travellers/upcoming_travellers_ajax', 'current_model');

        $destination = $this->input->post('destination'); // New filter input

        $list = $this->current_model->get_records($destination); // Pass to model
        $data = array();
        foreach ($list as $traveller) {
            $data[] = $this->traveller_list_row($traveller);
        }
        $output = array(
            "draw" => (int) $this->input->post('draw'),
            "recordsTotal" => $this->current_model->count_all_records($destination),
            "recordsFiltered" => $this->current_model->count_filtered_records($destination),
            "data" => $data,
            "csrf_hash" => $this->security->get_csrf_hash(),
        );
        echo json_encode($output);
    }


    public function pending_travellers()
    {
        $inner_page_title = 'Pending Travellers';
        $this->admin_header($inner_page_title, $inner_page_title, true);
        $this->load->view('admin/travellers/pending_travellers');
        $this->admin_footer();
    }


    public function pending_travellers_ajax()
    {
        $this->load->model('ajax/travellers/pending_travellers_ajax', 'current_model');
        $list = $this->current_model->get_records();
        $data = array();
        foreach ($list as $traveller) {
            $data[] = $this->traveller_list_row($traveller);
        }
        $output = array(
            "draw" => (int) $this->input->post('draw'),
            "recordsTotal" => $this->current_model->count_all_records(),
            "recordsFiltered" => $this->current_model->count_filtered_records(),
            "data" => $data,
            "csrf_hash" => $this->security->get_csrf_hash(),
        );
        echo json_encode($output);
    }


    public function approved_travellers()
    {
        $inner_page_title = 'All Travellers';
        $this->admin_header($inner_page_title, $inner_page_title, true);
        $this->load->view('admin/travellers/approved_travellers');
        $this->admin_footer();
    }


    public function approved_travellers_ajax()
    {
        $this->load->model('ajax/travellers/approved_travellers_ajax', 'current_model');

        $destination = $this->input->post('destination'); // New filter input

        $list = $this->current_model->get_records($destination); // Pass to model
        $data = array();
        foreach ($list as $traveller) {
            $data[] = $this->traveller_list_row($traveller);
        }
        $output = array(
            "draw" => (int) $this->input->post('draw'),
            "recordsTotal" => $this->current_model->count_all_records($destination),
            "recordsFiltered" => $this->current_model->count_filtered_records($destination),
            "data" => $data,
            "csrf_hash" => $this->security->get_csrf_hash(),
        );
        echo json_encode($output);
    }


    public function unapproved_travellers()
    {
        redirect('admin_travellers/approved_travellers');
    }


    public function unapproved_travellers_ajax()
    {
        $this->load->model('ajax/travellers/unapproved_travellers_ajax', 'current_model');
        $list = $this->current_model->get_records();
        $data = array();
        foreach ($list as $y) {

            $itinerary_src = base_url('assets/itinerary/' . $y->itinerary_photo);
            $itinerary = user_avatar_table($y->itinerary_photo, $itinerary_src, user_avatar);

            $status = traveller_status_badge($y->status);
            $row = array();
            $row[] = checkbox_bulk_action($y->id);
            $row[] = $this->current_model->options($y->id) . $this->current_model->modals($y);
            $row[] = $itinerary;
            $row[] = ucfirst($y->fullname);
            $row[] = $y->phone;
            $row[] = $y->alt_phone;
            $row[] = $y->email;
            $row[] = smb_country($y->location);
            $row[] = smb_country($y->destination);
            $row[] = x_date($y->travel_date);
            $row[] = $status;
            $row[] = x_date($y->date_added);
            $data[] = $row;
        }
        $output = array(
            "draw" => (int) $this->input->post('draw'),
            "recordsTotal" => $this->current_model->count_all_records(),
            "recordsFiltered" => $this->current_model->count_filtered_records(),
            "data" => $data,
            "csrf_hash" => $this->security->get_csrf_hash(),
        );
        echo json_encode($output);
    }


    public function update_traveller($id)
    {
        $this->render_update_traveller_form($id);
    }


    private function render_update_traveller_form($id, $submitted_data = array())
    {
        $this->check_data_exists($id, 'id', 'travellers', 'admin_travellers');
        $traveller_details = $this->traveller_read_model->get_traveller_details_by_id($id);
        if (!empty($submitted_data)) {
            $this->apply_traveller_submitted_values($traveller_details, $submitted_data);
        }
        $page_title = 'Update Traveller: ' . $traveller_details->fullname;
        $this->admin_header($page_title, $page_title, true);
        $data['y'] = $traveller_details;
        $this->load->view('admin/travellers/update_traveller', $data);
        $this->admin_footer();
    }


    private function apply_traveller_submitted_values($traveller_details, $submitted_data)
    {
        $fields = array(
            'fullname',
            'phone',
            'alt_phone',
            'email',
            'location',
            'current_state',
            'drop_address1',
            'drop_date1',
            'departure_state',
            'arrival_airport',
            'arrival_state',
            'destination_area',
            'drop_address2',
            'drop_date2',
            'destination',
            'travel_date',
            'arrival_date',
            'arrival_time',
            'airline',
            'flight_type',
            'in_person_only',
            'address',
            'available_space',
            'area',
            'additional_info',
        );

        foreach ($fields as $field) {
            if (array_key_exists($field, $submitted_data) && !is_array($submitted_data[$field])) {
                $traveller_details->{$field} = $submitted_data[$field];
            }
        }

        if (array_key_exists('unwanted_items', $submitted_data)) {
            $traveller_details->unwanted_items = is_array($submitted_data['unwanted_items'])
                ? implode(', ', $submitted_data['unwanted_items'])
                : $submitted_data['unwanted_items'];
        }
    }


    // A traveller cannot arrive before they travel. Same-day arrival is allowed.
    private function set_arrival_rules()
    {
        $this->form_validation->set_rules('arrival_date', 'Arrival Date', array(
            'trim',
            'required',
            array('arrival_not_before_travel', function ($arrival_date) {
                $travel_date = strtotime(trim((string) $this->input->post('travel_date')));
                $arrival_date = strtotime((string) $arrival_date);
                return $arrival_date !== false && ($travel_date === false || $arrival_date >= $travel_date);
            }),
        ), array('arrival_not_before_travel' => 'Arrival date can’t be before the travel date.'));
        $this->form_validation->set_rules('arrival_time', 'Estimated Arrival Time', array(
            'trim',
            'regex_match[/^([01][0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/]',
        ), array('regex_match' => 'Enter a valid arrival time.'));
    }


    public function update_traveller_ajax($id, $error = array('error' => ''))
    {
        //check travellers exists
        $this->check_data_exists($id, 'id', 'travellers', 'admin');
        // validation rules
        $this->form_validation->set_rules('fullname', 'Name', 'trim|min_length[2]|max_length[500]|required');
        $this->form_validation->set_rules('c_code1', 'Country code', 'trim|required');
        $this->form_validation->set_rules('phone', 'Mobile', 'trim|required');
        $this->form_validation->set_rules(
            'email',
            'Email',
            'trim|required|valid_email',
            array('valid_email' => 'Enter a valid email.')
        );
        $this->form_validation->set_rules('travel_date', 'Travel Date', 'trim|required');
        $this->set_arrival_rules();
        $this->form_validation->set_rules('location', 'Current Location', 'trim|required');
        $this->form_validation->set_rules('current_state', 'State', 'trim');
        $this->form_validation->set_rules('destination', 'Destination', 'trim|required');
        $this->form_validation->set_rules('arrival_airport', 'Arrival Airport', 'trim|required');
        $this->form_validation->set_rules('arrival_state', 'Final Destination', 'trim|required');
        $this->form_validation->set_rules('destination_area', 'Final Destination Area', 'trim|max_length[150]');
        $this->form_validation->set_rules('airline', 'Airline', 'required');
        $this->form_validation->set_rules('in_person_only', 'Drop off in person only', 'in_list[0,1]');
        $this->form_validation->set_rules('flight_type', 'Flight Type', 'required|in_list[Direct,Transit]');
        $this->form_validation->set_rules('area', 'Area', 'trim|min_length[2]|max_length[100]');
        $this->form_validation->set_rules('address', 'Address', 'trim|min_length[2]|max_length[500]');
        $this->form_validation->set_rules('available_space', 'Available Space', 'trim|required');
        $this->form_validation->set_rules('drop_date2', 'Last Drop Off Date', 'trim|required');
        $this->form_validation->set_rules('unwanted_items[]', 'Unwanted Items', 'trim');

        if (!$this->form_validation->run()) {
            $this->render_update_traveller_form($id, $this->input->post(NULL, TRUE));
            return;
        }

        if ($this->travellers_model->update_traveller($id)) {
            $this->session->set_flashdata('status_msg', "Traveller updated successfully.");
            redirect('admin_travellers');
            return;
        }
        $this->session->set_flashdata('status_msg_error', 'Traveller could not be updated');
        $this->render_update_traveller_form($id, $this->input->post(NULL, TRUE));
    }


    public function traveller_profile($id)
    {
        $this->check_data_exists($id, 'id', 'travellers', 'admin_travellers');
        $data['booking_details'] = $this->traveller_read_model->get_booking_details_by_traveller_id($id);
        $this->load->model('parcel_handover_model');
        if ($this->input->get('photos')) {
            $this->parcel_photo_updates($data['booking_details'], $this->parcel_handover_model->rows($data['booking_details']), $this->traveller_read_model->get_traveller_details_by_id($id));
            return;
        }
        $traveller_details = $this->traveller_read_model->get_traveller_details_by_id($id);
        $page_title = 'Traveller Profile: ' . $traveller_details->fullname;
        $this->admin_header($page_title, $page_title, true);
        $data['y'] = $traveller_details;
        $data['handovers'] = $this->parcel_handover_model->rows_with_links($data['booking_details']);
        $data['parcel_photos'] = $this->parcel_handover_model->photos($data['handovers'] ?? array());
        $data['is_super_admin'] = $this->get_admin_role() === 'super_admin';
        $this->load->view('admin/travellers/traveller_profile', $data);
        $this->admin_footer();
    }


    public function get_user_details($id)
    {
        // Ensure this is an AJAX request
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }

        $user = $this->user_read_model->get_user_details_by_id($id);

        if ($user) {
            $phone_parts = split_phone_number($user->number);

            // Prepare a clean data array for JSON response
            $data = array(
                'fullname'    => $user->firstname . ' ' . $user->lastname,
                'email'       => $user->email,
                'phone'       => $user->number,    // Assuming 'number' is the phone field in 'users' table
                'phone_country_code' => $phone_parts['country_code'],
                'phone_local_number' => $phone_parts['local_number'],
                'address'     => $user->address,
                'city'        => $user->state,     // Mapping 'state' to 'city' for the form
                'postal_code' => $user->post_code  // Mapping 'post_code' to 'postal_code'
            );

            // Set content type to JSON and output the data
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode($data));
        } else {
            // Send a 404 response if user not found
            $this->output
                ->set_status_header(404)
                ->set_content_type('application/json')
                ->set_output(json_encode(array('error' => 'User not found')));
        }
    }

    public function add_traveller_bag_space($id)
    {
        // Check traveller exists
        $this->check_data_exists($id, 'id', 'travellers', 'admin');

        // Validation rules
        $this->form_validation->set_rules('selected_space', 'Bag Space', 'trim|required|numeric');

        if (!$this->form_validation->run()) {
            $this->session->set_flashdata('status_msg_error', validation_errors());
            redirect('admin_travellers'); // Or your edit page
            return;
        }

        // Pass the ID and the amount to ADD
        $space_to_add = $this->input->post('selected_space', TRUE);

        if ($this->travellers_model->add_traveller_bag_space($id, $space_to_add)) {
            $this->session->set_flashdata('status_msg', "Traveller data updated successfully.");
            redirect('admin_travellers');
            return;
        }

        $this->session->set_flashdata('status_msg_error', 'Traveller data could not be updated');
        redirect('admin_travellers');
    }

    public function remove_traveller_bag_space($id)
    {
        // Check traveller exists
        $this->check_data_exists($id, 'id', 'travellers', 'admin');

        // Validation rules
        $this->form_validation->set_rules('selected_space', 'Bag Space', 'trim|required|numeric');

        if (!$this->form_validation->run()) {
            $this->session->set_flashdata('status_msg_error', validation_errors());
            redirect('admin_travellers'); // Or your edit page
            return;
        }

        // Pass the ID and the amount to ADD
        $space_to_add = $this->input->post('selected_space', TRUE);

        if ($this->travellers_model->remove_traveller_bag_space($id, $space_to_add)) {
            $this->session->set_flashdata('status_msg', "Traveller data updated successfully.");
            redirect('admin_travellers');
            return;
        }

        $this->session->set_flashdata('status_msg_error', 'Traveller data could not be updated');
        redirect('admin_travellers');
    }

    public function lock_traveller_bag($id)
    {
        $this->travellers_model->lock_traveller_bag($id);
        $this->session->set_flashdata('status_msg', 'Traveller Bag Updated.');
        redirect($this->agent->referrer());
    }

    public function unlock_traveller_bag($id)
    {
        $this->travellers_model->unlock_traveller_bag($id);
        $this->session->set_flashdata('status_msg', 'Traveller Bag Updated.');
        redirect($this->agent->referrer());
    }


    public function add_offline_booking($id)
    {
        $this->form_validation->set_rules('user_id', 'User', 'required');
        $this->form_validation->set_rules('agent_name', 'Agent Full Name', 'trim|required');
        $this->form_validation->set_rules('agent_email', 'Agent Email', 'trim|required|valid_email');
        $this->form_validation->set_rules('agent_country_code', 'Agent Country Code', 'trim|required');
        $this->form_validation->set_rules('agent_phone', 'Agent Phone', 'trim|required');
        $this->form_validation->set_rules('agent_address', 'Agent Address', 'trim|required');
        $this->form_validation->set_rules('agent_locality', 'Agent City', 'trim|required');
        $this->form_validation->set_rules('agent_postcode', 'Agent Postal Code', 'trim|required');
        $this->form_validation->set_rules('receiver_name', 'Receiver Full Name', 'trim|required');
        $this->form_validation->set_rules('receiver_email', 'Receiver Email', 'trim|required|valid_email');
        $this->form_validation->set_rules('receiver_country_code', 'Receiver Country Code', 'trim|required');
        $this->form_validation->set_rules('receiver_phone', 'Receiver Phone', 'trim|required');
        $this->form_validation->set_rules('receiver_address', 'Receiver Address', 'trim|required');
        $this->form_validation->set_rules('receiver_locality', 'Receiver City', 'trim|required');
        $this->form_validation->set_rules('receiver_postcode', 'Receiver Postal Code', 'trim|required');
        $this->form_validation->set_rules('selected_space', 'Selected Space', 'required');

        if ($this->form_validation->run()) {
            if ($this->users_model->add_offline_booking_to_db($id)) {
                $this->session->set_flashdata('status_msg', "Offline booking data added successfully.");
            } else {
                $this->session->set_flashdata('status_msg_error', "Failed to add booking. Please try again.");
            }
        } else {
            $this->session->set_flashdata('status_msg_error', "Failed to add booking: " . validation_errors());
        }

        redirect($this->agent->referrer());
    }


    public function approve_traveller($id)
    {
        if ($this->travellers_model->approve_traveller($id)) {
            $this->session->set_flashdata('status_msg', 'Traveller Approved.');
        } else {
            $this->session->set_flashdata('status_msg_error', 'Traveller could not be approved.');
        }
        redirect($this->agent->referrer());
    }


    public function unapprove_traveller($id)
    {
        $this->travellers_model->unapprove_traveller($id);
        $this->session->set_flashdata('status_msg', 'Traveller Unapproved.');
        redirect($this->agent->referrer());
    }


    /* DELETE — super_admin only */
    public function delete_traveller($id)
    {
        $this->admin_role_restricted(['super_admin']);
        $this->check_data_exists($id, 'id', 'travellers', 'admin');
        $this->travellers_model->delete_traveller($id);
        $this->session->set_flashdata('status_msg', 'Traveller Deleted.');
        redirect($this->agent->referrer());
    }


    public function recycle_traveller($id, $error = array('error' => ''))
    {
        $this->check_data_exists($id, 'id', 'travellers', 'admin');
        $travellers_details = $this->traveller_read_model->get_traveller_details_by_id($id);
        $page_title = 'Recycle Traveller: ' . $travellers_details->fullname;
        $this->admin_header($page_title, $page_title, true);
        $data['y'] = $travellers_details;
        $data['upload_error'] = $error;
        $this->load->view('admin/travellers/recycle_traveller', $data);
        $this->admin_footer();
    }


    public function recycle_traveller_ajax($id)
    {
        $this->check_data_exists($id, 'id', 'travellers', 'admin');

        $this->form_validation->set_rules('additional_info', 'Additional Information', 'trim|max_length[100]');
        $this->form_validation->set_rules('fullname', 'Name', 'trim|min_length[2]|max_length[500]|required');
        $this->form_validation->set_rules('c_code1', 'Country code', 'trim|required');
        $this->form_validation->set_rules('phone', 'Mobile', 'trim|required');
        $this->form_validation->set_rules('email', 'Email', 'trim|required|valid_email', array('valid_email' => 'Enter a valid email.'));
        $this->form_validation->set_rules('travel_date', 'Travel Date', 'trim|required');
        $this->set_arrival_rules();
        $this->form_validation->set_rules('location', 'Current Location', 'trim|required');
        $this->form_validation->set_rules('current_state', 'State', 'trim');
        $this->form_validation->set_rules('destination', 'Destination', 'trim|required');
        $this->form_validation->set_rules('arrival_airport', 'Arrival Airport', 'trim|required');
        $this->form_validation->set_rules('arrival_state', 'Final Destination', 'trim|required');
        $this->form_validation->set_rules('destination_area', 'Final Destination Area', 'trim|max_length[150]');
        $this->form_validation->set_rules('airline', 'Airline', 'required');
        $this->form_validation->set_rules('in_person_only', 'Drop off in person only', 'in_list[0,1]');
        $this->form_validation->set_rules('flight_type', 'Flight Type', 'required|in_list[Direct,Transit]');
        $this->form_validation->set_rules('address', 'Address', 'trim|min_length[2]|max_length[500]');
        $this->form_validation->set_rules('available_space', 'Available Space', 'trim|required');
        $this->form_validation->set_rules('unwanted_items[]', 'Unwanted Items', 'trim');

        $config = [
            'upload_path' => 'assets/itinerary',
            'allowed_types' => 'jpg|jpeg|png|pdf',
            'max_size' => 5024,
            'file_ext_tolower' => TRUE,
            'remove_spaces' => TRUE,
            'detect_mime' => TRUE,
        ];
        $this->load->library('upload', $config);

        if (!$this->form_validation->run()) {
            $this->recycle_traveller($id);
            return;
        }

        if (empty($_FILES['itinerary_photo']['name'])) {
            $this->session->set_flashdata('status_msg_error', 'Upload Itinerary');
            redirect('admin_travellers/recycle_traveller/' . $id);
            return;
        }

        $file_ext = pathinfo($_FILES['itinerary_photo']['name'], PATHINFO_EXTENSION);
        $new_name = uniqid() . '.' . $file_ext;
        $temp_name = $_FILES['itinerary_photo']['tmp_name'];

        if (!move_uploaded_file($temp_name, $config['upload_path'] . '/' . $new_name)) {
            $this->session->set_flashdata('status_msg_error', 'Failed to upload file.');
            redirect('admin_travellers/recycle_traveller/' . $id);
            return;
        }

        $itinerary_photo = $new_name;
        $thumbnail = generate_image_thumb($itinerary_photo, '100', '100');

        if ($this->travellers_model->recycle_traveller($id, $itinerary_photo, $thumbnail)) {
            $this->session->set_flashdata('status_msg', "Traveller recycled successfully.");
            redirect('admin_travellers');
            return;
        }
        $this->session->set_flashdata('status_msg_error', 'Traveller could not be recycled');
        redirect('admin_travellers/recycle_traveller/' . $id);
    }


    public function bulk_actions_traveller()
    {
        $this->form_validation->set_rules('check_bulk_action', 'Bulk Select', 'trim');
        $selected_rows = $this->input->post('check_bulk_action', TRUE);

        // Check if selected_rows is an array before counting
        if (is_array($selected_rows)) {
            $selected_rows_count = count($selected_rows);
        } else {
            $selected_rows_count = 0;
        }

        if ($this->form_validation->run()) {
            if ($selected_rows_count > 0) {
                $this->travellers_model->bulk_actions_traveller($selected_rows);
            } else {
                $this->session->set_flashdata('status_msg_error', 'No item selected.');
            }
        } else {
            $this->session->set_flashdata('status_msg_error', 'Bulk action failed!');
        }
        redirect($this->agent->referrer());
    }
}
