<?php
defined('BASEPATH') or die('Direct access not allowed');

class Shipping extends MY_Controller
{
    private function jsonResponse($status, $message = '', array $extra = array())
    {
        echo json_encode(array_merge(array(
            'status' => $status,
            'msg' => $message,
            'csrf_hash' => $this->security->get_csrf_hash(),
        ), $extra));
    }

    public function __construct()
    {
        parent::__construct();
        $this->admin_restricted();
        $this->admin_shipping_restricted();
        $this->customer_support_restricted();
        $this->load->model('shipping_model');
        $this->load->model('shipping_read_model');
        $this->load->model('booking_read_model');
        $this->load->model('traveller_read_model');
        $this->load->model('ajax/travellers/arrivals_ajax', 'arrivals_model');
        $this->admin_details = $this->common_model->get_admin_details($this->session->admin_email);
    }

    public function index()
    {
        $this->load->model('ajax/shipping/shipping_records_ajax', 'shipping_records');
        $statuses = shipping_status_creation_options();
        $data['status_options'] = array_combine($statuses, array_map('shipping_status_label', $statuses)) + ['Delivered' => 'Delivered'];
        $data['delete_modal'] = $this->renderDeleteShippingModal(0, '');
        $data['country_options'] = $this->shipping_records->country_options();
        $data['staff_options'] = $this->shippingStaffOptions();
        $data['courier_options'] = shipping_courier_options();
        $data['current_admin_id'] = (int) $this->admin_details->id;
        $data['lock_staff_selection'] = ($this->admin_details->role ?? '') !== 'super_admin';

        $this->admin_header('Shipping', 'Shipping', true);
        $this->load->view('admin/shipping/all_shipping', $data);
        $this->admin_footer();
    }

    public function arrivals()
    {
        $this->admin_header('Arrivals', 'Arrivals', true);
        $this->load->view('admin/travellers/arrivals', array('can_record_payout' => ($this->admin_details->role ?? '') === 'super_admin'));
        $this->admin_footer();
    }

    public function arrivals_ajax()
    {
        $list = $this->arrivals_model->get_records();
        $data = array();
        $canRecordPayout = ($this->admin_details->role ?? '') === 'super_admin';
        $payoutStates = array();
        if ($canRecordPayout) {
            $this->load->model('traveller_payout_model');
            $payoutStates = $this->traveller_payout_model->get_arrival_payout_summaries(array_map(function ($row) { return (int) $row->id; }, $list));
        }

        $this->load->model('parcel_handover_model');
        $arrivals = $this->parcel_handover_model->arrival_summary(array_map(function ($row) { return (int) $row->id; }, $list));

        $sub = static function ($text) {
            return trim((string) $text) === '' ? '' : '<span class="smb-sub">' . html_escape($text) . '</span>';
        };
        foreach ($list as $traveller) {
            $shipping = $traveller->arrival_lifecycle;
            $shippingLabels = array('Needs Shipping'=>'Needs shipping', 'Partially Arranged'=>$traveller->shipping_count . ' of ' . $traveller->required_count . ' arranged', 'Fully Arranged'=>'Fully arranged', 'Cleared'=>'Cleared');
            if (!(int) $traveller->required_count) { $shippingLabels['Cleared'] = 'No shipping required'; }
            $shippingTones = array('Needs Shipping'=>'warn', 'Partially Arranged'=>'info', 'Fully Arranged'=>'ok', 'Cleared'=>'ok');
            $row = array(
                $this->arrivals_model->action_menu($traveller, $canRecordPayout),
                $traveller->arrival_date ? x_date($traveller->arrival_date) : '—',
                html_escape($traveller->fullname) . $this->arrivedControl($traveller, $arrivals[(int) $traveller->id] ?? null) . smb_contact('phone', $traveller->phone) . smb_contact('email', $traveller->email),
                smb_country($traveller->destination) . $sub(implode(', ', array_filter(array($traveller->destination_area ?? '', $traveller->arrival_state)))) . $sub($traveller->arrival_airport) . $sub($traveller->airline),
                (int) $traveller->booking_count . ((int) $traveller->booking_count === 1 ? ' booking' : ' bookings') . $sub((float) $traveller->booked_kg . ' kg'),
                '<span class="smb-pill smb-pill-' . $shippingTones[$shipping] . '">' . html_escape($shippingLabels[$shipping]) . '</span>',
            );
            if ($canRecordPayout) {
                $state = $payoutStates[(int) $traveller->id] ?? array('status'=>'unavailable');
                $tones = array('excluded'=>'mute', 'paid'=>'ok', 'unpaid'=>'warn', 'review'=>'warn', 'unavailable'=>'mute');
                $labels = array('excluded'=>'No payout due', 'paid'=>'Paid', 'unpaid'=>'Outstanding', 'review'=>'Review', 'unavailable'=>'Unavailable');
                $status = $state['status'];
                $payout = '<span class="smb-pill smb-pill-' . $tones[$status] . '">' . $labels[$status] . '</span>';
                foreach ($state['outstanding'] ?? array() as $currency => $amount) {
                    $payout .= $sub(($currency === 'GBP' ? '£' : 'CA$') . $amount);
                }
                $row[] = $payout;
            }
            $data[] = $row;
        }

        echo json_encode(array(
            'draw' => (int) $this->input->post('draw'),
            'recordsTotal' => $this->arrivals_model->count_all_records(),
            'recordsFiltered' => $this->arrivals_model->count_filtered_records(),
            'data' => $data,
            'csrf_hash' => $this->security->get_csrf_hash(),
        ));
    }

