<?php
defined('BASEPATH') or die('Direct access not allowed');


/* ===== Documentation =====
Name: Admin_bookings
Role: Controller
Description: Controls access to Booking pages and functions in admin panel
Models: Bookings_model
Date Created: 10th May, 2023

UPDATED:
  - add_parcel_ajax()   : Add a parcel to a completed booking. Recalculates totals, commission, traveller space. Sends email to traveller.
  - remove_parcel_ajax(): Remove a parcel from a completed booking. Recalculates totals, commission, traveller space. Sends email to traveller.
  - cancel_parcel_ajax(): Controlled Super Admin cancellation with refund tracking and an audit record.
  - move_parcel_ajax()  : Move an unshipped parcel between eligible travellers with a complete audit trail.
  - Role restrictions added to finances-adjacent views (super_admin only).
*/



class Admin_bookings extends MY_Controller
{
    private function parcel_response($status, $message, $extra = array())
    {
        $payload = array_merge(array(
            'status' => $status,
            'msg' => $message,
            'csrf_hash' => $this->security->get_csrf_hash(),
        ), $extra);

        echo json_encode($payload);
    }

    public function __construct()
    {
        parent::__construct();
        $this->admin_restricted(); //allow only logged in users to access this class
        $this->customer_support_restricted();
        $this->load->model('bookings_model');
        $this->load->model('shipping_model');
        $this->load->model('travellers_model');
        $this->load->model('booking_read_model');
        $this->load->model('traveller_read_model');
        $this->load->model('finance_read_model');
        $this->load->model('shipping_read_model');
        $this->load->model('booking_action_log_model');
        $this->load->library('booking_presenter');
        $this->admin_details = $this->common_model->get_admin_details($this->session->admin_email);
    }



    /* ========== All Bookings ========== */
    public function index()
    {
        $this->admin_header('All bookings', 'All bookings', true);
        $this->load->view('admin/bookings/all_bookings', array('is_super_admin' => $this->get_admin_role() === 'super_admin'));
        $this->admin_footer();
    }

    public function all_bookings_ajax()
    {
        $this->bookingListResponse('bookings');
    }

    public function completed_bookings()
    {
        $this->admin_header('Completed bookings', 'Completed bookings', true);
        $this->load->view('admin/bookings/completed_bookings', array('is_super_admin' => $this->get_admin_role() === 'super_admin'));
        $this->admin_footer();
    }

    public function completed_bookings_ajax()
    {
        $this->bookingListResponse('completed_bookings');
    }

    public function canceled_bookings()
    {
        $this->admin_header('Cancelled bookings', 'Cancelled bookings', true);
        $this->load->view('admin/bookings/canceled_bookings', array('is_super_admin' => $this->get_admin_role() === 'super_admin'));
        $this->admin_footer();
    }

    public function canceled_bookings_ajax()
    {
        $this->bookingListResponse('canceled_bookings');
    }

    private function bookingListResponse($list)
    {
        $this->load->model('ajax/bookings/' . $list . '_ajax', 'current_model');
        $userId = (int) $this->input->post('user_id');
        if ($userId > 0) {
            $this->current_model->userId = $userId;
        }
        $role = $this->get_admin_role();
        $rows = array();
        foreach ($this->current_model->get_records() as $booking) {
            $id = (int) $booking->id;
            $reference = html_escape($booking->tracking_id ?: '#' . $id);
            $url = html_escape(base_url('admin_bookings/view_booking/' . $id));
            $new = (int) $booking->new === 0 ? ' <sup class="booking-new">New</sup>' : '';
            $metrics = $this->booking_presenter->collect_item_metrics($booking->items);
            $route = implode(' → ', array_filter(array($booking->traveller_current_state, $booking->traveller_arrival_state ?: $booking->traveller_destination)));
            $travellerAddress = $this->travellerAddress($booking);
            $agentAddress = implode(', ', array_filter(array($booking->agent_address, $booking->agent_locality, $booking->agent_postcode)));
            $receiverAddress = implode(', ', array_filter(array($booking->receiver_address ?? null, $booking->receiver_locality ?? null, $booking->receiver_postcode ?? null)));
            $sender = $this->bookingContact($booking->user_fullname, array(array('email', $booking->user_email)));
            $agent = $this->bookingContact($booking->agent_name, array(array('phone', $booking->agent_phone), array('email', $booking->agent_email), array('address', $agentAddress)));
            $row = array(
                $role !== 'customer_support' && $list !== 'canceled_bookings' ? checkbox_bulk_action($id) : '',
                $this->current_model->options($id) . $this->current_model->modals($booking, $role === 'super_admin'),
                '<a class="smb-mono" href="' . $url . '">' . $reference . '</a>' . $new . (parcel_not_received($booking) ? '<span class="smb-pill smb-pill-warn">Parcel Not Received</span>' : '') . '<span class="smb-sub">' . date('jS M, Y g:i A', strtotime($booking->date_added)) . '</span>',
                html_escape($booking->need_help ?: '—'),
                $this->bookingContact($booking->traveller_name, array(array('phone', $booking->traveller_contact), array('address', $travellerAddress), array('route', $route), array('date', $this->booking_presenter->format_date($booking->traveller_departure_date)))),
                $sender,
                $agent,
                $this->bookingContact($booking->receiver_name, array(array('phone', $booking->receiver_phone), array('email', $booking->receiver_email), array('address', $receiverAddress))),
                $this->booking_presenter->items_table($booking, $metrics),
                $this->booking_presenter->format_commission($booking->currency, $booking->payment_status, booking_stored_traveller_commission($booking)),
                $this->booking_presenter->format_payment_method(strtolower($booking->payment_method ?? ''), html_escape(ucfirst($booking->payment_method ?: 'offline')))
                    . (in_array(strtolower($booking->payment_method ?? ''), array('stripe', 'paystack'), true)
                        ? '<span class="sr-only">' . html_escape(ucfirst($booking->payment_method)) . '</span>' : ''),
                $this->booking_presenter->format_payment_status_badge($booking->payment_status),
            );
            if ($userId > 0) {
                unset($row[5]);
            }
            $rows[] = array_values($row);
        }
        echo json_encode(array(
            'draw' => (int) $this->input->post('draw'),
            'recordsTotal' => $this->current_model->count_all_records(),
            'recordsFiltered' => $this->current_model->count_filtered_records(),
            'data' => $rows,
            'csrf_hash' => $this->security->get_csrf_hash(),
        ));
    }

