<?php
defined('BASEPATH') or exit('Direct access to script not allowed');
require_once APPPATH . 'helpers/booking_capacity_helper.php';
require_once APPPATH . 'helpers/parcel_receipt_helper.php';

/* ===== Documentation =====
Name: Bookings_model
Role: Model
Description: Controls booking persistence, pricing updates, and booking-side effects
Controller: User_bookings, Admin_bookings, Home
Author: Sylvester Nmakwe
Date Created: 24th April, 2023
*/



class Bookings_model extends \MY_Model
{
	public $traveller_details;
	public function __construct()
	{
		parent::__construct();
		$this->table = 'bookings';
		$this->primary_cols = array('id');
		$this->load->model('booking_read_model');
		$this->load->model('traveller_read_model');
		$this->load->model('travellers_model');
		$this->load->model('finance_read_model');
		$this->load->model('shipping_read_model');
		$this->load->model('booking_action_log_model');
		$this->traveller_details = $this->traveller_read_model->get_traveller_details_by_id($this->session->id);
	}



	public function add_booking_to_db($id_photo, $selfie)
	{
		//generate and update tracking ID
		$tracking_id = generate_unique_tracking_id('bookings', 'tracking_id');

		$calculations = json_decode($this->input->post('price_calculations'));

		// ── EXPLICIT FIELD ALLOWLIST (SEC-007) ──
		$data = array(
			'status'            => booking_status_normalize('Pending'),
			'delivery_status'   => delivery_status_normalize('Pending'),
			'tracking_id'       => $tracking_id,
			'id_photo'          => $id_photo,
			'selfie'            => $selfie,
			'new'               => 0,
			'insurance'       => isset($calculations->insurance)     ? (float) $calculations->insurance     : 0,
			'total_amount'    => isset($calculations->totalAmount)   ? round((float) $calculations->totalAmount, 2)   : 0,
			'sub_total'       => isset($calculations->subTotal)      ? round((float) $calculations->subTotal, 2)      : 0,
			'vat'             => isset($calculations->vat)           ? round((float) $calculations->vat, 2)           : 0,
			'service_charge'  => isset($calculations->serviceCharge) ? round((float) $calculations->serviceCharge, 2) : 0,
			'selected_space'  => isset($calculations->selectedSpace) ? (float) $calculations->selectedSpace : 0,
			'selected_price'  => isset($calculations->selectedPrice) ? round((float) $calculations->selectedPrice, 2) : 0,
			'traveller_id'              => (int) $this->input->post('traveller_id', TRUE),
			'traveller_name'            => $this->input->post('traveller_name', TRUE),
			'traveller_email'           => $this->input->post('traveller_email', TRUE),
			'traveller_contact'         => $this->input->post('traveller_contact', TRUE),
			'traveller_departure_date'  => $this->input->post('traveller_departure_date', TRUE),
			'traveller_arrival_date'    => $this->input->post('traveller_arrival_date', TRUE),
			'traveller_drop_address1'   => $this->input->post('traveller_drop_address1', TRUE),
			'traveller_drop_date1'      => $this->input->post('traveller_drop_date1', TRUE),
			'traveller_drop_address2'   => $this->input->post('traveller_drop_address2', TRUE),
			'traveller_drop_date2'      => $this->input->post('traveller_drop_date2', TRUE),
			'traveller_departure_state' => $this->input->post('traveller_departure_state', TRUE),
			'traveller_current_state'   => $this->input->post('traveller_current_state', TRUE),
			'traveller_arrival_airport' => $this->input->post('traveller_arrival_airport', TRUE),
			'traveller_arrival_state'   => $this->input->post('traveller_arrival_state', TRUE),
			'agent_name'      => $this->input->post('agent_name', TRUE),
			'agent_phone'     => normalize_phone_number($this->input->post('agent_country_code', TRUE), $this->input->post('agent_phone', TRUE)),
			'agent_email'     => $this->input->post('agent_email', TRUE),
			'agent_address'   => $this->input->post('agent_address', TRUE),
			'agent_locality'  => $this->input->post('agent_locality', TRUE),
			'agent_postcode'  => $this->input->post('agent_postcode', TRUE),
			'receiver_name'      => $this->input->post('receiver_name', TRUE),
			'receiver_phone'     => normalize_phone_number($this->input->post('receiver_country_code', TRUE), $this->input->post('receiver_phone', TRUE)),
			'receiver_email'     => $this->input->post('receiver_email', TRUE),
			'receiver_address'   => $this->input->post('receiver_address', TRUE),
			'receiver_locality'  => $this->input->post('receiver_locality', TRUE),
			'receiver_postcode'  => $this->input->post('receiver_postcode', TRUE),
			'payment_method'  => $this->input->post('payment_method', TRUE),
			'items'           => $this->input->post('items', TRUE),
		);


		$this->db->trans_start();

		$this->db->insert('bookings', $data);

		//Update the tracking ID, used space and available space in the traveller table
		$this->travellers_model->update_traveller_space($data['traveller_id']);

		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			log_message('error', 'Transaction failed in ' . __METHOD__);
			return false;
		}

		$this->finance_read_model->clearFinanceSummaryCaches();
		$this->booking_read_model->clearBookingCountCaches();

		//Send email to Admin
		try {

			require_once 'application/third_party/mail.php';
			$mail->addAddress('onyekaesso10@gmail.com');
			$mail->AddEmbeddedImage('application/third_party/image/smblogo.png', 'logo', 'smblogo.png');
			$mail->isHTML(true); // Set email format to HTML
			$mail->Subject = "New Booking";
			$body = $this->load->view('mail/admin_booking_notify_email', $data, true);
			$mail->Body = $body;
			$mail->AltBody = $body;
			send_prepared_email($this, $mail, 'legacy_booking');
		} catch (Exception $e) {
		}