    // Record arrival without changing any later shipping status.
    private function arrivedControl($traveller, $summary)
    {
        if (!$summary) { return ''; }
        if ($summary['ready']) {
            return ' <button type="button" class="btn btn-primary btn-xs smb-mark-arrived" data-traveller-id="' . (int) $traveller->id . '" data-name="' . html_escape($traveller->fullname) . '" data-ready="' . count($summary['ready']) . '">Mark arrived</button>';
        }
        return $summary['arrived'] ? ' <span class="smb-pill smb-pill-ok">Arrived</span>' : '';
    }

    public function mark_arrived_ajax($travellerId)
    {
        if ($this->input->method() !== 'post') { show_error('Method not allowed.', 405); return; }
        if (!$this->arrivals_model->get_eligible_traveller((int) $travellerId)) {
            $this->jsonResponse(false, 'This traveller has no parcels to mark as arrived.');
            return;
        }
        $this->load->model('parcel_handover_model');
        $result = $this->parcel_handover_model->mark_arrived((int) $travellerId, (int) $this->admin_details->id);
        $this->jsonResponse($result['status'], $result['msg']);
    }

    public function arrival_traveller($id)
    {
        $traveller = $this->arrivals_model->get_eligible_traveller((int) $id);
        if (!$traveller) {
            show_404();
            return;
        }

        $pageTitle = 'Arrival: ' . $traveller->fullname;
        $data['y'] = $traveller;
        $data['booking_details'] = $this->traveller_read_model->get_booking_details_by_traveller_id((int) $id);
        $this->load->model('parcel_handover_model');
        if ($this->input->get('photos')) {
            $this->parcel_photo_updates($data['booking_details'], $this->parcel_handover_model->rows($data['booking_details']), $traveller);
            return;
        }
        $data['handovers'] = $this->parcel_handover_model->rows_with_links($data['booking_details']);
        $data['parcel_photos'] = $this->parcel_handover_model->photos($data['handovers'] ?? array());
        $data['staff_options'] = $this->shippingStaffOptions();
        $data['courier_options'] = shipping_courier_options();
        $data['current_admin_id'] = (int) $this->admin_details->id;
        $data['lock_staff_selection'] = ($this->admin_details->role ?? '') !== 'super_admin';
        $data['is_super_admin'] = ($this->admin_details->role ?? '') === 'super_admin';
        $this->admin_header($pageTitle, $pageTitle, true);
        $this->load->view('admin/travellers/arrival_profile', $data);
        $this->admin_footer();
    }