    /** Where the traveller is now: street, area, city and country, leaving out parts the street already says. */
    private function travellerAddress($booking)
    {
        $address = trim((string) ($booking->traveller_drop_address1 ?? ''), " \t\n\r,.");
        foreach (array($booking->traveller_area ?? '', $booking->traveller_current_state ?? '', $booking->traveller_location ?? '') as $part) {
            $part = trim((string) $part);
            if ($part !== '' && !preg_match('/\b' . preg_quote($part, '/') . '\b/i', $address)) {
                $address .= ($address === '' ? '' : ', ') . $part;
            }
        }
        return $address;
    }

    private function bookingContact($name, $details)
    {
        $html = '<div class="smb-who"><b>' . html_escape($name ?: '—') . '</b>';
        foreach ($details as $detail) {
            $html .= smb_contact($detail[0], $detail[1]);
        }
        return $html . '</div>';
    }

    /* ADD PARCEL TO EXISTING BOOKING */
    public function add_parcel_ajax()
    {
        $this->admin_role_restricted(['super_admin', 'customer_support']);

        $booking_id  = (int) $this->input->post('booking_id');
        $item_name   = trim($this->input->post('item_name'));
        $category    = trim($this->input->post('category'));
        $item_size   = (float) $this->input->post('item_size');
        $notes       = trim($this->input->post('notes'));

        if (!$booking_id || !$item_name || !$category || $item_size <= 0) {
            $this->parcel_response(false, 'All fields are required and size must be greater than 0.');
            return;
        }

        $result = $this->bookings_model->add_parcel($booking_id, $item_name, $category, $item_size, $notes);
        $this->parcel_response(!empty($result['status']), $result['msg'] ?? 'Unable to add parcel.', $result);
    }


    /* REMOVE PARCEL FROM EXISTING BOOKING */
    public function remove_parcel_ajax()
    {
        $this->admin_role_restricted(['super_admin']);

        $booking_id = (int) $this->input->post('booking_id');
        $item_index = (int) $this->input->post('item_index'); // 0-based index
        $notes      = trim($this->input->post('notes'));

        if (!$booking_id) {
            $this->parcel_response(false, 'Invalid booking.');
            return;
        }

        $result = $this->bookings_model->remove_parcel($booking_id, $item_index, $notes);
        $this->parcel_response(!empty($result['status']), $result['msg'] ?? 'Unable to remove parcel.', $result);
    }


