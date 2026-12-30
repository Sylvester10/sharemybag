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
        // Legacy completion can indicate collection, but only an explicit confirmation closes the parcel.
        foreach ($bookings as $booking) {
            if (delivery_status_normalize($booking->delivery_status ?? '') === 'Completed') {
                $stages[$booking->id] = 4;
            }
        }
        foreach (['delivery_proofs', 'historical_delivery_confirmations'] as $table) {
            if (!$this->db->table_exists($table)) { continue; }
            foreach ($this->db->select('booking_id')->where_in('booking_id', $ids)->get($table)->result() as $proof) {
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
            if (parcel_not_received($booking) || payment_status_normalize($booking->payment_status) !== 'completed' || ($row && ($row->token || !(int) $row->photo_required))) { continue; }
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
                travellers.location, travellers.destination')
            ->from('parcel_handovers')
            ->join('bookings', 'bookings.id = parcel_handovers.booking_id AND bookings.traveller_id = parcel_handovers.traveller_id')
            ->join('travellers', 'travellers.id = parcel_handovers.traveller_id')
            ->where('parcel_handovers.token', $token)
            ->where("COALESCE(bookings.delivery_status, '') <> 'Not Received'", null, false)
            ->where('bookings.deleted_at IS NULL', null, false)
            ->get()->row();
        return $row && payment_status_normalize($row->payment_status) === 'completed' && empty($row->cancelled_at) ? $row : null;
    }

    /** Adds a photo to the parcel. False when this exact photo is already saved. */
    public function receive($handoverId, $photo, $hash, array $items)
    {
        // A previously opened upload link must not reopen a closed booking.
        if (!$this->db->trans_begin()) { return false; }
        $lock = $this->db->dbdriver === 'sqlite3' ? '' : ' FOR UPDATE';
        $booking = $this->db->query('SELECT b.delivery_status FROM bookings b
            JOIN parcel_handovers h ON b.id = h.booking_id AND b.traveller_id = h.traveller_id
            WHERE h.id = ?' . $lock, [(int) $handoverId])->row();
        if (!$booking || parcel_not_received($booking) || !$this->save_receipt($handoverId, $photo, $hash, $items)
            || !$this->db->trans_status()) {
            $this->db->trans_rollback();
            return false;
        }
        return $this->db->trans_commit();
    }

    private function save_receipt($handoverId, $photo, $hash, array $items)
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

    /** Arrival is recorded independently of traveller photos and courier collection. */
    public function arrival_summary(array $travellerIds)
    {
        $summary = array_fill_keys(array_map('intval', $travellerIds), array('ready' => array(), 'arrived' => array()));
        if (!$summary || !$this->ready()) { return array(); }
        $rows = $this->db->select('bookings.id, bookings.tracking_id, bookings.traveller_id, parcel_handovers.arrived_at')
            ->from('bookings')
            ->join('parcel_handovers', 'parcel_handovers.booking_id = bookings.id AND parcel_handovers.traveller_id = bookings.traveller_id', 'left')
            ->where_in('bookings.traveller_id', array_keys($summary))
            ->where('bookings.payment_status', 'completed')
            ->where("COALESCE(bookings.delivery_status, '') <> 'Not Received'", null, false)
            ->where('bookings.deleted_at IS NULL', null, false)
            ->where('bookings.cancelled_at IS NULL', null, false)
            ->get()->result();
        foreach ($rows as $row) {
            $state = $row->arrived_at ? 'arrived' : 'ready';
            $summary[(int) $row->traveller_id][$state][(int) $row->id] = $row->tracking_id ?: '#' . $row->id;
        }
        return $summary;
    }

    public function mark_arrived($travellerId, $adminId)
    {
        if (!$this->ready()) {
            return array('status' => false, 'msg' => 'Arrival tracking is unavailable.');
        }
        // A trip can arrive before anyone opens its photo links. Keep any existing tokens and receipts.
        $eligible = "SELECT id FROM bookings WHERE traveller_id = ? AND payment_status = 'completed'
            AND deleted_at IS NULL AND cancelled_at IS NULL AND COALESCE(delivery_status, '') <> 'Not Received'";
        $ignore = $this->db->dbdriver === 'sqlite3' ? 'OR IGNORE' : 'IGNORE';
        $travellerId = (int) $travellerId;
        $this->db->trans_start();
        $this->db->query("INSERT $ignore INTO parcel_handovers (booking_id, traveller_id)
            SELECT id, ? FROM ($eligible) AS eligible", [$travellerId, $travellerId]);
        $this->db->query("UPDATE parcel_handovers SET arrived_at = ?, arrived_by = ?
            WHERE traveller_id = ? AND arrived_at IS NULL AND booking_id IN ($eligible)",
            [date('Y-m-d H:i:s'), (int) $adminId, $travellerId, $travellerId]);
        $count = $this->db->affected_rows();
        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            return array('status' => false, 'msg' => 'Unable to mark these parcels as arrived. Please try again.');
        }
        if (!$count) {
            return array('status' => false, 'msg' => 'No outstanding parcels to mark as arrived.');
        }
        return array('status' => true, 'msg' => $count . ($count === 1 ? ' parcel' : ' parcels') . ' marked as arrived.');
    }
}