    public function records_ajax()
    {
        $this->load->model('ajax/shipping/shipping_records_ajax', 'current_model');
        $list = $this->current_model->get_records();
        $data = array();

        foreach ($list as $row) {
            $viewUrl = html_escape(base_url('shipping/view_shipping/' . (int) $row->booking_id));
            $pickup = trim((string) $row->pickup_address) ?: 'Not available';
            $dropoff = $row->dropoff_address ?: $this->composeAddress($row->receiver_address, $row->receiver_locality, $row->receiver_postcode);
            $dateAdded = strtotime($row->date_added ?: $row->booking_date_added);
            $data[] = array(
                '<button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#shippingActions"'
                    . ' data-booking-id="' . (int) $row->booking_id . '" data-reference="' . html_escape($row->tracking_id) . '"'
                    . ' data-delivery-state="' . (!empty($row->confirmed_booking_id) ? 'confirmed' : 'ready') . '"'
                    . ' aria-label="Shipping actions for ' . html_escape($row->tracking_id) . '"><i class="las la-ellipsis-v" aria-hidden="true"></i></button>',
                admin_record_status_pill(shipping_status_label($row->status, !empty($row->confirmed_booking_id))),
                '<a class="smb-mono" href="' . $viewUrl . '">' . html_escape($row->tracking_id) . '</a>',
                '<div class="smb-who"><b>' . html_escape($row->courier ?: 'Not Assigned') . '</b>'
                    . '<span class="smb-sub smb-mono">' . html_escape($row->carrier_tracking_id) . '</span></div>',
                $this->renderPersonCard($row->user_fullname, $row->user_phone, $row->user_email),
                $this->renderPersonCard($row->traveller_name, $row->traveller_contact, $row->traveller_email),
                '<div class="shipping-route"><div><i class="las la-box" aria-hidden="true"></i><span><span class="sr-only">Pickup: </span>' . nl2br(html_escape($pickup)) . '</span></div>'
                    . '<div class="smb-sub"><i class="las la-map-marker-alt" aria-hidden="true"></i><span><span class="sr-only">Drop-off: </span>' . nl2br(html_escape($dropoff ?: 'Not available')) . '</span></div></div>',
                smb_country($row->display_country),
                $dateAdded === false ? '—' : date('j M Y', $dateAdded),
                $this->renderStaffCell($row->staff_name ?? '', $row->staff_role ?? ''),
            );
        }

        echo json_encode(array(
            'draw' => (int) $this->input->post('draw'),
            'recordsTotal' => $this->current_model->count_all_records(),
            'recordsFiltered' => $this->current_model->count_filtered_records(),
            'data' => $data,
            'csrf_hash' => $this->security->get_csrf_hash(),
        ));
    }

    public function update_collection_address_ajax($travellerId)
    {
        if ($this->input->method(true) !== 'POST') {
            show_error('This action requires a valid form submission.', 405);
            return;
        }
        $result = $this->shipping_model->update_traveller_collection_address(
            (int) $travellerId,
            $this->input->post('collection_address', true),
            $this->input->post('address_token', true),
            (int) $this->admin_details->id
        );
        $this->jsonResponse(!empty($result['status']), $result['msg'] ?? '', $result);
    }

    public function payout_context_ajax($travellerId)
    {
        if (!$this->payoutRequestAllowed()) return;
        $this->load->model('traveller_payout_model');
        $result = $this->traveller_payout_model->get_payout_context((int) $travellerId);
        if (!empty($result['status'])) {
            $result['context']['request_key'] = bin2hex(random_bytes(16));
            $result['context']['history'] = array_map(function ($row) {
                return array('amount' => $row->amount, 'currency' => $row->currency,
                    'recorded_at' => x_date($row->recorded_at), 'time' => date('H:i', strtotime($row->recorded_at)),
                    'by' => $row->recorded_by,
                    'source' => $row->source === 'opening_balance' ? 'Opening balance' : 'Payout');
            }, $this->traveller_payout_model->get_traveller_history((int) $travellerId));
        }
        $this->jsonResponse(!empty($result['status']), $result['msg'] ?? '', $result);
    }