    /* CONTROLLED CANCELLATION OF A COMPLETED PARCEL BOOKING */
    public function cancel_parcel_ajax()
    {
        $this->admin_role_restricted(array('super_admin'));

        if (strtolower($this->input->method()) !== 'post') {
            $this->parcel_response(false, 'Invalid request method.');
            return;
        }

        $bookingId = (int) $this->input->post('booking_id', true);
        $reason = trim((string) $this->input->post('cancellation_reason', true));
        $refundStatus = strtolower(trim((string) $this->input->post('refund_status', true)));
        $refundReference = trim((string) $this->input->post('refund_reference', true));
        $refundAmount = trim((string) $this->input->post('refund_amount', true));

        if ($bookingId <= 0) {
            $this->parcel_response(false, 'Invalid booking.');
            return;
        }
        if (strlen($reason) < 5 || strlen($reason) > 500) {
            $this->parcel_response(false, 'Enter a cancellation reason between 5 and 500 characters.');
            return;
        }
        if (!in_array($refundStatus, array('refunded', 'not_required'), true)) {
            $this->parcel_response(false, 'Select a valid refund status.');
            return;
        }
        if ($refundAmount === '' || !is_numeric($refundAmount) || (float) $refundAmount < 0) {
            $this->parcel_response(false, 'Enter a valid refund amount.');
            return;
        }
        if ($refundStatus === 'refunded' && $refundReference === '') {
            $this->parcel_response(false, 'Enter the manual refund reference.');
            return;
        }
        if (strlen($refundReference) > 191) {
            $this->parcel_response(false, 'The refund reference is too long.');
            return;
        }

        $result = $this->bookings_model->cancel_parcel($bookingId, (int) $this->admin_details->id, array(
            'reason' => $reason,
            'refund_status' => $refundStatus,
            'refund_reference' => $refundReference,
            'refund_amount' => $refundAmount,
        ));

        $this->parcel_response(!empty($result['status']), $result['msg'] ?? 'Unable to cancel parcel.', $result);
    }


    /* LOAD ELIGIBLE DESTINATION TRAVELLERS FOR A PARCEL MOVE */
    public function move_parcel_context_ajax($bookingId)
    {
        $this->admin_role_restricted(array('super_admin'));

        if (strtolower($this->input->method()) !== 'post') {
            $this->parcel_response(false, 'Invalid request method.');
            return;
        }

        $result = $this->bookings_model->get_move_parcel_context((int) $bookingId);
        $this->parcel_response(!empty($result['status']), $result['msg'] ?? 'Unable to load eligible travellers.', $result);
    }


    /* MOVE A COMPLETED, UNSHIPPED PARCEL TO ANOTHER TRAVELLER */
    public function move_parcel_ajax()
    {
        $this->admin_role_restricted(array('super_admin'));

        if (strtolower($this->input->method()) !== 'post') {
            $this->parcel_response(false, 'Invalid request method.');
            return;
        }

        $bookingId = (int) $this->input->post('booking_id', true);
        $targetTravellerId = (int) $this->input->post('target_traveller_id', true);
        $reason = trim((string) $this->input->post('move_reason', true));

        if ($bookingId <= 0 || $targetTravellerId <= 0) {
            $this->parcel_response(false, 'Select a valid booking and destination traveller.');
            return;
        }
        if (strlen($reason) < 5 || strlen($reason) > 500) {
            $this->parcel_response(false, 'Enter a move reason between 5 and 500 characters.');
            return;
        }

        $result = $this->bookings_model->move_parcel(
            $bookingId,
            $targetTravellerId,
            (int) $this->admin_details->id,
            $reason
        );
        $this->parcel_response(!empty($result['status']), $result['msg'] ?? 'Unable to move parcel.', $result);
    }


    /* ========== View Booking ========== */
    public function view_booking($id)
    {
        $this->check_data_exists($id, 'id', 'bookings', 'admin');
        $bookings_details = $this->booking_read_model->get_booking_details_by_id($id);
        if (($this->admin_details->role ?? 'super_admin') === 'super_admin'
            && $bookings_details->payment_status === 'completed'
            && (int) $bookings_details->new === 0) {
            $this->bookings_model->update_new_status((int) $id);
        }
        $booking_reference = !empty($bookings_details->tracking_id)
            ? $bookings_details->tracking_id
            : '#' . (int) $bookings_details->id;
        $page_title = 'Booking Info: ' . $booking_reference;
        $this->admin_header($page_title, $page_title, true);
        $data['booking_reference'] = $booking_reference;
        $data['y'] = $bookings_details;
        $this->load->model('parcel_handover_model');
        $this->load->helper('sender');
        if (payment_status_normalize($bookings_details->payment_status) === 'completed'
            && empty($bookings_details->cancelled_at)
            && !in_array(strtolower(trim($bookings_details->status ?? '')), ['cancelled', 'canceled', 'declined', 'booking declined'], true)) {
            $stage = $this->parcel_handover_model->stages([$bookings_details])[(int) $id];
            $data['parcel_status'] = parcel_not_received($bookings_details) ? 'Parcel Not Received' : sender_steps()[$stage];
        }
        $data['booking_action_logs'] = $this->booking_action_log_model->getByBookingId((int) $id);
        $this->load->view('admin/bookings/view_booking', $data);
        $this->admin_footer();
    }


