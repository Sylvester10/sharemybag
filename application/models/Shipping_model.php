<?php
defined('BASEPATH') or exit('Direct access to script not allowed');

class Shipping_model extends \MY_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->table = 'shipping_records';
        $this->primary_cols = array('id', 'booking_id', 'tracking_id');
        $this->load->model('booking_read_model');
        $this->load->model('shipping_read_model');
    }

    /** Correct the collection address without resaving trip dates or booked capacity. */
    public function update_traveller_collection_address($travellerId, $address, $addressToken, $adminId)
    {
        $error = 'Enter the traveler\'s collection address (100 characters maximum).';
        if (!is_string($address) || trim($address) === '' || mb_strlen(trim($address), 'UTF-8') > 100) {
            return array('status' => false, 'field_errors' => array('collection_address' => $error));
        }
        if (!is_string($addressToken) || !preg_match('/^[a-f0-9]{64}$/D', $addressToken)) {
            return array('status' => false, 'msg' => 'Reopen the collection address before saving.');
        }
        if (!$this->db->trans_begin()) return array('status' => false, 'msg' => 'Unable to save the collection address.');
        try {
            $lock = $this->db->dbdriver === 'mysqli' ? ' FOR UPDATE' : '';
            $admin = $this->db->query('SELECT * FROM admins WHERE id = ?' . $lock, array((int) $adminId))->row();
            if (!$admin || $admin->role === 'customer_support' || !admin_shipping_access_allowed($admin)) {
                throw new RuntimeException('You do not have permission to update the collection address.');
            }
            $traveller = $this->db->query('SELECT * FROM travellers WHERE id = ?' . $lock, array((int) $travellerId))->row();
            if (!$traveller || !empty($traveller->deleted_at) || empty($traveller->travel_date)
                || $traveller->travel_date >= date('Y-m-d')) {
                throw new RuntimeException('Select a traveler from Arrivals.');
            }
            $this->db->from('bookings')->where('traveller_id', (int) $travellerId)->where('payment_status', 'completed');
            ci_where_not_deleted($this->db, 'bookings');
            if (!$this->db->count_all_results()) throw new RuntimeException('Select a traveler with an active completed booking.');
            if (!hash_equals(hash('sha256', (string) $traveller->additional_info), $addressToken)) {
                throw new RuntimeException('The collection address changed. Refresh the page before editing it again.');
            }
            if (!$this->db->where('id', (int) $travellerId)->update('travellers', array('additional_info' => trim($address)))
                || !$this->db->trans_status() || !$this->db->trans_commit()) {
                throw new RuntimeException('Unable to save the collection address.');
            }
            return array('status' => true, 'msg' => 'Collection address updated successfully.');
        } catch (Throwable $error) {
            $this->db->trans_rollback();
            log_message('error', 'Collection address update failed for traveler ' . (int) $travellerId . ': ' . $error->getMessage());
            return array('status' => false, 'msg' => $error instanceof RuntimeException ? $error->getMessage() : 'Unable to save the collection address.');
        }
    }

    public function create_shipping_record($bookingId, array $payload)
    {
        $booking = $this->booking_read_model->get_booking_details_by_id($bookingId);
        if (!$booking) {
            return array('status' => false, 'msg' => 'Invalid booking selected.');
        }
        if (payment_status_normalize($booking->payment_status) !== 'completed') {
            return array('status' => false, 'msg' => 'Shipping can only be created for completed bookings.');
        }

        if ($this->shipping_read_model->get_shipping_record_by_booking_id($bookingId)) {
            return array('status' => false, 'msg' => 'A shipping record already exists for this booking.');
        }
        if (!$this->traveller_has_parcel($booking)) {
            return array('status' => false, 'msg' => 'The traveller hasn’t confirmed this parcel yet. Send them the photo link first.');
        }

        $data = $this->prepareShippingRecordData($booking, $payload);
        if ($data['pickup_address'] === '') {
            $message = "Enter the traveler's collection address.";
            return array('status' => false, 'msg' => $message, 'field_errors' => array('pickup_address' => $message));
        }
        if (!$data['staff_name']) {
            return array('status' => false, 'msg' => 'Please select a staff member.');
        }
        if ($data['carrier_tracking_id'] === '') {
            return array('status' => false, 'msg' => 'Please enter the carrier tracking ID.');
        }
        if (!in_array($data['status'], shipping_status_creation_options(), true)) {
            return array('status' => false, 'msg' => 'Select a valid shipping status.');
        }
        if ($this->carrierTrackingExists($data['courier'], $data['carrier_tracking_id'])) {
            return array('status' => false, 'msg' => 'That carrier tracking ID is already in use for the selected courier.');
        }

        $this->db->trans_start();
        $this->db->insert('shipping_records', $data);
        $this->syncBookingDeliveryStatus($booking->tracking_id, $data['status']);
        $this->insertShippingHistory($booking->tracking_id, $data['status'], $payload['tracking_note'] ?? '', true);
        $this->db->trans_complete();

        $this->clearShippingCaches();

        if (!$this->db->trans_status()) {
            return array('status' => false, 'msg' => 'Unable to create the shipping record right now.');
        }

        return array(
            'status' => true,
            'msg' => 'Shipping record created successfully.',
            'record' => $this->shipping_read_model->get_shipping_record_by_booking_id($bookingId),
        );
    }

    // The traveller's photo comes first. Trips that had left before this rule started are exempt.
    private function traveller_has_parcel($booking)
    {
        if (!$this->db->table_exists('parcel_handovers')) { return true; }
        $row = $this->db->where('booking_id', (int) $booking->id)->where('traveller_id', (int) $booking->traveller_id)->get('parcel_handovers')->row();
        return $row && ($row->received_at || !(int) $row->photo_required);
    }

    public function update_shipping_record($bookingId, array $payload)
    {
        $booking = $this->booking_read_model->get_booking_details_by_id($bookingId);
        if (!$booking) {
            return array('status' => false, 'msg' => 'Invalid booking selected.');
        }
        if (payment_status_normalize($booking->payment_status) !== 'completed') {
            return array('status' => false, 'msg' => 'Shipping can only be updated for completed bookings.');
        }

        $existing = $this->shipping_read_model->get_shipping_record_by_booking_id($bookingId);
        if (!$existing) {
            return array('status' => false, 'msg' => 'No shipping record exists for this booking yet.');
        }

        $data = $this->prepareShippingRecordData($booking, $payload, $existing);
        if (!$data['staff_name']) {
            return array('status' => false, 'msg' => 'Please select a staff member.');
        }
        if ($data['carrier_tracking_id'] === '') {
            return array('status' => false, 'msg' => 'Please enter the carrier tracking ID.');
        }
        if (!shipping_status_transition_allowed($existing->status, $data['status'], true)) {
            return array('status' => false, 'msg' => 'Shipping status cannot move backwards.');
        }
        if ($this->carrierTrackingExists($data['courier'], $data['carrier_tracking_id'], $bookingId)) {
            return array('status' => false, 'msg' => 'That carrier tracking ID is already in use for the selected courier.');
        }

        $statusChanged = shipping_status_normalize($existing->status) !== $data['status'];
        $note = trim((string) ($payload['tracking_note'] ?? ''));

        $this->db->trans_start();
        $this->db->where('booking_id', $bookingId);
        $this->db->update('shipping_records', $data);
        $this->syncBookingDeliveryStatus($booking->tracking_id, $data['status']);
        if ($statusChanged || $note !== '') {
            $this->insertShippingHistory($booking->tracking_id, $data['status'], $note, false);
        }
        $this->db->trans_complete();

        $this->clearShippingCaches();

        if (!$this->db->trans_status()) {
            return array('status' => false, 'msg' => 'Unable to update the shipping record right now.');
        }

        return array(
            'status' => true,
            'msg' => 'Shipping record updated successfully.',
            'record' => $this->shipping_read_model->get_shipping_record_by_booking_id($bookingId),
        );
    }

    public function add_tracking_update($bookingId, $status, $heading = '', $body = '')
    {
        $booking = $this->booking_read_model->get_booking_details_by_id($bookingId);
        if (!$booking) {
            return array('status' => false, 'msg' => 'Invalid booking selected.');
        }
        if (payment_status_normalize($booking->payment_status) !== 'completed') {
            return array('status' => false, 'msg' => 'Shipping updates are only allowed for completed bookings.');
        }

        $record = $this->shipping_read_model->get_shipping_record_by_booking_id($bookingId);
        if (!$record) {
            return array('status' => false, 'msg' => 'Create the shipping record before adding updates.');
        }

        $normalizedStatus = shipping_status_normalize($status);
        if (!shipping_status_transition_allowed($record->status, $normalizedStatus)) {
            return array('status' => false, 'msg' => 'Select a valid next shipping status.');
        }
        $updateHeading = trim((string) $heading);
        $updateBody = trim((string) $body);

        if ($updateHeading === '') {
            $updateHeading = $normalizedStatus;
        }

        if ($updateBody === '') {
            $updateBody = 'Shipping status updated to ' . $normalizedStatus . '.';
        }

        $this->db->trans_start();
        $this->db->where('booking_id', $bookingId);
        $this->db->update('shipping_records', array(
            'status' => $normalizedStatus,
            'date_updated' => date('Y-m-d H:i:s'),
        ));
        $this->syncBookingDeliveryStatus($booking->tracking_id, $normalizedStatus);
        $this->insertShippingHistory($booking->tracking_id, $normalizedStatus, $updateBody, false, $updateHeading);
        $this->db->trans_complete();

        $this->clearShippingCaches();

        if (!$this->db->trans_status()) {
            return array('status' => false, 'msg' => 'Unable to add the tracking update right now.');
        }

        return array('status' => true, 'msg' => 'Tracking update added successfully.');
    }

    public function confirm_delivery($bookingId, $adminId, $photo)
    {
        if (!$photo || !$adminId || !$this->db->table_exists('delivery_proofs')) {
            return ['status' => false, 'msg' => 'Delivery proof could not be saved.'];
        }
        $this->db->trans_begin();
        $lock = $this->db->dbdriver === 'mysqli' ? ' FOR UPDATE' : '';
        $booking = $this->db->query('SELECT * FROM bookings WHERE id = ?' . $lock, [$bookingId])->row();
        $record = $this->db->query('SELECT status FROM shipping_records WHERE booking_id = ?' . $lock, [$bookingId])->row();
        if (!$booking || !$record || !empty($booking->deleted_at) || !empty($booking->cancelled_at)
            || payment_status_normalize($booking->payment_status) !== 'completed'
            || in_array(strtolower(trim($booking->status ?? '')), ['declined', 'booking declined', 'cancelled', 'canceled'], true)
            || !in_array(shipping_status_normalize($record->status), ['In Transit', 'Completed'], true)
            || $this->has_delivery_proof($bookingId)) {
            $this->db->trans_rollback();
            return ['status' => false, 'msg' => 'This shipment cannot be marked as delivered. Check its status.'];
        }
        $this->db->insert('delivery_proofs', [
            'booking_id' => $bookingId, 'admin_id' => $adminId,
            'delivered_at' => gmdate('Y-m-d H:i:s'), 'photo_base64' => $photo,
        ]);
        $this->db->where('booking_id', $bookingId)->update('shipping_records', [
            'status' => 'Completed', 'date_updated' => date('Y-m-d H:i:s'),
        ]);
        $this->syncBookingDeliveryStatus($booking->tracking_id, 'Completed');
        $this->insertShippingHistory($booking->tracking_id, 'Completed', 'Delivery confirmed.', false, 'Delivered');
        if (!$this->db->trans_status()) {
            $this->db->trans_rollback();
            return ['status' => false, 'msg' => 'Unable to save delivery. Please try again.'];
        }
        $this->db->trans_commit();
        $this->clearShippingCaches();
        return ['status' => true, 'msg' => 'Delivery confirmed.'];
    }

    private function has_delivery_proof($bookingId)
    {
        return $this->db->table_exists('delivery_proofs')
            && $this->db->where('booking_id', $bookingId)->count_all_results('delivery_proofs') > 0;
    }

    public function delivery_photo($bookingId)
    {
        if (!$this->db->table_exists('delivery_proofs')) { return null; }
        $row = $this->db->select('photo_base64')->where('booking_id', $bookingId)->get('delivery_proofs')->row();
        return $row->photo_base64 ?? null;
    }

    public function delete_shipping_record($bookingId)
    {
        $booking = $this->booking_read_model->get_booking_details_by_id($bookingId);
        if (!$booking) {
            return array('status' => false, 'msg' => 'Invalid booking selected.');
        }
        if (payment_status_normalize($booking->payment_status) !== 'completed') {
            return array('status' => false, 'msg' => 'Shipping records are only available for completed bookings.');
        }

        $record = $this->shipping_read_model->get_shipping_record_by_booking_id($bookingId);
        if (!$record) {
            return array('status' => false, 'msg' => 'Shipping record not found.');
        }

        $this->db->trans_start();
        if ($this->db->dbdriver === 'mysqli') {
            $this->db->query('SELECT id FROM bookings WHERE id = ? FOR UPDATE', [$bookingId]);
        }
        if ($this->has_delivery_proof($bookingId)) {
            $this->db->trans_complete();
            return ['status' => false, 'msg' => 'A shipment with confirmed delivery cannot be deleted.'];
        }
        $this->db->delete('shipping_records', array('booking_id' => $bookingId));
        $this->syncBookingDeliveryStatus($booking->tracking_id, 'In Transit');
        $this->db->delete('shipping', array('tracking_id' => $booking->tracking_id));
        $this->db->trans_complete();

        $this->clearShippingCaches();

        if (!$this->db->trans_status()) {
            return array('status' => false, 'msg' => 'Unable to delete the shipping record right now.');
        }

        return array('status' => true, 'msg' => 'Shipping record deleted successfully.');
    }

    public function add_shipping_to_db()
    {
        $trackingId = $this->input->post('tracking_id', true);
        $heading = ucfirst(trim((string) $this->input->post('heading', true)));
        $body = ucfirst(trim((string) $this->input->post('body', true)));
        $deliveryStatus = shipping_status_normalize($this->input->post('heading', true));
        $this->insertShippingHistory($trackingId, $deliveryStatus, $body, false, $heading);
        $this->syncBookingDeliveryStatus($trackingId, $deliveryStatus);
        $this->clearShippingCaches();
    }

    public function get_tracking_payload($trackingId)
    {
        $shippings = $this->shipping_read_model->get_shipping_by_tracking_id($trackingId);

        if (empty($shippings)) {
            return array(
                'status' => false,
                'msg' => 'No Shipping Info, please check again later.'
            );
        }

        $data = array(
            'status' => true,
            'data' => array()
        );

        foreach ($shippings as $shipping) {
            $data['data'][] = array(
                'tracking_id' => $shipping->tracking_id,
                'icon_text' => shipping_icon($shipping->icon_text),
                'heading' => $shipping->heading,
                'description' => $shipping->body,
                'delivery_status' => shipping_status_normalize($shipping->delivery_status),
                'date_added' => x_datetime_full($shipping->date_added)
            );
        }

        return $data;
    }

    public function edit_shipping($historyId)
    {
        $heading = ucfirst(trim((string) $this->input->post('heading', true)));
        $body = ucfirst(trim((string) $this->input->post('body', true)));
        $deliveryStatus = shipping_status_normalize($this->input->post('delivery_status', true));
        $iconText = $this->resolveShippingIconText($deliveryStatus);

        $data = array(
            'heading' => $heading,
            'body' => $body,
            'delivery_status' => $deliveryStatus,
            'icon_text' => $iconText,
        );

        $this->db->where('id', $historyId);
        $this->db->update('shipping', $data);

        $historyRow = $this->db->where('id', $historyId)->get('shipping')->row();
        if ($historyRow) {
            $this->syncBookingDeliveryStatus($historyRow->tracking_id, $deliveryStatus);
        }

        $this->clearShippingCaches();
    }

    public function delete_shipping($historyId)
    {
        $historyRow = $this->db->where(array('id' => $historyId))->get('shipping')->row();
        if (!$historyRow) {
            return;
        }

        $this->db->delete('shipping', array('id' => $historyId));
        $latest = $this->shipping_read_model->get_shipping_by_tracking_id_row($historyRow->tracking_id);
        $status = $latest ? shipping_status_normalize($latest->delivery_status) : 'In Transit';
        $this->syncBookingDeliveryStatus($historyRow->tracking_id, $status);
        $this->clearShippingCaches();
    }

    private function prepareShippingRecordData($booking, array $payload, $existing = null)
    {
        $defaults = $this->buildShippingDefaults($booking);
        $selectedStaffId = (int) ($payload['staff_admin_id'] ?? 0);
        $staff = $selectedStaffId ? $this->getStaffMeta($selectedStaffId) : null;

        return array(
            'booking_id' => (int) $booking->id,
            'tracking_id' => $booking->tracking_id,
            'carrier_tracking_id' => trim((string) ($payload['carrier_tracking_id'] ?? $existing->carrier_tracking_id ?? '')),
            'pickup_address' => $existing
                ? trim((string) ($payload['pickup_address'] ?? $existing->pickup_address))
                : $defaults['pickup_address'],
            'dropoff_address' => trim((string) ($payload['dropoff_address'] ?? $existing->dropoff_address ?? $defaults['dropoff_address'])),
            'pickup_country' => trim((string) ($payload['pickup_country'] ?? $existing->pickup_country ?? $defaults['pickup_country'])),
            'courier' => $this->normalizeCourier($payload['courier'] ?? $existing->courier ?? null),
            'staff_admin_id' => $staff ? (int) $staff->id : null,
            'staff_name' => $staff ? $staff->name : trim((string) ($existing->staff_name ?? '')),
            'status' => shipping_status_normalize($payload['status'] ?? $existing->status ?? 'Awaiting Collection'),
        );
    }

    private function buildShippingDefaults($booking)
    {
        $context = $this->shipping_read_model->get_booking_shipping_context((int) $booking->id);
        return array(
            'pickup_address' => trim((string) ($context->traveller_pickup_address ?? '')),
            'dropoff_address' => $this->composeAddress(
                $booking->receiver_address ?? '',
                $booking->receiver_locality ?? '',
                $booking->receiver_postcode ?? ''
            ),
            'pickup_country' => trim((string) ($context->traveller_pickup_country ?? '')) ?: $this->inferPickupCountry($booking),
        );
    }

    private function composeAddress($address, $locality, $postcode)
    {
        $parts = array_filter(array_map('trim', array($address, $locality, $postcode)));
        return implode(', ', $parts);
    }

    private function inferPickupCountry($booking)
    {
        $haystack = strtolower(trim(implode(' ', array_filter(array(
            $booking->agent_address ?? '',
            $booking->agent_locality ?? '',
            $booking->traveller_current_state ?? '',
            $booking->traveller_arrival_state ?? '',
        )))));

        if ($haystack === '') {
            return 'Nigeria';
        }

        $countryMap = array(
            'united kingdom' => 'United Kingdom',
            'uk' => 'United Kingdom',
            'england' => 'United Kingdom',
            'london' => 'United Kingdom',
            'manchester' => 'United Kingdom',
            'canada' => 'Canada',
            'toronto' => 'Canada',
            'calgary' => 'Canada',
            'edmonton' => 'Canada',
            'ottawa' => 'Canada',
            'nigeria' => 'Nigeria',
            'lagos' => 'Nigeria',
            'abuja' => 'Nigeria',
            'port harcourt' => 'Nigeria',
            'ibadan' => 'Nigeria',
        );

        foreach ($countryMap as $needle => $country) {
            if (strpos($haystack, $needle) !== false) {
                return $country;
            }
        }

        return ucfirst(trim((string) ($booking->traveller_current_state ?? 'Nigeria')));
    }

    private function normalizeCourier($courier)
    {
        $courier = trim((string) $courier);
        if ($courier === '') {
            return 'Not Assigned';
        }

        return $courier;
    }

    private function getStaffMeta($adminId)
    {
        $fields = 'id, name, email, role';
        if ($this->db->field_exists('can_manage_shipping', 'admins')) {
            $fields .= ', can_manage_shipping';
        }

        $staff = $this->db
            ->select($fields)
            ->where('id', (int) $adminId)
            ->get('admins')
            ->row();

        return admin_shipping_access_allowed($staff) ? $staff : null;
    }

    private function syncBookingDeliveryStatus($trackingId, $status)
    {
        $normalized = shipping_status_to_booking_delivery($status);
        $this->db->where('tracking_id', $trackingId);
        $this->db->update('bookings', array('delivery_status' => $normalized));
    }

    private function carrierTrackingExists($courier, $carrierTrackingId, $excludeBookingId = 0)
    {
        $this->db->from('shipping_records');
        $this->db->where('courier', trim((string) $courier));
        $this->db->where('carrier_tracking_id', trim((string) $carrierTrackingId));
        if ((int) $excludeBookingId > 0) {
            $this->db->where('booking_id !=', (int) $excludeBookingId);
        }
        return $this->db->count_all_results() > 0;
    }

    private function insertShippingHistory($trackingId, $status, $body = '', $isFirstRecord = false, $headingOverride = '')
    {
        $normalizedStatus = shipping_status_normalize($status);
        $heading = trim((string) $headingOverride);
        if ($heading === '') {
            $heading = $isFirstRecord ? 'Shipping record created' : $normalizedStatus;
        }

        $body = trim((string) $body);
        if ($body === '') {
            $body = $isFirstRecord
                ? 'Shipping support has been created for this booking.'
                : 'Shipping status updated to ' . $normalizedStatus . '.';
        }

        $this->db->insert('shipping', array(
            'tracking_id' => $trackingId,
            'heading' => ucfirst($heading),
            'body' => ucfirst($body),
            'delivery_status' => $normalizedStatus,
            'icon_text' => $this->resolveShippingIconText($normalizedStatus),
        ));
    }

    private function resolveShippingIconText($status)
    {
        $status = shipping_status_normalize($status);

        if ($status === 'Completed') {
            return 'delivered';
        }

        if ($status === 'In Transit') {
            return 'in_transit';
        }

        return 'pending';
    }

    private function clearShippingCaches()
    {
        $this->shipping_read_model->clearShippingCountCaches();
        $this->booking_read_model->clearBookingCountCaches();
    }
}