    public function mark_traveller_paid_ajax($travellerId)
    {
        if (!$this->payoutRequestAllowed()) return;
        $this->load->model('traveller_payout_model');
        $result = $this->traveller_payout_model->record_manual_payout((int) $travellerId, (int) $this->admin_details->id, array(
            'confirm_paid' => $this->input->post('confirm_paid', true),
            'request_key' => $this->input->post('request_key', true),
            'snapshot_token' => $this->input->post('snapshot_token', true),
        ));
        $this->jsonResponse(!empty($result['status']), $result['msg'] ?? '', $result);
    }

    private function payoutRequestAllowed()
    {
        if (($this->admin_details->role ?? '') !== 'super_admin') {
            show_error('Only Super Admin can record traveller payouts.', 403, 'Access Denied');
            return false;
        }
        if ($this->input->method(true) !== 'POST') {
            show_error('This action requires a valid form submission.', 405);
            return false;
        }
        return true;
    }

    public function search_bookings_ajax()
    {
        $query = trim((string) $this->input->post('query', true));
        $results = $this->shipping_read_model->search_bookings_for_shipping($query);
        $payload = array();

        foreach ($results as $row) {
            $payload[] = array(
                'booking_id' => (int) $row->id,
                'tracking_id' => $row->tracking_id,
                'shipping_exists' => !empty($row->shipping_record_id) || !empty($row->confirmed_booking_id),
                'shipping_status' => !empty($row->confirmed_booking_id) ? 'Delivered' : (!empty($row->shipping_record_id) ? shipping_status_label($row->shipping_status) : null),
                'user' => trim($row->user_fullname),
                'traveller' => trim($row->traveller_name),
                'pickup_address' => trim((string) $row->traveller_pickup_address),
                'dropoff_address' => $this->composeAddress($row->receiver_address, $row->receiver_locality, $row->receiver_postcode),
                'pickup_country' => $this->inferPickupCountryFromRow($row),
                'date_added' => x_datetime_full($row->date_added),
            );
        }

        $this->jsonResponse(true, '', array('results' => $payload));
    }

    public function shipping_context_ajax($bookingId)
    {
        $context = $this->shipping_read_model->get_booking_shipping_context((int) $bookingId);
        if (!$context) {
            $this->jsonResponse(false, 'Booking not found.');
            return;
        }

        $defaults = array(
            'booking_id' => (int) $context->id,
            'tracking_id' => $context->tracking_id,
            'carrier_tracking_id' => $context->carrier_tracking_id ?: '',
            'user' => $context->user_fullname ?: '',
            'user_phone' => $context->user_phone ?: '',
            'traveller' => $context->traveller_name ?: '',
            'pickup_address' => !empty($context->shipping_record_id)
                ? trim((string) $context->pickup_address)
                : trim((string) $context->traveller_pickup_address),
            'dropoff_address' => $context->dropoff_address ?: $this->composeAddress($context->receiver_address, $context->receiver_locality, $context->receiver_postcode),
            'pickup_country' => !empty($context->shipping_record_id)
                ? $context->pickup_country
                : $this->inferPickupCountryFromRow($context),
            'courier' => $context->courier ?: '',
            'staff_admin_id' => $context->staff_admin_id ? (int) $context->staff_admin_id : (int) $this->admin_details->id,
            'status' => shipping_status_normalize($context->status ?: 'Awaiting Collection'),
            'confirmed' => !empty($context->confirmed_booking_id),
            'status_next_options' => !empty($context->shipping_record_id)
                ? shipping_status_next_options($context->status)
                : shipping_status_creation_options(),
            'shipping_exists' => !empty($context->shipping_record_id),
        );

        $this->jsonResponse(true, '', array('context' => $defaults));
    }