    /* ========== View Shipping ========== */
    public function view_shipping($booking_id)
    {
        $this->check_data_exists($booking_id, 'id', 'bookings', 'admin');

        $booking_details = $this->booking_read_model->get_booking_details_by_id($booking_id);
        $page_title = 'Shipping Info: ' . $booking_details->agent_name;
        $this->admin_header($page_title, $page_title);

        $shipping_details = $this->shipping_read_model->get_shipping_details_by_tracking_id($booking_details->tracking_id);

        $data['shipping_details'] = $shipping_details;
        $this->load->view('admin/bookings/view_booking', $data);
        $this->admin_footer();
    }


    public function edit_shipping($booking_id)
    {
        if ($this->input->method(true) !== 'POST' || !is_string($this->input->post('body'))) {
            show_error('A tracking note form is required.', 400);
            return;
        }
        $this->form_validation->set_rules('body', 'Update note', 'trim|max_length[500]');

        if ($this->form_validation->run()) {
            $this->shipping_model->edit_shipping($booking_id);
            $this->session->set_flashdata('status_msg', "Shipping updated successfully.");
            redirect($this->agent->referrer());
        } else {
            echo validation_errors();
        }
    }


    public function update_new_status($id)
    {
        $this->bookings_model->update_new_status($id);
        $this->session->set_flashdata('status_msg', 'Booking Marked as Seen.');
        redirect($this->agent->referrer());
    }


    public function confirm_booking($id)
    {
        $booking = $this->booking_read_model->get_booking_details_by_id((int) $id);
        if (!$booking) {
            show_404();
            return;
        }
        if (payment_status_normalize($booking->payment_status) === 'canceled') {
            $this->session->set_flashdata('status_msg_error', 'Cancelled parcels cannot be reconfirmed because their refund and audit history must be retained.');
            redirect($this->agent->referrer());
            return;
        }

        $confirmed = $this->bookings_model->confirm_booking($id);
        $this->session->set_flashdata($confirmed ? 'status_msg' : 'status_msg_error',
            $confirmed ? 'Booking Confirmed Successfully.' : 'Booking could not be confirmed. Please try again.');
        redirect($this->agent->referrer());
    }


    public function cancel_booking($id)
    {
        $this->admin_role_restricted(['super_admin']);

        // Direct URL cancellation is intentionally disabled. A cancellation
        // must include its reason and refund record through the controlled modal.
        $this->session->set_flashdata('status_msg_error', 'Use the Cancel Parcel action so the reason and refund details are recorded.');
        redirect($this->agent->referrer());
    }


    public function delete_booking($id)
    {
        $this->admin_role_restricted(['super_admin']);

        // Booking deletion is retired. Retaining the booking and its audit
        // trail is required for finance, shipping and customer history.
        $this->session->set_flashdata('status_msg_error', 'Booking deletion is disabled. Use Cancel Parcel instead.');
        redirect($this->agent->referrer());
    }


    public function delete_shipping($id)
    {
        $this->check_data_exists($id, 'id', 'shipping', 'admin');
        $this->shipping_model->delete_shipping($id);
        $this->session->set_flashdata('status_msg', 'Shipping data deleted successfully.');
        redirect($this->agent->referrer());
    }


    public function bulk_actions_booking()
    {
        $bulk_action_type = $this->input->post('bulk_action_type', TRUE);
        if (in_array($bulk_action_type, array('cancel', 'delete'), true)) {
            $this->admin_role_restricted(array('super_admin'));
        }

        if (in_array($bulk_action_type, array('cancel', 'delete'), true)) {
            $this->session->set_flashdata('status_msg_error', 'Parcels must be cancelled individually so each reason and refund record is captured.');
            redirect($this->agent->referrer());
            return;
        }

        $this->form_validation->set_rules('check_bulk_action', 'Bulk Select', 'trim');
        $selected_rows = $this->input->post('check_bulk_action', TRUE);

        if ($bulk_action_type === 'confirm' && is_array($selected_rows) && $this->get_admin_role() !== 'super_admin') {
            foreach ($selected_rows as $bookingId) {
                $booking = $this->booking_read_model->get_booking_details_by_id((int) $bookingId);
                if ($booking && payment_status_normalize($booking->payment_status) === 'canceled') {
                    $this->admin_role_restricted(array('super_admin'));
                }
            }
        }

        // Check if selected_rows is an array before counting
        if (is_array($selected_rows)) {
            $selected_rows_count = count($selected_rows);
        } else {
            $selected_rows_count = 0;
        }

        if ($this->form_validation->run()) {
            if ($selected_rows_count > 0) {
                $this->bookings_model->bulk_actions_booking($selected_rows);
            } else {
                $this->session->set_flashdata('status_msg_error', 'No item selected.');
            }
        } else {
            $this->session->set_flashdata('status_msg_error', 'Bulk action failed!');
        }
        redirect($this->agent->referrer());
    }

}
