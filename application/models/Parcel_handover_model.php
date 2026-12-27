<?php
defined('BASEPATH') or exit('No direct script access allowed');

/** What really happened to a parcel between payment and shipping. A row belongs to one booking with one traveller. */
class Parcel_handover_model extends MY_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->table = 'parcel_handovers';
        $this->primary_cols = array('id', 'booking_id', 'traveller_id');
    }

    public function ready()
    {
        return $this->db->table_exists('parcel_handovers');
    }

    /** booking id => step: 0 paid, 1 with traveller, 2 arrived, 3 awaiting collection, 4 collected by courier, 5 delivery confirmed. */
    public function stages(array $bookings)
    {
        $ids = array_map('intval', array_column($bookings, 'id'));
        $stages = array_fill_keys($ids, 0);
        if (!$ids) { return array(); }
        $handovers = $this->rows($bookings);
        foreach ($handovers as $id => $row) {
            $stages[$id] = $row->arrived_at ? 2 : ($row->received_at ? 1 : 0);
        }
        if ($this->db->table_exists('shipping_records')) {
            foreach ($this->db->select('booking_id, status')->where_in('booking_id', $ids)->get('shipping_records')->result() as $record) {
                $stages[(int) $record->booking_id] = shipping_status_normalize($record->status) === 'Awaiting Collection' ? 3 : 4;
            }
        }
        if ($this->db->table_exists('delivery_proofs')) {
            foreach ($this->db->select('booking_id')->where_in('booking_id', $ids)->get('delivery_proofs')->result() as $proof) {
                $stages[(int) $proof->booking_id] = 5;
            }
        }
        return $stages;
    }

    public function delivery_time($bookingId)
    {
        if (!$this->db->table_exists('delivery_proofs')) { return null; }
        $proof = $this->db->select('delivered_at')->where('booking_id', (int) $bookingId)->get('delivery_proofs')->row();
        return $proof ? (new DateTimeImmutable($proof->delivered_at, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('Europe/London'))->format('j M Y \a\t g:i a T') : null;
    }

    /** booking id => handover row, for the traveller each booking is with now. */
    public function rows(array $bookings)
    {
        if (!$bookings || !$this->ready()) { return array(); }
        $travellers = array();
        foreach ($bookings as $booking) { $travellers[(int) $booking->id] = (int) $booking->traveller_id; }
        $rows = array();
        foreach ($this->db->where_in('booking_id', array_keys($travellers))->get('parcel_handovers')->result() as $row) {
            if ((int) $row->traveller_id === $travellers[(int) $row->booking_id]) { $rows[(int) $row->booking_id] = $row; }
        }
        return $rows;
    }

    /** As rows(), giving every paid booking a private photo link first. Null until the table exists. */
    public function rows_with_links(array $bookings)
    {
        if (!$this->ready()) { return null; }
        $rows = $this->rows($bookings);
        $added = false;
        foreach ($bookings as $booking) {
            $row = $rows[(int) $booking->id] ?? null;
            if (payment_status_normalize($booking->payment_status) !== 'completed' || ($row && ($row->token || !(int) $row->photo_required))) { continue; }
            $token = bin2hex(random_bytes(20));
            // Two admins may open the page together: the first link saved is the one kept.
            $this->db->query('INSERT ' . ($this->db->dbdriver === 'sqlite3' ? 'OR IGNORE' : 'IGNORE') . ' INTO parcel_handovers (booking_id, traveller_id, token) VALUES (?, ?, ?)',
                array((int) $booking->id, (int) $booking->traveller_id, $token));
            $this->db->where('booking_id', (int) $booking->id)->where('traveller_id', (int) $booking->traveller_id)
                ->where('token IS NULL', null, false)->update('parcel_handovers', array('token' => $token));
            $added = true;
        }
        return $added ? $this->rows($bookings) : $rows;
    }

    /** The booking behind a photo link, while it is paid and still with that traveller. */
    public function find_by_token($token)
    {
        if (!is_string($token) || !preg_match('/^[a-f0-9]{40}$/D', $token) || !$this->ready()) { return null; }
        $row = $this->db->select('parcel_handovers.id AS handover_id, parcel_handovers.photo, parcel_handovers.received_at, bookings.id, bookings.tracking_id, bookings.items, bookings.user_fullname, bookings.payment_status, bookings.cancelled_at,
                travellers.location, travellers.destination, travellers.travel_date')
            ->from('parcel_handovers')
            ->join('bookings', 'bookings.id = parcel_handovers.booking_id AND bookings.traveller_id = parcel_handovers.traveller_id')
            ->join('travellers', 'travellers.id = parcel_handovers.traveller_id')
            ->where('parcel_handovers.token', $token)
            ->where('bookings.deleted_at IS NULL', null, false)
            ->get()->row();
        return $row && payment_status_normalize($row->payment_status) === 'completed' && empty($row->cancelled_at) ? $row : null;
    }

    /** Adds a photo to the parcel. False when this exact photo is already saved. */
    public function receive($handoverId, $photo, $hash, array $items)
    {
        $now = date('Y-m-d H:i:s');
        if (!$this->photos_ready()) {
            $this->db->where('id', (int) $handoverId)->where('received_at IS NULL', null, false)
                ->update('parcel_handovers', array('photo' => $photo, 'received_at' => $now));
            return $this->db->affected_rows() === 1;
        }
        $this->db->query('INSERT ' . ($this->db->dbdriver === 'sqlite3' ? 'OR IGNORE' : 'IGNORE') . ' INTO parcel_photos (handover_id, photo, photo_hash, items, received_at) VALUES (?, ?, ?, ?, ?)',
            array((int) $handoverId, $photo, $hash, json_encode($items), $now));
        if ($this->db->affected_rows() !== 1) { return false; }
        // The first photo is what moves the booking to With traveller.
        $this->db->where('id', (int) $handoverId)->where('received_at IS NULL', null, false)
            ->update('parcel_handovers', array('photo' => $photo, 'received_at' => $now));
        return true;
    }

    public function has_photo($handoverId, $hash)
    {
        return $this->db->where('handover_id', (int) $handoverId)->where('photo_hash', $hash)->count_all_results('parcel_photos') > 0;
    }

    public function photos_ready()
    {
        return $this->db->table_exists('parcel_photos');
    }

    /** handover id => its photos, oldest first. Photos from before items were chosen have items null: they cover the whole parcel. */
    public function photos(array $handovers)
    {
        $photos = array();
        foreach ($handovers as $handover) { $photos[(int) $handover->id] = array(); }
        if (!$photos) { return array(); }
        if ($this->photos_ready()) {
            foreach ($this->db->where_in('handover_id', array_keys($photos))->order_by('id')->get('parcel_photos')->result() as $row) {
                $photos[(int) $row->handover_id][] = (object) array('photo' => $row->photo, 'items' => (array) json_decode($row->items, true), 'received_at' => $row->received_at);
            }
        }
        foreach ($handovers as $handover) {
            if (!$handover->received_at || in_array($handover->photo, array_column($photos[(int) $handover->id], 'photo'), true)) { continue; }
            array_unshift($photos[(int) $handover->id], (object) array('photo' => $handover->photo, 'items' => null, 'received_at' => $handover->received_at));
        }
        return $photos;
    }

    /** traveller id => bookings that are ready to be marked, waiting for a photo, or already arrived. */
    public function arrival_summary(array $travellerIds)
    {
        $summary = array_fill_keys(array_map('intval', $travellerIds), array('ready' => array(), 'waiting' => array(), 'arrived' => array()));
        if (!$summary || !$this->ready()) { return array(); }
        $rows = $this->db->select('bookings.id, bookings.tracking_id, bookings.traveller_id, parcel_handovers.photo_required, parcel_handovers.received_at, parcel_handovers.arrived_at, shipping_records.id AS shipping_id')
            ->from('bookings')
            ->join('parcel_handovers', 'parcel_handovers.booking_id = bookings.id AND parcel_handovers.traveller_id = bookings.traveller_id', 'left')
            ->join('shipping_records', 'shipping_records.booking_id = bookings.id', 'left')
            ->where_in('bookings.traveller_id', array_keys($summary))
            ->where('bookings.payment_status', 'completed')
            ->where('bookings.deleted_at IS NULL', null, false)
            ->where('bookings.cancelled_at IS NULL', null, false)
            ->get()->result();
        foreach ($rows as $row) {
            $has_parcel = $row->received_at || ($row->photo_required !== null && !(int) $row->photo_required);
            $state = $row->arrived_at || $row->shipping_id ? 'arrived' : ($has_parcel ? 'ready' : 'waiting');
            $summary[(int) $row->traveller_id][$state][(int) $row->id] = $row->tracking_id ?: '#' . $row->id;
        }
        return $summary;
    }

    /** Moves the traveller's parcels to Arrived. Any without a photo stay as they are. */
    public function mark_arrived($travellerId, $adminId)
    {
        $travellerId = (int) $travellerId;
        $summary = $this->arrival_summary(array($travellerId))[$travellerId] ?? null;
        if (!$summary || !$summary['ready']) {
            return array('status' => false, 'msg' => $summary && $summary['waiting'] ? 'No parcels to mark yet. The traveller hasn’t sent a photo for any of them.' : 'These parcels are already marked as arrived.');
        }
        $saved = $this->db->where('traveller_id', $travellerId)->where_in('booking_id', array_keys($summary['ready']))
            ->where('arrived_at IS NULL', null, false)
            ->update('parcel_handovers', array('arrived_at' => date('Y-m-d H:i:s'), 'arrived_by' => (int) $adminId));
        if (!$saved) { return array('status' => false, 'msg' => 'Unable to mark these parcels as arrived. Please try again.'); }
        $count = count($summary['ready']);
        $msg = $count . ($count === 1 ? ' parcel' : ' parcels') . ' marked as arrived.';
        if ($summary['waiting']) { $msg .= ' Not marked, no photo yet: ' . implode(', ', $summary['waiting']) . '.'; }
        return array('status' => true, 'msg' => $msg);
    }
}