    public function create_shipping_ajax()
    {
        $bookingId = (int) $this->input->post('booking_id');
        $this->form_validation->set_rules('booking_id', 'Booking', 'trim|required|integer');
        $this->form_validation->set_rules('carrier_tracking_id', 'Carrier Tracking ID', 'trim|required|max_length[150]');
        $this->form_validation->set_rules('pickup_address', 'Pickup Address', 'trim|required');
        $this->form_validation->set_rules('dropoff_address', 'Drop-off Address', 'trim|required');
        $this->form_validation->set_rules('pickup_country', 'Pickup Country', 'trim|required');
        $this->form_validation->set_rules('courier', 'Courier', 'trim|required');
        $this->form_validation->set_rules('status', 'Status', 'trim|required|in_list[Awaiting Collection,In Transit]');

        if (!$this->form_validation->run()) {
            $this->jsonResponse(false, strip_tags(validation_errors()), array('field_errors' => $this->form_validation->error_array()));
            return;
        }

        $result = $this->shipping_model->create_shipping_record($bookingId, $this->collectShippingPayload());
        $this->jsonResponse(!empty($result['status']), $result['msg'] ?? 'Unable to create shipping record.', $result);
    }

    public function edit_shipping_ajax($bookingId)
    {
        $bookingId = (int) $bookingId;
        $this->form_validation->set_rules('carrier_tracking_id', 'Carrier Tracking ID', 'trim|required|max_length[150]');
        $this->form_validation->set_rules('pickup_address', 'Pickup Address', 'trim|required');
        $this->form_validation->set_rules('dropoff_address', 'Drop-off Address', 'trim|required');
        $this->form_validation->set_rules('pickup_country', 'Pickup Country', 'trim|required');
        $this->form_validation->set_rules('courier', 'Courier', 'trim|required');


        if (!$this->form_validation->run()) {
            $this->jsonResponse(false, strip_tags(validation_errors()), array('field_errors' => $this->form_validation->error_array()));
            return;
        }

        $result = $this->shipping_model->update_shipping_record($bookingId, $this->collectShippingPayload());
        $this->jsonResponse(!empty($result['status']), $result['msg'] ?? 'Unable to update shipping record.', $result);
    }

    public function update_status_ajax($bookingId)
    {
        $bookingId = (int) $bookingId;
        $this->form_validation->set_rules('status', 'Status', 'trim|required|in_list[Awaiting Collection,In Transit]');
        $this->form_validation->set_rules('body', 'Update Note', 'trim');

        if (!$this->form_validation->run()) {
            $this->jsonResponse(false, strip_tags(validation_errors()));
            return;
        }

        $result = $this->shipping_model->add_tracking_update(
            $bookingId,
            $this->input->post('status', true),
            $this->input->post('body', true)
        );
        $this->jsonResponse(!empty($result['status']), $result['msg'] ?? 'Unable to add shipping update.', $result);
    }

    public function mark_not_received()
    {
        if (($this->admin_details->role ?? '') !== 'super_admin') {
            show_error('Only Super Admin can close a missed handover.', 403);
            return;
        }
        if ($this->input->method(true) !== 'POST') { show_error('POST required.', 405); return; }
        $trip = (int) $this->input->post('arrival_id');
        $id = (int) $this->input->post('booking_id');
        if ($this->input->post('confirm') !== 'yes' || !$this->arrivals_model->get_eligible_traveller($trip)) {
            show_error('Reopen the booking in Arrivals to confirm this action.', 400);
            return;
        }
        $this->load->model('bookings_model');
        $result = $this->bookings_model->mark_not_received($id, $trip, (int) $this->admin_details->id);
        $this->session->set_flashdata($result['status'] ? 'status_msg' : 'status_msg_error', $result['msg']);
        redirect('shipping/arrival_traveller/' . $trip . '#parcels');
    }

