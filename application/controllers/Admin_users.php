<?php
defined('BASEPATH') or die('Direct access not allowed');


/* ===== Documentation =====
Name: Admin_Users
Role: Controller
UPDATED:
  - customer_support: All Users, general-detail edits and Activity History;
                      no identity files, verification, deletion or impersonation
  - traveller_support: can only view travellers section — blocked from this controller
  - super_admin: full access
*/



class Admin_Users extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->admin_restricted();

        // traveller_support has no business in the users section
        $this->admin_role_restricted(['super_admin', 'customer_support']);
        $this->customer_support_restricted();

        $this->load->model('admin_user_model');
        $this->load->model('users_model');
        $this->load->model('user_read_model');
        $this->load->model('booking_read_model');
        $this->load->model('shipping_read_model');
        $this->admin_details = $this->common_model->get_admin_details($this->session->admin_email ?? $this->session->email);
    }



    /* ========== All users ========== */
    public function index()
    {
        $this->admin_header('All users', 'All users', true);
        $this->load->view('admin/users/users');
        $this->admin_footer();
    }


    public function user_ajax()
    {
        $this->load->model('ajax/admins/admin_users_model_ajax', 'current_model');
        $this->render_user_list();
    }


    private function render_user_list()
    {
        $support = $this->get_admin_role() === 'customer_support';
        $rows = array();
        foreach ($this->current_model->get_records() as $user) {
            $id = (int) $user->id;
            $name = trim($user->firstname . ' ' . $user->lastname);
            $initials = mb_strtoupper(mb_substr(trim($user->firstname), 0, 1) . mb_substr(trim($user->lastname), 0, 1));
            $address = implode(', ', array_filter(array($user->address, $user->state, $user->post_code)));
            $social = smb_social($user->platform, $user->socials);
            $contact = smb_contact('email', $user->email) . smb_contact('phone', $user->number)
                . ($social !== '' ? '<span class="smb-sub">' . $social . '</span>' : '')
                . smb_contact('address', $address);
            $selfie = $support ? '' : smb_protected_file('selfie', $user->selfie);
            $idCard = $support ? '' : smb_protected_file('id_cards', $user->id_card);
            $avatar = $selfie !== ''
                ? '<span class="smb-av smb-av-photo" aria-hidden="true"><img src="' . html_escape($selfie) . '" alt="" loading="lazy"></span>'
                : '<span class="smb-av" aria-hidden="true">' . html_escape($initials) . '</span>';
            $who = '<b>' . html_escape($name) . '</b>';
            if (!$support) {
                $who .= ($selfie !== '' || $idCard !== '')
                    ? '<button type="button" class="smb-doc-link" data-user-documents data-name="' . html_escape($name) . '" data-selfie="' . html_escape($selfie) . '" data-id-card="' . html_escape($idCard) . '"><i class="las la-id-card" aria-hidden="true"></i>View documents</button>'
                    : '<span class="smb-sub">No documents</span>';
            }
            $row = array(
                $support ? '' : checkbox_bulk_action($id),
                $this->current_model->options($id) . $this->current_model->modals($user),
                '<div class="smb-idc">' . $avatar . '<span class="smb-who">' . $who . '</span></div>',
            );
            if (!$support) {
                $utility = smb_protected_file('utility', $user->utility);
                $row[] = $utility === '' ? '<span class="smb-na">N/A</span>'
                    : '<a class="smb-file-link" href="' . html_escape($utility) . '" target="_blank" rel="noopener" title="Open utility bill"><i class="las ' . (preg_match('/\.pdf$/i', (string) $user->utility) ? 'la-file-pdf' : 'la-file-image') . '" aria-hidden="true"></i><span class="sr-only">Open utility bill</span></a>';
            }
            $row[] = '<div class="smb-who">' . $contact . '</div>';
            $row[] = smb_country($user->country);
            $row[] = user_verification_badge($user->is_verified);
            $row[] = account_status_badge($user->account_status, $user->is_verified);
            $row[] = get_last_login_ago($user->last_login);
            $row[] = x_date($user->date_registered);
            $rows[] = $row;
        }
        echo json_encode(array(
            'draw' => (int) $this->input->post('draw'),
            'recordsTotal' => $this->current_model->count_all_records(),
            'recordsFiltered' => $this->current_model->count_filtered_records(),
            'data' => $rows,
            'csrf_hash' => $this->security->get_csrf_hash(),
        ));
    }

    public function pending_users()
    {
        $this->admin_header('Pending users', 'Pending users', true);
        $this->load->view('admin/users/pending_users');
        $this->admin_footer();
    }


    public function pending_users_ajax()
    {
        $this->load->model('ajax/admins/pending_users_model_ajax', 'current_model');
        $this->render_user_list();
    }


    public function approved_users()
    {
        $this->admin_header('Approved users', 'Approved users', true);
        $this->load->view('admin/users/approved_users');
        $this->admin_footer();
    }


    public function approved_users_ajax()
    {
        $this->load->model('ajax/admins/approved_users_model_ajax', 'current_model');
        $this->render_user_list();
    }


    public function user_profile($id)
    {
        $this->check_data_exists($id, 'id', 'users', 'admin_users');
        $user_details = $this->user_read_model->get_user_details_by_id($id);
        $page_title = 'User Profile: ' . $user_details->firstname . ' ' . $user_details->lastname;
        $this->admin_header($page_title, $page_title, true);
        $data['y'] = $user_details;
        $data['is_super_admin'] = $this->get_admin_role() === 'super_admin';
        $data['last_registration_email'] = $this->users_model->last_registration_email($id);
        $this->load->view('admin/users/user_profile', $data);
        $this->admin_footer();
    }


    public function send_registration_email($id)
    {
        $csrf = $this->security->get_csrf_hash();
        if ($this->input->method() !== 'post') {
            echo json_encode(['status'=>false, 'msg'=>'Submit the form to send a registration email.', 'csrf_hash'=>$csrf]);
            return;
        }
        $this->admin_role_restricted(['super_admin', 'customer_support']);
        $this->load->model('user_activity_model');
        $actor = $this->user_activity_model->actor('admin', $this->admin_details->id);
        $result = $this->users_model->send_registration_continuation((int) $id, $actor);
        $result['csrf_hash'] = $csrf;
        echo json_encode($result);
    }

    public function update_user_ajax($id)
    {
        //check user exists
        $this->check_data_exists($id, 'id', 'users', 'admin');
        // validation rules
        $this->form_validation->set_rules('firstname', 'First Name', 'trim|min_length[2]|max_length[500]|required');
        $this->form_validation->set_rules('lastname', 'Last Name', 'trim|min_length[2]|max_length[500]|required');
        if ($this->input->method() !== 'post') { show_error('Method not allowed.', 405); }
        $clearPhone = $this->input->post('clear_phone', TRUE) === '1';
        $user = $this->user_read_model->get_user_details_by_id($id);
        if (!$clearPhone && (trim((string) $this->input->post('number', TRUE)) !== '' || !empty($user->number))) {
            $this->form_validation->set_rules('country_code', 'Country code', 'trim|required');
            $this->form_validation->set_rules('number', 'Phone', 'trim|required|callback_valid_user_phone');
        }
        $this->form_validation->set_rules(
            'email',
            'Email',
            'trim|required|valid_email',
            array('valid_email' => 'Enter a valid email.')
        );
        $this->form_validation->set_rules('country', 'Country', 'trim|required');
        $this->form_validation->set_rules('address', 'Address', 'trim|required');
        $this->form_validation->set_rules('state', 'State', 'trim|required');
        $this->form_validation->set_rules('post_code', 'Post code', 'trim|required');

        if (!$this->form_validation->run()) {
            $this->user_profile($id);
            return;
        }

        if ($this->admin_user_model->update_user($id)) {
            $this->session->set_flashdata('status_msg', "User data updated successfully.");
            redirect('admin_users/user_profile/' . $id);
            return;
        }
        $this->session->set_flashdata('status_msg_error', 'User data could not be updated');
        redirect('admin_users/user_profile/' . $id);
    }


    public function valid_user_phone($number)
    {
        $phone = normalize_phone_number($this->input->post('country_code', TRUE), $number);
        if (!preg_match('/^\+[1-9][0-9]{7,14}$/', $phone)) {
            $this->form_validation->set_message('valid_user_phone', 'Enter a valid phone number.');
            return false;
        }
        return true;
    }

    public function activity_history($id)
    {
        $this->check_data_exists($id, 'id', 'users', 'admin_users');
        $this->load->model('user_activity_model');
        $type = $this->input->get('type', TRUE) === 'signin' ? 'signin' : 'details';
        $page = min(100000, max(1, (int) $this->input->get('page', TRUE)));
        $data = $this->user_activity_model->history((int) $id, $type, $page);
        if ($this->get_admin_role() === 'customer_support') {
            foreach ($data['rows'] as $entry) {
                $changes = json_decode((string) $entry->changes, true);
                if (is_array($changes)) {
                    unset($changes['selfie'], $changes['id_card'], $changes['utility']);
                    $entry->changes = json_encode($changes);
                }
            }
        }
        $data['type'] = $type;
        $data['user_id'] = (int) $id;
        $this->output->set_header('Cache-Control: no-store');
        $this->load->view('admin/users/activity_history', $data);
    }


    public function verify_user($id)
    {
        $ok = $this->admin_user_model->verify_user($id);
        $this->session->set_flashdata($ok ? 'status_msg' : 'status_msg_error',
            $ok ? 'User verified successfully.' : 'User data could not be updated.');
        redirect($this->agent->referrer());
    }


    public function unverify_user($id)
    {
        $reason = $this->input->post('rejection_reason', TRUE);
        $note = $this->input->post('rejection_note', TRUE);

        if (!$this->input->post()) {
            $this->session->set_flashdata('status_msg_error', 'Select a reason before un-verifying this account.');
            redirect($this->agent->referrer());
            return;
        }

        $this->form_validation->set_rules('rejection_reason', 'Reason', 'trim|required');
        $this->form_validation->set_rules('rejection_note', 'Additional note', 'trim|max_length[500]');

        if (!$this->form_validation->run()) {
            $this->session->set_flashdata('status_msg_error', first_validation_error('Select a reason before un-verifying this account.'));
            redirect($this->agent->referrer());
            return;
        }

        $ok = $this->admin_user_model->unverify_user($id, $reason, $note);
        $this->session->set_flashdata($ok ? 'status_msg' : 'status_msg_error',
            $ok ? 'User unverified successfully.' : 'User data could not be updated.');
        redirect($this->agent->referrer());
    }


    public function block_user($id)
    {
        $ok = $this->admin_user_model->block_user($id);
        $this->session->set_flashdata($ok ? 'status_msg' : 'status_msg_error',
            $ok ? 'User blocked successfully.' : 'User data could not be updated.');
        redirect($this->agent->referrer());
    }


    public function unblock_user($id)
    {
        $ok = $this->admin_user_model->unblock_user($id);
        $this->session->set_flashdata($ok ? 'status_msg' : 'status_msg_error',
            $ok ? 'User unblocked successfully.' : 'User data could not be updated.');
        redirect($this->agent->referrer());
    }


    public function message_admin($id)
    {
        //check admin exists
        $this->check_data_exists($id, 'id', 'user', 'admin');
        $this->form_validation->set_rules('message', 'Message', 'trim|required');
        $y = $this->user_read_model->get_user_details_by_id($id);
        if ($this->form_validation->run()) {
            $this->admin_user_model->message_user($id);
            $this->session->set_flashdata('status_msg', "Message successfully sent to {$y->name}.");
        } else {
            $this->session->set_flashdata('status_msg_error', 'Error sending message to user.');
        }
        redirect($this->agent->referrer());
    }


    public function delete_user($id)
    {
        $this->admin_role_restricted(['super_admin']);
        $this->check_data_exists($id, 'id', 'users', 'admin_users');
        $this->admin_user_model->delete_user($id);
        $this->session->set_flashdata('status_msg', 'User deleted successfully.');
        redirect($this->agent->referrer());
    }


    public function user_login_admin($id)
    {

        $user_details = $this->user_read_model->get_user_details_by_id($id);
        $email = $user_details->email;
        if ($email != NULL || $email != '') {
            $login_data = array(
                'email' => $email,
                'user_loggedin' => TRUE,
                'user_id' => (int) $id,
                'user_impersonator_id' => (int) $this->admin_details->id,
            );
            $this->session->set_userdata($login_data);
            $this->load->model('user_activity_model');
            $this->user_activity_model->record($id, 'admin_access',
                $this->user_activity_model->actor('admin', $this->admin_details->id));
            redirect('dashboard');
        } else {
            $this->session->set_flashdata('status_msg_error', 'Email not found!');
            redirect($this->agent->referrer());
        }
    }


    public function bulk_actions_user()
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
                $this->admin_user_model->bulk_actions_user($selected_rows);
            } else {
                $this->session->set_flashdata('status_msg_error', 'No item selected.');
            }
        } else {
            $this->session->set_flashdata('status_msg_error', 'Bulk action failed!');
        }
        redirect($this->agent->referrer());
    }

}
