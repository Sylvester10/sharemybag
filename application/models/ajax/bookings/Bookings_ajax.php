<?php
defined('BASEPATH') or exit('No direct script access allowed');


class Bookings_ajax extends CI_Model
{
	protected $listStatus = null;
	/** Limit the list to one sender (user profile bookings). */
	public $userId = null;

    private function scope()
    {
        $this->db->from('bookings');
        $this->db->join('travellers', 'bookings.traveller_id = travellers.id', 'left');
        ci_where_not_deleted($this->db, 'bookings');
        ci_where_not_deleted($this->db, 'travellers');
        if ($this->listStatus !== null) {
            $this->db->where('bookings.payment_status', $this->listStatus);
        }
        if ($this->userId !== null) {
            $this->db->where('bookings.user_id', (int) $this->userId);
        }
    }

    private function filteredScope()
    {
        $this->scope();
        $search = datatable_search_value();
        if ($search !== '') {
            $columns = array('tracking_id', 'id', 'date_added', 'currency', 'user_fullname', 'user_email',
                'agent_name', 'agent_phone', 'agent_email', 'agent_address', 'agent_locality', 'agent_postcode',
                'traveller_name', 'traveller_contact', 'traveller_current_state', 'traveller_arrival_state', 'traveller_departure_date',
                'receiver_name', 'receiver_phone', 'receiver_email', 'receiver_address', 'receiver_locality', 'receiver_postcode', 'items', 'need_help', 'payment_method', 'payment_status');
            $this->db->group_start();
            foreach ($columns as $column) {
                $this->db->or_like('bookings.' . $column, $search);
            }
            $this->db->group_end();
        }
    }

    public function get_records()
    {
        $this->filteredScope();
        $this->db->select('bookings.*, travellers.destination AS traveller_destination, travellers.area AS traveller_area, travellers.location AS traveller_location, shipping_records.id AS shipping_record_id');
        $this->db->join('shipping_records', 'shipping_records.booking_id = bookings.id', 'left');
        $sortable = array(2 => 'date_added', 3 => 'need_help', 4 => 'traveller_name', 5 => 'user_fullname', 6 => 'agent_name',
            7 => 'receiver_name', 9 => 'traveller_commission', 10 => 'payment_method', 11 => 'payment_status');
        if ($this->userId !== null) {
            // The profile table has no SMB user column.
            $sortable = array(2 => 'date_added', 3 => 'need_help', 4 => 'traveller_name', 5 => 'agent_name', 6 => 'receiver_name',
                8 => 'traveller_commission', 9 => 'payment_method', 10 => 'payment_status');
        }
        $order = $_POST['order'][0] ?? array();
        $column = $sortable[(int) ($order['column'] ?? 2)] ?? 'date_added';
        $direction = ($order['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $this->db->order_by('bookings.' . $column, $direction);
        $this->db->order_by('bookings.id', $direction);
        $length = (int) ($_POST['length'] ?? 10);
        if ($length !== -1) {
            $this->db->limit(max(1, $length), max(0, (int) ($_POST['start'] ?? 0)));
        }
        return $this->db->get()->result();
    }

    public function count_filtered_records()
    {
        $this->filteredScope();
        return $this->db->count_all_results();
    }

    public function count_all_records()
    {
        $this->scope();
        return $this->db->count_all_results();
    }

    public function actions($booking, $isSuperAdmin = false)
	{
		$paymentStatus = payment_status_normalize($booking->payment_status);
		$viewAction = '<p><a type="button" href="' . base_url('admin_bookings/view_booking/' . $booking->id) . '" class="btn btn-default btn-sm btn-block action-btn clickable"> <i class="las la-eye" style="color: green"></i> &nbsp; View Booking </a></p>';

		if ($paymentStatus === 'canceled') {
			return $viewAction;
		}

		if ($paymentStatus !== 'completed') {
			if (get_instance()->get_admin_role() === 'customer_support') {
				return $viewAction;
			}
			return $viewAction
				. '<p><a type="button" href="' . base_url('admin_bookings/confirm_booking/' . $booking->id) . '" class="btn btn-default btn-sm btn-block action-btn clickable"> <i class="las la-check" style="color: green"></i> &nbsp; Confirm Booking </a></p>';
		}

		$invoiceAction = '<p><a type="button" href="' . base_url('admin/invoice/' . $booking->id) . '" target="_blank" class="btn btn-default btn-sm btn-block action-btn clickable"> <i class="las la-file-invoice" style="color: #0c6cf2"></i> &nbsp; View Invoice </a></p>';
		$seenAction = '';
		if ($booking->new != 1 && get_instance()->get_admin_role() !== 'customer_support') {
			$seenAction = '<p><a type="button" href="' . base_url('admin_bookings/update_new_status/' . $booking->id) . '" class="btn btn-default btn-sm btn-block action-btn clickable"> <i class="las la-eye" style="color: green"></i> &nbsp; Mark as Seen </a></p>';
		}

		$moveAction = '';
		$cancelAction = '';
		if (parcel_not_received($booking)) {
			return $viewAction . $invoiceAction . $seenAction;
		}
		if ($isSuperAdmin) {
			if (empty($booking->shipping_record_id)) {
				$moveAction = '<p><button type="button" class="btn btn-primary btn-sm btn-block action-btn clickable open-move-parcel"'
					. ' data-booking-id="' . (int) $booking->id . '"'
					. ' data-booking-reference="' . html_escape($booking->tracking_id) . '">'
					. '<i class="las la-exchange-alt"></i> &nbsp; Move Parcel</button></p>';
			}
			$cancelAction = '<p><button type="button" class="btn btn-danger btn-sm btn-block action-btn clickable open-cancel-parcel"'
				. ' data-booking-id="' . (int) $booking->id . '"'
				. ' data-booking-reference="' . html_escape($booking->tracking_id) . '"'
				. ' data-refund-amount="' . html_escape(number_format((float) $booking->total_amount, 2, '.', '')) . '"'
				. ' data-currency="' . html_escape(strtoupper((string) $booking->currency)) . '">'
				. '<i class="las la-times"></i> &nbsp; Cancel Parcel</button></p>';
		}

		return $viewAction . $invoiceAction . $seenAction . $moveAction . $cancelAction;
	}


    public function options($id)
    {
        return '<button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#options' . (int) $id
            . '" aria-label="More booking actions"><i class="las la-ellipsis-v" aria-hidden="true"></i></button>';
    }

    public function modals($booking, $isSuperAdmin = false)
    {
        $id = (int) $booking->id;
        $actions = $this->actions($booking, $isSuperAdmin);
        return '<div class="modal fade admin-form-modal" id="options' . $id . '" tabindex="-1" role="dialog" aria-label="Booking actions">
            <div class="modal-dialog"><div class="modal-content modal-width">
                <div class="modal-header"><h4 class="modal-title">Actions: ' . html_escape($booking->tracking_id) . '</h4>
                    <button type="button" class="btn btn-default modal_close_btn" data-dismiss="modal" aria-label="Close">&times;</button>
                </div>
                <div class="modal-body">' . $actions . '</div>
            </div></div>
        </div>';
    }
}