    public function mark_delivered($bookingId)
    {
        if ($this->input->method(true) !== 'POST') { show_error('POST required.', 405); return; }
        $bookingId = (int) $bookingId;
        $arrivalId = (int) $this->input->post('arrival_id');
        if ($arrivalId && !$this->arrivals_model->get_eligible_traveller($arrivalId)) {
            $this->jsonResponse(false, 'This trip is no longer available in Arrivals.');
            return;
        }
        $file = $_FILES['photo'] ?? [];
        $this->load->library('delivery_photo');
        $photo = ($file['error'] ?? null) === UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name'])
            ? $this->delivery_photo->encode($file['tmp_name']) : null;
        $result = $photo
            ? $this->shipping_model->confirm_delivery($bookingId, (int) $this->admin_details->id, $photo, $arrivalId, trim((string) $this->input->post('body', true)))
            : ['status' => false, 'msg' => 'Choose a valid JPG or PNG up to 5 MB and 16 megapixels.'];
        if ($this->input->is_ajax_request()) {
            $this->output->set_content_type('application/json');
            $this->jsonResponse($result['status'], $result['msg']);
            return;
        }
        $this->session->set_flashdata($result['status'] ? 'status_msg' : 'status_msg_error', $result['msg']);
        redirect($arrivalId ? 'shipping/arrival_traveller/' . $arrivalId . '#parcels' : 'shipping/view_shipping/' . $bookingId);
    }

    public function delivery_photo($bookingId)
    {
        $photo = $this->shipping_model->delivery_photo((int) $bookingId);
        if (!$photo) { show_404(); return; }
        $this->output->set_header('Cache-Control: private, no-store')
            ->set_header('X-Content-Type-Options: nosniff')
            ->set_content_type('image/jpeg')->set_output(base64_decode($photo));
    }

    public function view_shipping($bookingId)
    {
        $record = $this->shipping_read_model->get_shipping_record_view((int) $bookingId);
        if (!$record) {
            $this->session->set_flashdata('status_msg_error', 'Shipping record not found for that booking.');
            redirect('shipping');
        }

        $this->load->helper('sender');
        $this->load->model('parcel_handover_model');
        $data['delivered_at'] = $this->parcel_handover_model->delivery_time($bookingId);
        $data['confirmed'] = !empty($data['delivered_at']) || ($this->db->table_exists('historical_delivery_confirmations')
            && $this->db->where('booking_id', (int) $bookingId)->count_all_results('historical_delivery_confirmations') > 0);
        $data['record'] = $record;
        $data['history'] = $this->shipping_read_model->get_shipping_details_by_tracking_id($record->tracking_id);
        $data['staff_options'] = $this->shippingStaffOptions();
        $data['courier_options'] = shipping_courier_options();
        $data['current_admin_id'] = (int) $this->admin_details->id;
        $data['lock_staff_selection'] = ($this->admin_details->role ?? '') !== 'super_admin';
        $pageTitle = 'Shipping Details: ' . $record->carrier_tracking_id;
        $data['delete_modal'] = $this->renderDeleteShippingModal((int) $bookingId, $record->booking_tracking_id);
        $this->admin_header($pageTitle, $pageTitle, true);
        $this->load->view('admin/shipping/view_shipping', $data);
        $this->admin_footer();
    }

    public function delete_shipping($bookingId)
    {
		if ($this->input->method(TRUE) !== 'POST') {
			show_error('This action requires a valid form submission.', 405);
			return;
		}

        $result = $this->shipping_model->delete_shipping_record((int) $bookingId);
        $this->session->set_flashdata(!empty($result['status']) ? 'status_msg' : 'status_msg_error', $result['msg'] ?? 'Unable to delete shipping record.');
        redirect('shipping');
    }

    private function collectShippingPayload()
    {
        return array(
            'carrier_tracking_id' => $this->input->post('carrier_tracking_id', true),
            'pickup_address' => $this->input->post('pickup_address', true),
            'dropoff_address' => $this->input->post('dropoff_address', true),
            'pickup_country' => $this->input->post('pickup_country', true),
            'courier' => $this->input->post('courier', true),
            'staff_admin_id' => $this->resolveShippingStaffAdminId(),
            'status' => $this->input->post('status', true),
            'tracking_note' => $this->input->post('tracking_note', true),
        );
    }