		return true;
	}


	public function edit_booking_to_db($id, $id_photo, $selfie)
	{
		//Get previous booking details
		$booking = $this->booking_read_model->get_booking_details_by_id($id);

		$calculations = json_decode($this->input->post('price_calculations'));

		// Define the file path
		$id_photo_path = 'assets/uploads/' . $booking->id_photo;
		$selfie_photo_path = 'assets/selfie/' . $booking->selfie;

		// Delete the image file
		($id_photo) ? unlink($id_photo_path) : '';
		($selfie) ? unlink($selfie_photo_path) : '';

		// ── EXPLICIT FIELD ALLOWLIST (SEC-007) ──
		$data = array(
			'status'            => booking_status_normalize('Pending'),
			'delivery_status'   => delivery_status_normalize('Pending'),
			'insurance'       => isset($calculations->insurance)     ? (float) $calculations->insurance     : 0,
			'total_amount'    => isset($calculations->totalAmount)   ? round((float) $calculations->totalAmount, 2)   : 0,
			'sub_total'       => isset($calculations->subTotal)      ? round((float) $calculations->subTotal, 2)      : 0,
			'vat'             => isset($calculations->vat)           ? round((float) $calculations->vat, 2)           : 0,
			'service_charge'  => isset($calculations->serviceCharge) ? round((float) $calculations->serviceCharge, 2) : 0,
			'selected_space'  => isset($calculations->selectedSpace) ? (float) $calculations->selectedSpace : 0,
			'selected_price'  => isset($calculations->selectedPrice) ? round((float) $calculations->selectedPrice, 2) : 0,
			'traveller_id'              => (int) $this->input->post('traveller_id', TRUE),
			'traveller_name'            => $this->input->post('traveller_name', TRUE),
			'traveller_email'           => $this->input->post('traveller_email', TRUE),
			'traveller_contact'         => $this->input->post('traveller_contact', TRUE),
			'traveller_departure_date'  => $this->input->post('traveller_departure_date', TRUE),
			'traveller_arrival_date'    => $this->input->post('traveller_arrival_date', TRUE),
			'traveller_drop_address1'   => $this->input->post('traveller_drop_address1', TRUE),
			'traveller_drop_date1'      => $this->input->post('traveller_drop_date1', TRUE),
			'traveller_drop_address2'   => $this->input->post('traveller_drop_address2', TRUE),
			'traveller_drop_date2'      => $this->input->post('traveller_drop_date2', TRUE),
			'traveller_departure_state' => $this->input->post('traveller_departure_state', TRUE),
			'traveller_current_state'   => $this->input->post('traveller_current_state', TRUE),
			'traveller_arrival_airport' => $this->input->post('traveller_arrival_airport', TRUE),
			'traveller_arrival_state'   => $this->input->post('traveller_arrival_state', TRUE),
			'agent_name'      => $this->input->post('agent_name', TRUE),
			'agent_phone'     => normalize_phone_number($this->input->post('agent_country_code', TRUE), $this->input->post('agent_phone', TRUE)),
			'agent_email'     => $this->input->post('agent_email', TRUE),
			'agent_address'   => $this->input->post('agent_address', TRUE),
			'agent_locality'  => $this->input->post('agent_locality', TRUE),
			'agent_postcode'  => $this->input->post('agent_postcode', TRUE),
			'receiver_name'      => $this->input->post('receiver_name', TRUE),
			'receiver_phone'     => normalize_phone_number($this->input->post('receiver_country_code', TRUE), $this->input->post('receiver_phone', TRUE)),
			'receiver_email'     => $this->input->post('receiver_email', TRUE),
			'receiver_address'   => $this->input->post('receiver_address', TRUE),
			'receiver_locality'  => $this->input->post('receiver_locality', TRUE),
			'receiver_postcode'  => $this->input->post('receiver_postcode', TRUE),
			'payment_method'  => $this->input->post('payment_method', TRUE),
			'items'           => $this->input->post('items', TRUE),
		);
		if ($id_photo) $data['id_photo'] = $id_photo;
		if ($selfie) $data['selfie'] = $selfie;


		$this->update($data, $id);

		//Update the tracking ID, used space and available space in the traveller table
		$this->travellers_model->update_traveller_space($data['traveller_id']);
		$this->finance_read_model->clearFinanceSummaryCaches();
		$this->booking_read_model->clearBookingCountCaches();

		return true;
	}


	public function get_available_bookings($limit, $offset)
	{
		$this->db->limit($limit, $offset); //limit to be used as per_page, offset to be used as pagination segment
		$this->db->order_by("date_added", "DESC"); //order by date_unix ASC so that the dates appear chronologically
		$query = $this->db->where('status', 'Available');
		$this->applyNotDeleted();
		$query = $this->db->get('bookings');
		if ($query->num_rows() > 0) {
			foreach ($query->result() as $row) {
				$data[] = $row;
			}
			return $data;
		}
		return false;
	}


	public function get_booking($limit, $offset)
	{
		$this->db->limit($limit, $offset); //limit to be used as per_page, offset to be used as pagination segment
		$this->db->order_by("date_added", "DESC"); //order by date_unix ASC so that the dates appear chronologically
		$this->applyNotDeleted();
		$query = $this->db->get_where('bookings');
		if ($query->num_rows() > 0) {
			foreach ($query->result() as $row) {
				$data[] = $row;
			}
			return $data;
		}
		return false;
	}


	public function count_available_bookings()
	{ //get all available booking
		$query = $this->db->where('status', 'Available');
		$this->applyNotDeleted();
		return $this->db->get_where('bookings')->num_rows();
	}


	public function count_pending_bookings()
	{ //get all available booking
		$query = $this->db->where('status', 'Pending');
		$this->applyNotDeleted();
		return $this->db->get_where('bookings')->num_rows();
	}


	public function count_unavailable_bookings()
	{ //get all available booking
		$query = $this->db->where('status', 'Unavailable');
		$this->applyNotDeleted();
		return $this->db->get_where('bookings')->num_rows();
	}


	public function count_bookings()
	{ //get all booking
		$this->applyNotDeleted();
		return $this->db->get_where('bookings')->num_rows();
	}


	public function approve_booking($id)
	{
		$data = array(
			'status' => booking_status_normalize('Approved'),
		);

		$this->update($data, $id);

		$y = $this->booking_read_model->get_booking_details_by_id($id);
		$data['agent_name'] = $y->agent_name;
		$data['agent_phone'] = $y->agent_phone;
		$data['agent_email'] = $y->agent_email;
		$data['receiver_name'] = $y->receiver_name;
		$data['receiver_phone'] = $y->receiver_phone;
		$data['receiver_email'] = $y->receiver_email;
		$data['total_amount'] = $y->total_amount;

		//get 75% of selected items
		$data['selected_amount'] = (75 / 100) * $y->selected_price;

		$data['tracking_id'] = $y->tracking_id;
		$data['date_added'] = x_datetime_full($y->date_added);
		$data['traveller_name'] = $y->traveller_name;
		$data['traveller_email'] = $y->traveller_email;
		//$data['traveller_available_space'] = $y->traveller_available_space;
		$data['traveller_drop_address1'] = ($y->traveller_drop_address1 == '') ? 'N/A' : $y->traveller_drop_address1;
		$data['traveller_drop_date1'] = ($y->traveller_drop_date1 == '') ? 'N/A' : x_date($y->traveller_drop_date1);
		$data['traveller_drop_address2'] = ($y->traveller_drop_address2 == '') ? 'N/A' : $y->traveller_drop_address2;
		$data['traveller_drop_date2'] = ($y->traveller_drop_date2 == '') ? 'N/A' : x_date($y->traveller_drop_date2);
		$data['traveller_contact'] = $y->traveller_contact;
		$data['traveller_departure_date'] = x_date($y->traveller_departure_date);
		$data['traveller_arrival_date'] = x_date($y->traveller_arrival_date);
		$data['traveller_departure_state'] = ($y->traveller_departure_state == '') ? 'N/A' : $y->traveller_departure_state;
		$data['currency_symbol'] = currency_symbol($y->currency);
		$data['items'] = $y->items;
		$data['insurance'] = ($y->insurance == '0') ? 'N/A' : $y->insurance;
		$data['new'] = 0;

		//Send email to agent
		try {

			require_once 'application/third_party/mail.php';
			$mail->addAddress($y->agent_email);
			//$mail->AddEmbeddedImage('application/third_party/image/check.png', 'check', 'check.png');
			$mail->AddEmbeddedImage('application/third_party/image/smblogo.png', 'logo', 'smblogo.png');
			$mail->isHTML(true); // Set email format to HTML
			$mail->Subject = "Booking Successful";
			$body = $this->load->view('mail/agent_booking_notify_email', $data, true);
			$mail->Body = $body;
			$mail->AltBody = $body;


			send_prepared_email($this, $mail, 'legacy_booking');
		} catch (Exception $e) {
		}

		//Send email to Traveller
		try {

			require_once 'application/third_party/mail.php';
			$mail->addAddress($y->traveller_email);
			//$mail->AddEmbeddedImage('application/third_party/image/check.png', 'check', 'check.png');
			$mail->AddEmbeddedImage('application/third_party/image/smblogo.png', 'logo', 'smblogo.png');
			$mail->isHTML(true); // Set email format to HTML
			$mail->Subject = "Bag Space Bought";
			$body = $this->load->view('mail/traveller_booking_notify_email', $data, true);
			$mail->Body = $body;
			$mail->AltBody = $body;


			send_prepared_email($this, $mail, 'legacy_booking');
		} catch (Exception $e) {
		}

		return;
	}


	public function decline_booking($id)
	{
		$data = array(
			'status' => booking_status_normalize('Declined'),
		);
		$this->db->where('id', $id);
		$this->db->update('bookings', $data);

		return;
	}


	public function confirm_booking($id)
	{
		if (!$this->db->trans_start()) { return false; }
		if ($this->db->table_exists('booking_checkouts')) {
			$lock = $this->db->dbdriver === 'sqlite3' ? '' : ' FOR UPDATE';
			$locked_booking = $this->db->query('SELECT * FROM bookings WHERE id = ?' . $lock, [(int) $id])->row();
			if (!$locked_booking || !booking_lock_traveller($this->db, $locked_booking->traveller_id)) {
				$this->db->trans_rollback(); return false;
			}
			if ($this->db->where('booking_id', (int) $id)->get('booking_checkouts')->row()
				&& payment_status_normalize($locked_booking->payment_status) !== 'completed') {
				$this->db->trans_rollback(); return false;
			}
		}

		$data = array(
			'payment_status' => payment_status_normalize('completed'),
		);
		$this->db->where('id', $id);
		$this->db->where('deleted_at IS NULL', null, false);
		$this->db->where("LOWER(TRIM(COALESCE(payment_status, ''))) NOT IN ('completed', 'complete', 'success', 'paid')", null, false);
		$updated = $this->db->update('bookings', $data);
		$claimed = $this->db->affected_rows() === 1;
		if (!$updated || !$claimed) {
			if (!$updated || !$this->db->trans_complete()) {
				$this->db->trans_rollback();
				return false;
			}
			$current = $this->booking_read_model->get_booking_details_by_id($id);
			return $current && empty($current->deleted_at) && payment_status_normalize($current->payment_status) === 'completed';
		}

		$booking = $this->booking_read_model->get_booking_details_by_id($id);
		if (!$booking || parcel_not_received($booking) || !empty($booking->deleted_at)) {
			$this->db->trans_rollback();
			return false;
		}
		$traveller_id = $booking->traveller_id;
		$email = $booking->agent_email;

		//Update the tracking ID, used space and available space in the traveller table
		if (!$this->travellers_model->update_traveller_space($traveller_id)) {
			$this->db->trans_rollback();
			return false;
		}

		if (!$this->db->trans_complete()) {
			$this->db->trans_rollback();
			log_message('error', 'Transaction failed in ' . __METHOD__);
			return false;
		}

		$this->finance_read_model->clearFinanceSummaryCaches();
		$this->booking_read_model->clearBookingCountCaches();

		$data['tracking_id'] = $booking->tracking_id;
		$data['total_amount'] = $booking->total_amount;
		$data['user_fullname'] = $booking->user_fullname;
		$data['agent_name'] = $booking->agent_name;
		$data['date_added'] = x_date($booking->date_added);
		$data['items'] = $booking->items;
		$data['insurance'] = $booking->insurance;
		$data['traveller_name'] = $booking->traveller_name;
		$data['traveller_contact'] = $booking->traveller_contact;
		$data['traveller_departure_state'] = $booking->traveller_departure_state;
		$data['traveller_drop_address1'] = $booking->traveller_drop_address1;
		$data['traveller_drop_date1'] = x_date($booking->traveller_drop_date1);
		$data['traveller_drop_address2'] = $booking->traveller_drop_address2 == '' ? 'N/A' : $booking->traveller_drop_address2;
		$data['traveller_drop_date2'] = $booking->traveller_drop_date2 == '' ? 'N/A' : $booking->traveller_drop_date2;
		$data['traveller_departure_date'] = x_date($booking->traveller_departure_date);
		$data['traveller_arrival_date'] = $booking->traveller_arrival_date == '' ? 'N/A' : x_date($booking->traveller_arrival_date);

		$data['traveller_current_state'] = $booking->traveller_current_state;
		$data['traveller_arrival_airport'] = $booking->traveller_arrival_airport;
		$data['traveller_arrival_state'] = $booking->traveller_arrival_state;
		$data['traveller_destination'] = isset($booking->traveller_destination) ? $booking->traveller_destination : $booking->traveller_arrival_state;
		$data['currency'] = currency_symbol_text($booking->currency);
		$data['currency_code'] = currency_code_normalize($booking->currency);

		// Send email to Admin and User
		// send_email_notification($this, 'customers@sharemybag.co.uk', 'New Booking', $data, 'admin_booking_notification_email');
		send_email_notification($this, $email, 'Booking Successful', $data, 'user_booking_notification_email');

		return true;
	}


	public function add_parcel($booking_id, $item_name, $category, $item_size, $notes = '')
	{
		if (!$this->db->trans_begin()) { return ['status' => false, 'msg' => 'Unable to update this booking.']; }
		$lock = $this->db->dbdriver === 'sqlite3' ? '' : ' FOR UPDATE';
		$booking = $this->db->query('SELECT * FROM bookings WHERE id = ?' . $lock, [(int) $booking_id])->row();
		if (!$booking || parcel_not_received($booking) || payment_status_normalize($booking->payment_status) !== 'completed') {
			$this->db->trans_rollback();
			return ['status' => false, 'msg' => 'Booking not found or not in a completed state.'];
		}

		$traveller = booking_lock_traveller($this->db, $booking->traveller_id);
		$capacity = $traveller ? booking_capacity_snapshot($this->db, $traveller) : false;
		if (!$capacity) { $this->db->trans_rollback(); return ['status' => false, 'msg' => 'Traveller not found.']; }
		$traveller->available_space = $capacity['available'];
		if (!$traveller) {
			$this->db->trans_rollback();
			return ['status' => false, 'msg' => 'Traveller not found.'];
		}

		if ($item_size <= 0 || $item_size > (float) $traveller->available_space) {
			$this->db->trans_rollback();
			return [
				'status' => false,
				'msg' => "Not enough space. Traveller only has {$traveller->available_space}KG available."
			];
		}

		$item_price = $this->calculate_item_price($category, $item_size, $booking->currency, $traveller);
		$new_item = [
			'item_name' => $item_name,
			'category'  => $category,
			'size'      => $item_size,
			'price'     => $item_price,
			'unit'      => booking_category_unit($category),
		];

		$current_items = json_decode($booking->items, true) ?: [];
		$current_items[] = $new_item;
		$new_items_json = json_encode($current_items);

		$old_total = (float) $booking->total_amount;
		$old_commission = (float) $booking->traveller_commission;
		$special_charge = booking_category_price_type($category) === 'special' ? 10.00 : 0.00;
		$new_total = round($old_total + $item_price + $special_charge, 2);
		$new_commission = round($old_commission + $this->get_category_commission_delta($category, $item_size, $traveller), 2);


		$this->db->where('id', $booking_id);
		$this->db->update('bookings', [
			'items'                => $new_items_json,
			'total_amount'         => $new_total,
			'selected_space'       => (float) $booking->selected_space + $item_size,
			'selected_price'       => round((float) $booking->selected_price + $item_price, 2),
			'traveller_commission' => $new_commission,
		]);

		if (!$this->travellers_model->update_traveller_space($booking->traveller_id)) {
			$this->db->trans_rollback();
			return ['status' => false, 'msg' => 'There is not enough available bag space for this change.'];
		}
		$this->log_parcel_change($booking_id, 'add', $new_item, $old_total, $new_total, $old_commission, $new_commission, $notes);

		$committed = $this->db->trans_complete();

		if (!$committed || $this->db->trans_status() === FALSE) {
			log_message('error', 'Transaction failed in ' . __METHOD__);
			return ['status' => false, 'msg' => 'Failed to update booking parcel.'];
		}

		$this->finance_read_model->clearFinanceSummaryCaches();
		$this->booking_read_model->clearBookingCountCaches();

		$this->notify_traveller_bag_update($booking, $traveller, 'add', $new_item, $new_total, $new_commission, $booking->currency);

		return [
			'status' => true,
			'msg' => 'Parcel added successfully. Traveller has been notified by email.',
			'new_total' => $new_total,
			'new_commission' => $new_commission,
		];
	}


	public function remove_parcel($booking_id, $item_index, $notes = '')
	{
		if (!$this->db->trans_begin()) { return ['status' => false, 'msg' => 'Unable to update this booking.']; }
		$lock = $this->db->dbdriver === 'sqlite3' ? '' : ' FOR UPDATE';
		$booking = $this->db->query('SELECT * FROM bookings WHERE id = ?' . $lock, [(int) $booking_id])->row();
		if (!$booking || parcel_not_received($booking) || payment_status_normalize($booking->payment_status) !== 'completed') {
			$this->db->trans_rollback();
			return ['status' => false, 'msg' => 'Booking not found or not in a completed state.'];
		}

		$traveller = booking_lock_traveller($this->db, $booking->traveller_id);
		$capacity = $traveller ? booking_capacity_snapshot($this->db, $traveller) : false;
		if (!$capacity) { $this->db->trans_rollback(); return ['status' => false, 'msg' => 'Traveller not found.']; }
		$traveller->available_space = $capacity['available'];
		$current_items = json_decode($booking->items, true) ?: [];

		if (!isset($current_items[$item_index])) {
			$this->db->trans_rollback();
			return ['status' => false, 'msg' => 'Item not found at the specified index.'];
		}

		if (count($current_items) <= 1) {
			$this->db->trans_rollback();
			return ['status' => false, 'msg' => 'Cannot remove the last item from a booking. Cancel the booking instead.'];
		}

		$removed_item = $current_items[$item_index];
		$removed_price = (float) ($removed_item['price'] ?? 0);
		$removed_size = (float) ($removed_item['size'] ?? 0);
		$removed_category = $removed_item['category'] ?? '';

		$old_total = (float) $booking->total_amount;
		$old_commission = (float) $booking->traveller_commission;
		$special_charge = booking_category_price_type($removed_category) === 'special' ? 10.00 : 0.00;
		$new_total = max(0, round($old_total - $removed_price - $special_charge, 2));
		$new_commission = max(0, round($old_commission - $this->get_category_commission_delta($removed_category, $removed_size, $traveller), 2));

		array_splice($current_items, $item_index, 1);
		$new_items_json = json_encode(array_values($current_items));
		$new_selected_space = max(0, (float) $booking->selected_space - $removed_size);


		$this->db->where('id', $booking_id);
		$this->db->update('bookings', [
			'items'                => $new_items_json,
			'total_amount'         => $new_total,
			'selected_space'       => $new_selected_space,
			'selected_price'       => max(0, round((float) $booking->selected_price - $removed_price, 2)),
			'traveller_commission' => $new_commission,
		]);

		if (!$this->travellers_model->update_traveller_space($booking->traveller_id)) {
			$this->db->trans_rollback();
			return ['status' => false, 'msg' => 'There is not enough available bag space for this change.'];
		}
		$this->log_parcel_change($booking_id, 'remove', $removed_item, $old_total, $new_total, $old_commission, $new_commission, $notes);

		$committed = $this->db->trans_complete();

		if (!$committed || $this->db->trans_status() === FALSE) {
			log_message('error', 'Transaction failed in ' . __METHOD__);
			return ['status' => false, 'msg' => 'Failed to update booking parcel.'];
		}

		$this->finance_read_model->clearFinanceSummaryCaches();
		$this->booking_read_model->clearBookingCountCaches();

		$this->notify_traveller_bag_update($booking, $traveller, 'remove', $removed_item, $new_total, $new_commission, $booking->currency);

		return [
			'status' => true,
			'msg' => 'Parcel removed successfully. Traveller has been notified by email.',
			'new_total' => $new_total,
			'new_commission' => $new_commission,
		];
	}


	private function calculate_item_price($category, $size, $currency, $traveller)
	{
		$route_pricing = booking_route_pricing($traveller->location, $traveller->destination);
		return round(booking_category_rate($route_pricing, $category) * $size, 2);
	}


	private function get_category_commission_delta($category, $size, $traveller = null)
	{
		if (!$traveller) {
			return 0.00;
		}

		$route_pricing = booking_route_pricing($traveller->location, $traveller->destination);
		return booking_category_commission_delta($route_pricing, $category, $size);
	}


	private function log_parcel_change($booking_id, $action, $item, $old_total, $new_total, $old_commission, $new_commission, $notes = '')
	{
		$admin = $this->common_model->get_admin_details($this->session->admin_email);
		$this->db->insert('booking_item_logs', [
			'booking_id'     => $booking_id,
			'admin_id'       => $admin ? $admin->id : 0,
			'action'         => $action,
			'item_name'      => $item['item_name'] ?? '',
			'category'       => $item['category'] ?? '',
			'item_price'     => $item['price'] ?? 0,
			'item_size'      => $item['size'] ?? 0,
			'old_total'      => $old_total,
			'new_total'      => $new_total,
			'old_commission' => $old_commission,
			'new_commission' => $new_commission,
			'notes'          => $notes,
		]);
	}


	private function notify_traveller_bag_update($booking, $traveller, $action, $item, $new_total, $new_commission, $currency)
	{
		$symbol = currency_symbol_text($currency);
		$action_word = ($action === 'add') ? 'added to' : 'removed from';
		$email_data = [
			'traveller_name'  => $traveller->fullname,
			'action_word'     => $action_word,
			'item_name'       => $item['item_name'] ?? '',
			'item_category'   => $item['category'] ?? '',
			'item_size'       => ($item['size'] ?? 0) . 'KG',
			'tracking_id'     => $booking->tracking_id,
			'new_total'       => $symbol . number_format($new_total, 2),
			'new_commission'  => $symbol . number_format($new_commission, 2),
			'currency_symbol' => $symbol,
		];

		$traveller_email = $booking->traveller_email ?? ($traveller->email ?? null);
		if ($traveller_email) {
			send_email_notification($this, $traveller_email, 'Your Bag Has Been Updated - ' . $booking->tracking_id, $email_data, 'traveller_bag_update_email');
		}

		send_email_notification($this, $_ENV['ADMIN_NOTIFICATION_EMAIL'] ?? 'customers@sharemybag.co.uk', 'Bag Updated: ' . $booking->tracking_id, $email_data, 'admin_general_notification_email');
	}


	/** Close a missed handover without cancelling payment or detaching the trip. */
	public function mark_not_received($id, $trip, $admin)
	{
		$error = ['status' => false, 'msg' => 'Cannot close this booking. Refresh the trip and check receipt, shipping and payout history.'];
		if ($id <= 0 || $trip <= 0 || $admin <= 0 || !$this->db->trans_begin()) { return $error; }
		$lock = $this->db->dbdriver === 'sqlite3' ? '' : ' FOR UPDATE';
		// Use the payout lock order. Recheck the trip in case the menu was opened before a move.
		$shipping = $this->db->query('SELECT id FROM shipping_records WHERE booking_id = ?' . $lock, [$id])->row();
		$booking = $this->db->query('SELECT * FROM bookings WHERE id = ?' . $lock, [$id])->row();
		if ($shipping || !parcel_can_report_missing($booking) || (int) $booking->traveller_id !== $trip) {
			$this->db->trans_rollback();
			return $error;
		}
		foreach (['delivery_proofs', 'historical_delivery_confirmations', 'traveller_payout_items'] as $table) {
			if ($table === 'historical_delivery_confirmations' && !$this->db->table_exists($table)) { continue; }
			if (!$this->db->table_exists($table) || $this->db->query("SELECT booking_id FROM $table WHERE booking_id = ?" . $lock, [$id])->row()) {
				$this->db->trans_rollback();
				return $error;
			}
		}
		$handover = $this->db->query('SELECT * FROM parcel_handovers WHERE booking_id = ? AND traveller_id = ?' . $lock, [$id, $trip])->row();
		if (!empty($handover->received_at) || !empty($handover->photo)) {
			$this->db->trans_rollback();
			return $error;
		}
		$changes = ['delivery_status' => 'Not Received', 'traveller_commission' => 0];
		$this->db->where('id', $id)->update('bookings', $changes);
		$saved = $this->db->select('delivery_status, traveller_commission')->where('id', $id)->get('bookings')->row();
		if (!parcel_not_received($saved) || (float) $saved->traveller_commission !== 0.0 || !$this->booking_action_log_model->record([
			'booking_id' => $id, 'booking_reference' => $booking->tracking_id,
			'action' => Booking_action_log_model::ACTION_NOT_RECEIVED, 'admin_id' => $admin,
			'from_traveller_id' => $trip, 'currency' => $booking->currency,
			'reason' => 'Parcel not received by traveller', 'refund_status' => 'not_required',
			'before_snapshot' => array_intersect_key((array) $booking, $changes), 'after_snapshot' => $changes,
		]) || !$this->db->trans_status()) {
			$this->db->trans_rollback();
			return $error;
		}
		if (!$this->db->trans_commit()) { return $error; }
		$this->finance_read_model->clearFinanceSummaryCaches();
		return ['status' => true, 'msg' => 'Parcel Not Received. Booking closed and commission excluded from payout.'];
	}

	public function cancel_parcel($id, $adminId, array $cancellation)
	{
		$id = (int) $id;
		$adminId = (int) $adminId;
		$reason = trim((string) ($cancellation['reason'] ?? ''));
		$refundStatus = strtolower(trim((string) ($cancellation['refund_status'] ?? '')));
		$refundReference = trim((string) ($cancellation['refund_reference'] ?? ''));
		$refundAmount = $cancellation['refund_amount'] ?? null;

		if ($id <= 0 || $adminId <= 0 || $reason === '') {
			return array('status' => false, 'msg' => 'A valid booking and cancellation reason are required.');
		}
		if (!in_array($refundStatus, array('refunded', 'not_required'), true)) {
			return array('status' => false, 'msg' => 'Select a valid refund status.');
		}
		if ($refundAmount === '' || $refundAmount === null || !is_numeric($refundAmount) || (float) $refundAmount < 0) {
			return array('status' => false, 'msg' => 'Enter a valid refund amount.');
		}
		if ($refundStatus === 'refunded' && $refundReference === '') {
			return array('status' => false, 'msg' => 'Enter the manual refund reference.');
		}

		$this->db->trans_begin();

		// Lock shipping before booking to match the shipping update workflow's
		// lock order and avoid a cancellation/status-update deadlock.
		$shipping = $this->db->query(
			'SELECT * FROM shipping_records WHERE booking_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
			array($id)
		)->row();
		$booking = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', array($id))->row();
		if (!$booking || parcel_not_received($booking) || (!empty($booking->deleted_at))) {
			$this->db->trans_rollback();
			return array('status' => false, 'msg' => 'Booking not found.');
		}

		$paymentStatus = payment_status_normalize($booking->payment_status);
		if ($paymentStatus === 'canceled') {
			$this->db->trans_rollback();
			return array('status' => false, 'msg' => 'This parcel has already been cancelled.');
		}
		if ($paymentStatus !== 'completed') {
			$this->db->trans_rollback();
			return array('status' => false, 'msg' => 'Only completed bookings can be cancelled.');
		}

		$shippingStatus = $shipping ? shipping_status_normalize($shipping->status) : null;
		if (in_array($shippingStatus, array('In Transit', 'Completed'), true)) {
			$this->db->trans_rollback();
			return array('status' => false, 'msg' => 'This parcel cannot be cancelled because shipping is already ' . $shippingStatus . '.');
		}

		$beforeTraveller = $this->db->select('id, original_bag_space, used_space, available_space')
			->where('id', (int) $booking->traveller_id)
			->get('travellers')->row_array();
		$shippingHistory = $shipping
			? $this->db->where('tracking_id', $booking->tracking_id)->order_by('date_added', 'ASC')->get('shipping')->result_array()
			: array();
		$beforeSnapshot = array(
			'booking' => $this->cancellation_booking_snapshot($booking),
			'traveller_capacity' => $beforeTraveller,
			'shipping_status' => $shippingStatus,
			'shipping_record' => $shipping ? (array) $shipping : null,
			'shipping_history' => $shippingHistory,
		);

		$refundAmount = round((float) $refundAmount, 2);
		if ($refundStatus === 'not_required') {
			$refundAmount = 0.00;
			$refundReference = '';
		}

		// An Awaiting Collection arrangement has not left the traveller yet.
		// Remove it from the live shipping queue while retaining its full details
		// in the append-only cancellation snapshot above.
		if ($shipping) {
			$this->db->where('id', (int) $shipping->id)->delete('shipping_records');
			$this->db->where('tracking_id', $booking->tracking_id)->delete('shipping');
		}

		$this->db->where('id', $id)->update('bookings', array(
			'payment_status' => payment_status_normalize('canceled'),
			'cancelled_at' => date('Y-m-d H:i:s'),
			'cancelled_by_admin_id' => $adminId,
			'cancellation_reason' => $reason,
			'refund_status' => $refundStatus,
			'refund_reference' => $refundReference !== '' ? $refundReference : null,
			'refund_amount' => number_format($refundAmount, 2, '.', ''),
		));

		if ($this->db->trans_status() === false) {
			$this->db->trans_rollback();
			return array('status' => false, 'msg' => 'Unable to cancel this parcel.');
		}

		if (!$this->travellers_model->update_traveller_space((int) $booking->traveller_id)) {
			$this->db->trans_rollback();
			return array('status' => false, 'msg' => 'Unable to restore traveller bag space. The parcel was not cancelled.');
		}
		$updatedBooking = $this->db->where('id', $id)->get('bookings')->row();
		$afterTraveller = $this->db->select('id, original_bag_space, used_space, available_space')
			->where('id', (int) $booking->traveller_id)
			->get('travellers')->row_array();
		$afterSnapshot = array(
			'booking' => $this->cancellation_booking_snapshot($updatedBooking),
			'traveller_capacity' => $afterTraveller,
			'shipping_status' => null,
		);

		$auditId = $this->booking_action_log_model->record(array(
			'booking_id' => $id,
			'booking_reference' => $booking->tracking_id ?? null,
			'action' => Booking_action_log_model::ACTION_CANCEL,
			'from_traveller_id' => (int) $booking->traveller_id,
			'admin_id' => $adminId,
			'reason' => $reason,
			'refund_status' => $refundStatus,
			'refund_reference' => $refundReference,
			'refund_amount' => $refundAmount,
			'currency' => $booking->currency ?? null,
			'before_snapshot' => $beforeSnapshot,
			'after_snapshot' => $afterSnapshot,
		));

		if (!$auditId || $this->db->trans_status() === false) {
			$this->db->trans_rollback();
			log_message('error', 'Cancellation audit failed for booking ' . $id);
			return array('status' => false, 'msg' => 'Cancellation was not saved because its audit record could not be created.');
		}

		$this->db->trans_commit();
		$this->finance_read_model->clearFinanceSummaryCaches();
		$this->booking_read_model->clearBookingCountCaches();
		$this->shipping_read_model->clearShippingCountCaches();
		$this->traveller_read_model->clearTravellerCountCaches();

		return array(
			'status' => true,
			'msg' => 'Parcel cancelled successfully. Traveller bag space has been restored.',
			'audit_id' => (int) $auditId,
		);
	}


	public function get_move_parcel_context($bookingId)
	{
		$bookingId = (int) $bookingId;
		$booking = $this->booking_read_model->get_booking_details_by_id($bookingId);
		if (!$booking || parcel_not_received($booking) || payment_status_normalize($booking->payment_status) !== 'completed') {
			return array('status' => false, 'msg' => 'Only completed parcel bookings can be moved.');
		}

		$shipping = $this->shipping_read_model->get_shipping_record_by_booking_id($bookingId);
		if ($shipping) {
			return array('status' => false, 'msg' => 'A shipping record already exists for this parcel. Move it before arranging shipping.');
		}

		$sourceTraveller = $this->traveller_read_model->get_traveller_details_by_id((int) $booking->traveller_id);
		if (!$sourceTraveller) {
			return array('status' => false, 'msg' => 'The current traveller could not be found.');
		}

		$this->db->select('id, fullname, location, destination, travel_date, arrival_date, available_space');
		$this->db->from('travellers');
		$this->db->where('id !=', (int) $sourceTraveller->id);
		$this->db->where('status', traveller_status_normalize('Approved'));
		$this->db->where('bag_locked', 0);
		$this->db->where('available_space >=', (float) $booking->selected_space);
		$this->db->where('travel_date >=', traveller_minimum_bookable_date());
		$this->db->where('location', $sourceTraveller->location);
		$this->db->where('destination', $sourceTraveller->destination);
		$this->db->where('deleted_at IS NULL', null, false);
		$this->db->order_by('travel_date', 'ASC');
		$this->db->order_by('fullname', 'ASC');
		$travellers = $this->db->get()->result();

		$options = array();
		foreach ($travellers as $traveller) {
			$options[] = array(
				'id' => (int) $traveller->id,
				'fullname' => $traveller->fullname,
				'location' => $traveller->location,
				'destination' => $traveller->destination,
				'travel_date' => substr((string) $traveller->travel_date, 0, 10),
				'travel_date_label' => x_day_ordinal($traveller->travel_date) . ' of ' . x_month_long($traveller->travel_date) . ' ' . x_year_long($traveller->travel_date),
				'arrival_date' => substr((string) $traveller->arrival_date, 0, 10),
				'available_space' => (float) $traveller->available_space,
			);
		}

		return array(
			'status' => true,
			'context' => array(
				'booking_id' => $bookingId,
				'booking_reference' => $booking->tracking_id,
				'parcel_size' => (float) $booking->selected_space,
				'current_traveller' => $sourceTraveller->fullname,
				'route' => trim((string) $sourceTraveller->location) . ' - ' . trim((string) $sourceTraveller->destination),
				'eligible_travellers' => $options,
			),
		);
	}


	public function move_parcel($bookingId, $targetTravellerId, $adminId, $reason)
	{
		$bookingId = (int) $bookingId;
		$targetTravellerId = (int) $targetTravellerId;
		$adminId = (int) $adminId;
		$reason = trim((string) $reason);

		if ($bookingId <= 0 || $targetTravellerId <= 0 || $adminId <= 0 || $reason === '') {
			return array('status' => false, 'msg' => 'A booking, destination traveller, and move reason are required.');
		}

		$this->db->trans_begin();

		// Shipping is locked first to match the shipping workflow lock order.
		$shipping = $this->db->query(
			'SELECT * FROM shipping_records WHERE booking_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
			array($bookingId)
		)->row();
		if ($shipping) {
			$this->db->trans_rollback();
			return array('status' => false, 'msg' => 'A shipping record already exists for this parcel. Move it before arranging shipping.');
		}

		$booking = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', array($bookingId))->row();
		if (!$booking || parcel_not_received($booking) || !empty($booking->deleted_at)) {
			$this->db->trans_rollback();
			return array('status' => false, 'msg' => 'Booking not found.');
		}
		if (payment_status_normalize($booking->payment_status) !== 'completed') {
			$this->db->trans_rollback();
			return array('status' => false, 'msg' => 'Only completed parcel bookings can be moved.');
		}

		$sourceTravellerId = (int) $booking->traveller_id;
		if ($sourceTravellerId === $targetTravellerId) {
			$this->db->trans_rollback();
			return array('status' => false, 'msg' => 'Select a different traveller.');
		}

		$lockedTravellerIds = array($sourceTravellerId, $targetTravellerId);
		sort($lockedTravellerIds, SORT_NUMERIC);
		$travellerRows = $this->db->query(
			'SELECT * FROM travellers WHERE id IN (?, ?) ORDER BY id ASC FOR UPDATE',
			$lockedTravellerIds
		)->result();
		$travellers = array();
		foreach ($travellerRows as $traveller) {
			$travellers[(int) $traveller->id] = $traveller;
		}

		$sourceTraveller = $travellers[$sourceTravellerId] ?? null;
		$targetTraveller = $travellers[$targetTravellerId] ?? null;
		if (!$sourceTraveller || !$targetTraveller || !empty($targetTraveller->deleted_at)) {
			$this->db->trans_rollback();
			return array('status' => false, 'msg' => 'The selected traveller is unavailable.');
		}

		if (traveller_status_normalize($targetTraveller->status) !== traveller_status_normalize('Approved')) {
			$this->db->trans_rollback();
			return array('status' => false, 'msg' => 'The selected traveller is not approved.');
		}
		if ((int) $targetTraveller->bag_locked === 1 || !traveller_is_bookable_by_cutoff($targetTraveller->travel_date)) {
			$this->db->trans_rollback();
			return array('status' => false, 'msg' => 'The selected traveller is no longer available for bookings.');
		}

		$sourceRoute = strtolower(trim((string) $sourceTraveller->location)) . '|' . strtolower(trim((string) $sourceTraveller->destination));
		$targetRoute = strtolower(trim((string) $targetTraveller->location)) . '|' . strtolower(trim((string) $targetTraveller->destination));
		if ($sourceRoute !== $targetRoute) {
			$this->db->trans_rollback();
			return array('status' => false, 'msg' => 'The selected traveller must have the same origin and destination.');
		}

		$targetCapacity = booking_capacity_snapshot($this->db, $targetTraveller);
		if (!$targetCapacity || $targetCapacity['overcommitted']) {
			$this->db->trans_rollback();
			return ['status' => false, 'msg' => 'Unable to confirm the selected traveller capacity.'];
		}
		$targetTraveller->available_space = $targetCapacity['available'];
		$parcelSize = (float) $booking->selected_space;
		if ($parcelSize <= 0 || (float) $targetTraveller->available_space < $parcelSize) {
			$this->db->trans_rollback();
			return array('status' => false, 'msg' => 'The selected traveller does not have enough available bag space.');
		}

		$beforeSnapshot = array(
			'booking' => $this->booking_assignment_snapshot($booking),
			'source_traveller' => $this->traveller_capacity_snapshot($sourceTraveller),
			'target_traveller' => $this->traveller_capacity_snapshot($targetTraveller),
		);

		$this->db->where('id', $bookingId)->update('bookings', array(
			'traveller_id' => $targetTravellerId,
			'traveller_name' => $this->bounded_booking_text($targetTraveller->fullname, 100),
			'traveller_contact' => $this->bounded_booking_text($targetTraveller->phone, 50),
			'traveller_email' => $this->bounded_booking_text($targetTraveller->email, 100),
			'traveller_departure_date' => $this->bounded_booking_text($targetTraveller->travel_date, 100),
			'traveller_arrival_date' => $this->bounded_booking_text($targetTraveller->arrival_date, 50),
			'traveller_departure_state' => $this->bounded_booking_text($targetTraveller->departure_state, 100),
			'traveller_current_state' => $this->bounded_booking_text($targetTraveller->current_state, 100),
			'traveller_arrival_state' => $this->bounded_booking_text($targetTraveller->arrival_state, 100),
			'traveller_destination' => $this->bounded_booking_text($targetTraveller->destination, 100),
			'traveller_arrival_airport' => $this->bounded_booking_text($targetTraveller->arrival_airport, 100),
			'traveller_drop_address1' => $this->bounded_booking_text($targetTraveller->drop_address1, 100),
			'traveller_drop_date1' => $this->bounded_booking_text($targetTraveller->drop_date1, 50),
			'traveller_drop_address2' => $this->bounded_booking_text($targetTraveller->drop_address2, 100),
			'traveller_drop_date2' => $this->bounded_booking_text($targetTraveller->drop_date2, 50),
		));

		if ($this->db->trans_status() === false) {
			$this->db->trans_rollback();
			return array('status' => false, 'msg' => 'Unable to move this parcel.');
		}

		foreach ($lockedTravellerIds as $travellerId) {
			if (!$this->travellers_model->update_traveller_space($travellerId)) {
				$this->db->trans_rollback();
				return array('status' => false, 'msg' => 'Unable to recalculate traveller bag space.');
			}
		}

		$updatedBooking = $this->db->where('id', $bookingId)->get('bookings')->row();
		$updatedSource = $this->db->where('id', $sourceTravellerId)->get('travellers')->row();
		$updatedTarget = $this->db->where('id', $targetTravellerId)->get('travellers')->row();
		$afterSnapshot = array(
			'booking' => $this->booking_assignment_snapshot($updatedBooking),
			'source_traveller' => $this->traveller_capacity_snapshot($updatedSource),
			'target_traveller' => $this->traveller_capacity_snapshot($updatedTarget),
		);

		$auditId = $this->booking_action_log_model->record(array(
			'booking_id' => $bookingId,
			'booking_reference' => $booking->tracking_id ?? null,
			'action' => Booking_action_log_model::ACTION_MOVE,
			'from_traveller_id' => $sourceTravellerId,
			'to_traveller_id' => $targetTravellerId,
			'admin_id' => $adminId,
			'reason' => $reason,
			'currency' => $booking->currency ?? null,
			'before_snapshot' => $beforeSnapshot,
			'after_snapshot' => $afterSnapshot,
		));

		if (!$auditId || $this->db->trans_status() === false) {
			$this->db->trans_rollback();
			log_message('error', 'Move audit failed for booking ' . $bookingId);
			return array('status' => false, 'msg' => 'The parcel was not moved because its audit record could not be created.');
		}

		$this->db->trans_commit();
		$this->finance_read_model->clearFinanceSummaryCaches();
		$this->booking_read_model->clearBookingCountCaches();
		$this->shipping_read_model->clearShippingCountCaches();
		$this->traveller_read_model->clearTravellerCountCaches();

		return array(
			'status' => true,
			'msg' => 'Parcel moved successfully to ' . $targetTraveller->fullname . '.',
			'audit_id' => (int) $auditId,
		);
	}


	private function booking_assignment_snapshot($booking)
	{
		if (!$booking) {
			return null;
		}

		return array(
			'id' => (int) $booking->id,
			'tracking_id' => $booking->tracking_id ?? null,
			'traveller_id' => (int) $booking->traveller_id,
			'traveller_name' => $booking->traveller_name ?? null,
			'traveller_email' => $booking->traveller_email ?? null,
			'traveller_departure_date' => $booking->traveller_departure_date ?? null,
			'traveller_destination' => $booking->traveller_destination ?? null,
			'selected_space' => (float) $booking->selected_space,
			'traveller_commission' => (float) $booking->traveller_commission,
			'payment_status' => $booking->payment_status ?? null,
		);
	}


	private function traveller_capacity_snapshot($traveller)
	{
		if (!$traveller) {
			return null;
		}

		return array(
			'id' => (int) $traveller->id,
			'fullname' => $traveller->fullname ?? null,
			'location' => $traveller->location ?? null,
			'destination' => $traveller->destination ?? null,
			'travel_date' => $traveller->travel_date ?? null,
			'original_bag_space' => (float) $traveller->original_bag_space,
			'used_space' => (float) $traveller->used_space,
			'available_space' => (float) $traveller->available_space,
		);
	}


	private function bounded_booking_text($value, $maximumLength)
	{
		$value = trim((string) $value);
		return function_exists('mb_substr')
			? mb_substr($value, 0, $maximumLength)
			: substr($value, 0, $maximumLength);
	}


	private function cancellation_booking_snapshot($booking)
	{
		if (!$booking) {
			return null;
		}

		return array(
			'id' => (int) $booking->id,
			'tracking_id' => $booking->tracking_id ?? null,
			'traveller_id' => (int) $booking->traveller_id,
			'selected_space' => (float) $booking->selected_space,
			'payment_status' => $booking->payment_status ?? null,
			'delivery_status' => $booking->delivery_status ?? null,
			'total_amount' => isset($booking->total_amount) ? (float) $booking->total_amount : null,
			'currency' => $booking->currency ?? null,
			'cancelled_at' => $booking->cancelled_at ?? null,
			'cancelled_by_admin_id' => isset($booking->cancelled_by_admin_id) ? (int) $booking->cancelled_by_admin_id : null,
			'cancellation_reason' => $booking->cancellation_reason ?? null,
			'refund_status' => $booking->refund_status ?? null,
			'refund_reference' => $booking->refund_reference ?? null,
			'refund_amount' => isset($booking->refund_amount) ? (float) $booking->refund_amount : null,
		);
	}


	public function update_new_status($id)
	{
		$data['new'] = 1;
		$this->db->where('id', $id);
		$this->db->update('bookings', $data);

		return;
	}


	public function delete_booking($id)
	{
		// Retrieve the selected_space value from the bookings table
		$y = $this->booking_read_model->get_booking_details_by_id($id);
		if (!$y || parcel_not_received($y)) {
			return false;
		}
		$selected_space = $y->selected_space;

		$this->db->trans_start();

		// Soft delete the booking from the bookings table
		$this->softDelete($id);

		// Retrieve the traveller_id from the booking
		$traveller_id = $y->traveller_id;

		if (!$this->travellers_model->update_traveller_space($traveller_id)) {
			$this->db->trans_rollback(); return false;
		}

		// Delete rows from the shipping table with the same Tracking ID
		$this->db->delete('shipping', array('tracking_id' => $y->tracking_id));

		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			log_message('error', 'Transaction failed in ' . __METHOD__);
			return false;
		}

		$this->finance_read_model->clearFinanceSummaryCaches();
		$this->booking_read_model->clearBookingCountCaches();
		$this->shipping_read_model->clearShippingCountCaches();

		return true;
	}


	public function bulk_actions_booking($selected_rows)
	{
		$bulk_action_type = $this->input->post('bulk_action_type', TRUE);

		if (!is_array($selected_rows) || !$selected_rows) {
			return;
		}
		$ids = array_unique(array_map('intval', $selected_rows));
		if ($bulk_action_type === 'confirm') {
			$confirmed = 0;
			foreach ($ids as $id) {
				if ($this->confirm_booking($id)) {
					$confirmed++;
				}
			}
			$failed = count($ids) - $confirmed;
			$message = sprintf('%d booking%s confirmed.', $confirmed, $confirmed === 1 ? '' : 's');
			if ($failed) {
				$message .= sprintf(' %d could not be confirmed.', $failed);
			}
			$this->session->set_flashdata($failed ? 'status_msg_error' : 'status_msg', $message);
		} elseif ($bulk_action_type === 'update_new_status') {
			foreach ($ids as $id) {
				$this->update_new_status($id);
			}
			$this->session->set_flashdata('status_msg', 'Selected bookings marked as seen.');
		}
	}
}
