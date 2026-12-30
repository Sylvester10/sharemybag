<?php
defined('BASEPATH') or exit('No direct script access allowed');


function parcel_not_received($booking)
{
    return ($booking->delivery_status ?? '') === 'Not Received';
}

// These are the booking-level checks shared by the trip menu and the locked write.
function parcel_can_report_missing($booking)
{
    return $booking && $booking->payment_status === 'completed'
        && empty($booking->deleted_at) && empty($booking->cancelled_at)
        && in_array(strtolower(trim($booking->refund_status ?? '')), ['', 'none', 'not_required'], true)
        && (float) ($booking->refund_amount ?? 0) === 0.0
        && !in_array(strtolower(trim($booking->status ?? '')), ['declined', 'booking declined', 'cancelled', 'canceled', 'refunded'], true)
        && in_array(strtolower(trim($booking->delivery_status ?? '')), ['', 'pending', 'booking pending', 'in transit', 'unknown'], true);
}