    private function resolveShippingStaffAdminId()
    {
        if (($this->admin_details->role ?? '') !== 'super_admin') {
            return (int) $this->admin_details->id;
        }

        $requestedId = (int) $this->input->post('staff_admin_id', true);
        return $requestedId ?: (int) $this->admin_details->id;
    }

    private function shippingStaffOptions()
    {
        return $this->shipping_read_model->get_staff_options(
            (int) $this->admin_details->id,
            ($this->admin_details->role ?? '') === 'super_admin'
        );
    }

	private function renderDeleteShippingModal($bookingId, $trackingId)
	{
		$bookingId = (int) $bookingId;
		$action = html_escape(base_url('shipping/delete_shipping/' . $bookingId));
		$csrfName = html_escape($this->security->get_csrf_token_name());
		$csrfHash = html_escape($this->security->get_csrf_hash());

		return '<div class="modal fade" id="' . ($bookingId ? 'delete' . $bookingId : 'shippingListDelete') . '" role="dialog">
			<div class="modal-dialog"><div class="modal-content">
				<div class="modal-header"><button class="btn btn-danger btn-sm modal_close_btn pull-right" data-dismiss="modal" title="Close">&times;</button>
					<h4 class="modal-title">Delete: <span class="shipping-delete-reference">' . html_escape($trackingId) . '</span></h4></div>
				<div class="modal-body">Are you sure you want to permanently delete this shipping record?</div>
				<div class="modal-footer shipping-confirm-footer"><button type="button" data-dismiss="modal" class="btn btn-default"><i class="las la-times" aria-hidden="true"></i> No, Cancel</button><form method="post" action="' . $action . '">
					<input type="hidden" name="' . $csrfName . '" value="' . $csrfHash . '">
					<button type="submit" class="btn btn-sm btn-danger"><i class="las la-trash" aria-hidden="true"></i> Yes, Delete</button>
				</form></div>
			</div></div>
		</div>';
	}

    private function renderPersonCard($name, $phone, $email)
    {
        $html = '<div class="smb-who"><b>' . html_escape($name ?: 'N/A') . '</b>';

        return $html . smb_contact('phone', $phone) . smb_contact('email', $email) . '</div>';
    }

    private function renderStaffCell($name, $role)
    {
        if (!$name) {
            return '<span class="text-muted">Not Assigned</span>';
        }

        $designation = $role ? ucwords(str_replace('_', ' ', $role)) : 'Staff';

        return '<div class="smb-who"><b>' . html_escape($name) . '</b><span class="smb-sub">' . html_escape($designation) . '</span></div>';
    }

    private function composeAddress($address, $locality, $postcode)
    {
        $parts = array_filter(array_map('trim', array($address, $locality, $postcode)));
        return implode(', ', $parts);
    }

    private function inferPickupCountryFromRow($row)
    {
        if (!empty($row->traveller_pickup_country)) {
            return trim((string) $row->traveller_pickup_country);
        }
        $haystack = strtolower(trim(implode(' ', array_filter(array(
            $row->agent_address ?? '',
            $row->agent_locality ?? '',
            $row->traveller_current_state ?? '',
            $row->traveller_arrival_state ?? '',
        )))));

        if (strpos($haystack, 'canada') !== false || strpos($haystack, 'toronto') !== false || strpos($haystack, 'calgary') !== false || strpos($haystack, 'ottawa') !== false) {
            return 'Canada';
        }

        if (strpos($haystack, 'uk') !== false || strpos($haystack, 'united kingdom') !== false || strpos($haystack, 'england') !== false || strpos($haystack, 'london') !== false || strpos($haystack, 'manchester') !== false) {
            return 'United Kingdom';
        }

        return 'Nigeria';
    }
}
