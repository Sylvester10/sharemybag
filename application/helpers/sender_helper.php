<?php
defined('BASEPATH') or exit('No direct script access allowed');

function sender_support_url()
{
    $number = preg_replace('/\D+/', '', (string) ($_ENV['SUPPORT_WHATSAPP_NUMBER'] ?? business_phone_number));
    return $number === '' ? '' : 'https://wa.me/' . $number;
}

function sender_quote()
{
    $quotes = [
        'Believe in yourself and all that you are. You are stronger than you know.',
        'Every small step forward is progress. Keep going!',
        'You bring light and warmth to those around you—never forget that.',
        'The best is yet to come. Keep pushing forward with hope!',
        'You are capable of amazing things, just as you are.',
        'Your kindness leaves a mark on everyone you meet.',
        'Embrace today with an open heart; great things are on their way.',
        'Even the smallest effort can make the biggest difference.',
        'Trust in the magic of beginnings, and start where you are.',
        'You’re stronger than you think and loved more than you know.',
        'Every day is a chance to grow, learn, and shine.',
        'The world is better with you in it.',
        'Keep your heart open and your spirit strong; you’ve got this!',
        'You deserve joy, love, and all the good that life has to offer.',
        'Kindness is a strength, and you have it in abundance.',
        'Don’t forget to celebrate the small wins along the way.',
        'You’re creating something beautiful with each step forward.',
        'May your day be filled with warmth, love, and endless possibilities.',
        'Believe that you are worthy of all good things.',
        'Your courage, resilience, and kindness inspire those around you.',
    ];
    return $quotes[array_rand($quotes)];
}

function sender_route($from, $to)
{
    $countries = countries();
    if ($from === $to || !in_array($from, $countries, true) || !in_array($to, $countries, true)) {
        return null;
    }
    return ['from' => $from, 'to' => $to];
}

function sender_recent_routes($userId)
{
    $CI =& get_instance();
    $routes = $CI->session->userdata('sender_routes_' . (int) $userId) ?: [];
    $ids = $CI->booking_read_model->get_recent_traveller_ids_by_user_id($userId);
    $trips = $CI->traveller_read_model->get_routes_by_ids($ids);
    foreach ($ids as $id) {
        if (isset($trips[$id])) {
            $routes[] = sender_route($trips[$id]->location, $trips[$id]->destination);
        }
    }

    $distinct = [];
    foreach (array_filter($routes) as $route) {
        $key = $route['from'] . '|' . $route['to'];
        $distinct[$key] = $route;
    }
    return array_slice(array_values($distinct), 0, 4);
}

function sender_date($value, DateTimeZone $timezone)
{
    $value = substr(trim((string) $value), 0, 10);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $timezone);
    return $date && $date->format('Y-m-d') === $value ? $date : null;
}

function sender_parcel_size($parcel)
{
    $kg = 0.0;
    $pieces = 0.0;
    foreach ((array) json_decode((string) $parcel->items) as $item) {
        $size = max(0, (float) ($item->size ?? 0));
        if (in_array(strtolower(trim((string) ($item->unit ?? ''))), ['pc', 'pcs', 'piece', 'pieces'], true)) {
            $pieces += $size;
        } else {
            $kg += $size;
        }
    }
    if (!$kg && !$pieces) {
        $kg = (float) $parcel->selected_space;
    }
    return implode(' · ', array_filter([$kg > 0 ? $kg . ' KG' : '', $pieces > 0 ? $pieces . ' pc' : '']));
}

// The steps a sender follows, in order. Each one is something that really happened, never a guess from dates.
function sender_steps()
{
    return ['Paid', 'With traveller', 'Arrived', 'Awaiting collection', 'Collected by courier', 'Delivered'];
}

function sender_home_parcels(array $parcels, array $routes, array $stages, DateTimeImmutable $today)
{
    $cards = [];
    $next = null;
    $timezone = $today->getTimezone();
    foreach ($parcels as $parcel) {
        $route = $routes[(int) $parcel->traveller_id] ?? null;
        $from = trim((string) ($route->current_state ?? $parcel->traveller_current_state)) ?: ($route->location ?? '');
        $to = trim((string) ($route->arrival_state ?? $parcel->traveller_arrival_state)) ?: ($route->destination ?? $parcel->traveller_destination);
        $card = [
            'route' => $from && $to ? "$from → $to" : 'Route unavailable',
            'href' => base_url('history?booking=' . (int) $parcel->id),
            'size' => sender_parcel_size($parcel),
            'status' => sender_steps()[$stages[(int) $parcel->id] ?? 0],
            'country' => (string) ($route->destination ?? $parcel->traveller_destination),
        ];

        $names = preg_split('/\s+/u', trim((string) $parcel->traveller_name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $card['traveller'] = $names[0] ?? '';
        if (count($names) > 1) {
            $card['traveller'] .= ' ' . mb_substr(end($names), 0, 1) . '.';
        }

        $dropoffs = [];
        $stage = $stages[(int) $parcel->id] ?? 0;
        $departure = sender_date($parcel->traveller_departure_date, $timezone);
        $arrival = sender_date(sender_booking_trip($parcel, $route)->arrival_date ?? '', $timezone) ?: sender_date($parcel->traveller_arrival_date, $timezone);
        if ($stage === 0) {
            foreach ([1, 2] as $slot) {
                $date = sender_date($parcel->{'traveller_drop_date' . $slot}, $timezone);
                $address = trim((string) $parcel->{'traveller_drop_address' . $slot});
                if ($date && $date >= $today && (!$departure || $date <= $departure)
                    && $address !== '' && strcasecmp($address, 'N/A') !== 0) {
                    $dropoffs[] = ['date' => $date, 'address' => $address];
                }
            }
            usort($dropoffs, static function ($a, $b) { return $a['date'] <=> $b['date']; });
        }

        $event = null;
        if ($dropoffs) {
            $dropoff = $dropoffs[0];
            $date = $dropoff['date'];
            $with = $card['traveller'] !== '' ? ' with ' . $card['traveller'] : '';
            $when = $date == $today ? ' today' : ' on ' . $date->format('l');
            $event = $dropoff + ['title' => 'Drop off' . $with . $when];
        } elseif ($stage < 2 && $arrival && $arrival >= $today) {
            $arrival_title = $to ? 'Arrives in ' . $to . ' on ' . $arrival->format('l') : 'Scheduled arrival';
            $event = ['date' => $arrival, 'title' => $arrival_title, 'address' => ''];
        }
        $card['schedule'] = sender_schedule($stage, $departure, $arrival, $today);
        $cards[] = $card;

        if ($event && (!$next || $event['date'] < $next['date'])) {
            $next = $event + $card;
        }
    }
    return ['cards' => array_slice($cards, 0, 2), 'next' => $next];
}

function sender_short_name($name)
{
    $names = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $short = $names[0] ?? '';
    return count($names) > 1 ? $short . ' ' . mb_strtoupper(mb_substr(end($names), 0, 1)) . '.' : $short;
}

/**
 * The traveller's record, when it is still the trip this booking was made for. Corrections
 * made by admin show from it; a record since reused for another trip is ignored.
 */
function sender_booking_trip($booking, $route)
{
    $booked = substr(trim((string) ($booking->traveller_departure_date ?? '')), 0, 10);
    $travels = substr(trim((string) ($route->travel_date ?? '')), 0, 10);
    return $route && $booked !== '' && $booked === $travels ? $route : null;
}

// Traveller and flight details for a paid booking: label => [value, small print]. Blanks are left out.
function sender_booking_flight($booking, $trip, $departure, $arrival)
{
    $text = static function ($value) {
        $value = trim((string) $value);
        return strcasecmp($value, 'N/A') === 0 ? '' : $value;
    };
    $time = $trip && !empty($trip->arrival_time) ? strtotime((string) $trip->arrival_time) : false;
    return array_filter([
        'Traveller' => [sender_short_name($booking->traveller_name ?? ''), ''],
        'Airline' => [$text($trip->airline ?? ''), flight_types()[$trip->flight_type ?? ''] ?? ''],
        'Departs' => [$departure ? $departure->format('D j M Y') : '', $text($trip->departure_state ?? $booking->traveller_departure_state ?? '')],
        'Arrives' => [$arrival ? $arrival->format('D j M Y') : '', $text($trip->arrival_airport ?? $booking->traveller_arrival_airport ?? '')],
        'Estimated arrival time' => [$time !== false ? date('g:i A', $time) : '', ''],
    ], static function ($row) { return $row[0] !== ''; });
}

function sender_contact_lines($name, array $details)
{
    return array_values(array_filter(array_map('trim', array_merge([sender_short_name($name)], array_map('strval', $details))), 'strlen'));
}

// One display row per booking for the Bookings page: list cells plus the detail drawer.
// "Arrived" is only said once admin has marked it; until then the dates are plans.
function sender_schedule($stage, $departure, $arrival, DateTimeImmutable $today)
{
    if ($stage >= 2) { return $arrival && $arrival <= $today ? 'Arrived ' . $arrival->format('D j M') : ''; }
    if (!$departure || $departure >= $today) { return $departure ? 'Departs ' . $departure->format('D j M') : ''; }
    return $arrival && $arrival >= $today ? 'Arrives ' . $arrival->format('D j M') : 'Departed ' . $departure->format('D j M');
}

function sender_bookings(array $bookings, array $routes, array $stages, array $checkouts, DateTimeImmutable $today, array $received = [])
{
    $rows = [];
    $timezone = $today->getTimezone();
    foreach ($bookings as $booking) {
        $id = (int) $booking->id;
        $route = $routes[(int) ($booking->traveller_id ?? 0)] ?? null;
        $from = trim((string) ($route->current_state ?? '')) ?: trim((string) ($route->location ?? '')) ?: trim((string) ($booking->traveller_current_state ?? ''));
        $to = trim((string) ($route->arrival_state ?? '')) ?: trim((string) ($route->destination ?? '')) ?: trim((string) ($booking->traveller_destination ?? ''));
        // Rows and details name countries (with flags); areas stay searchable.
        $from_country = trim((string) ($route->location ?? '')) ?: trim((string) ($booking->traveller_current_state ?? ''));
        $to_country = trim((string) ($route->destination ?? '')) ?: trim((string) ($booking->traveller_destination ?? ''));
        $symbol = html_entity_decode(currency_symbol($booking->currency ?? ''), ENT_QUOTES, 'UTF-8');
        $payment = payment_status_normalize($booking->payment_status ?? '');
        $cancelled = in_array(strtolower(trim((string) ($booking->status ?? ''))), ['declined', 'booking declined', 'cancelled', 'canceled'], true)
            || !empty($booking->cancelled_at)
            || in_array(strtolower(trim((string) ($booking->delivery_status ?? ''))), ['cancelled', 'canceled'], true);
        $recovery = $payment !== 'completed' && isset($checkouts[$id]) && is_array($checkouts[$id]) ? $checkouts[$id] : null;
        $departure = sender_date($booking->traveller_departure_date ?? '', $timezone);
        $trip = sender_booking_trip($booking, $route);
        $arrival = sender_date($trip->arrival_date ?? '', $timezone) ?: sender_date($booking->traveller_arrival_date ?? '', $timezone);

        $items = [];
        $space = 0.0;
        $keys = array_keys(parcel_item_list($booking->items ?? ''));
        foreach ((array) json_decode((string) ($booking->items ?? '')) as $item) {
            if (!is_object($item)) { continue; }
            $unit = strtolower(trim((string) ($item->unit ?? '')));
            $unit = in_array($unit, ['pc', 'pcs', 'piece', 'pieces'], true) ? 'pc' : 'KG';
            $size = max(0, (float) ($item->size ?? 0));
            $space += (float) ($item->unit_price ?? 0) * $size;
            $items[] = [
                'name' => trim((string) ($item->item_name ?? '')) ?: 'Item',
                'category' => trim((string) ($item->category ?? '')),
                'size' => rtrim(rtrim(number_format($size, 3, '.', ''), '0'), '.') . ' ' . $unit,
                'price' => $symbol . number_format((float) ($item->unit_price ?? 0) * $size, 2),
                'received' => $received[$id][$keys[count($items)]] ?? '',
            ];
        }

        $dropoffs = [];
        foreach ([1, 2] as $slot) {
            $address = trim((string) ($booking->{'traveller_drop_address' . $slot} ?? ''));
            if ($address !== '' && strcasecmp($address, 'N/A') !== 0) {
                $dropoffs[] = ['address' => $address, 'date' => sender_date($booking->{'traveller_drop_date' . $slot} ?? '', $timezone)];
            }
        }
        // The stage is the index of the current step; unpaid and cancelled bookings have none.
        $stage = null;
        $tone = 'gray';
        $group = 'past';
        if ($payment === 'completed' && !$cancelled) {
            $stage = $stages[$id] ?? 0;
            $status = sender_steps()[$stage];
            $tone = $stage === 0 || $stage === 5 ? 'green' : 'orange';
            $group = $stage === 5 ? 'past' : 'active';
        } elseif ($recovery && !empty($recovery['review_required'])) {
            [$status, $tone, $group] = ['Payment needs review', 'warning', 'active'];
        } elseif ($recovery && empty($recovery['recovery_expired']) && (!empty($recovery['checking_payment']) || !empty($recovery['resume_available']))) {
            [$status, $tone, $group] = [!empty($recovery['checking_payment']) ? 'Checking payment' : 'Unpaid', 'warning', 'active'];
        } elseif ($recovery && !empty($recovery['checking_payment'])) {
            [$status, $tone] = ['Checking payment', 'warning'];
        } else {
            [$status, $tone] = ['Canceled', 'red'];
        }

        $notReceived = parcel_not_received($booking);
        if ($notReceived) {
            [$status, $tone, $group] = ['Parcel Not Received', 'red', 'past'];
        }
        $schedule = $notReceived ? '' : sender_schedule((int) $stage, $departure, $arrival, $today);

        $rows[] = [
            'id' => $id,
            'reference' => trim((string) ($booking->tracking_id ?? '')) ?: 'Booking #' . $id,
            'route' => $from_country !== '' && $to_country !== '' ? $from_country . ' → ' . $to_country : 'Route unavailable',
            'from' => $from_country,
            'to' => $to_country,
            'schedule' => $schedule,
            'flight_type' => flight_types()[$trip->flight_type ?? ''] ?? '',
            'booked' => date('j M Y', strtotime((string) $booking->date_added)),
            'traveller' => $stage !== null ? sender_short_name($booking->traveller_name ?? '') : '',
            'size' => sender_parcel_size($booking) ?: '—',
            'total' => $symbol . number_format((float) $booking->total_amount, 2),
            'status' => $status,
            'tone' => $tone,
            'group' => $group,
            'not_received' => $notReceived,
            'stage' => $stage,
            'paid' => $stage !== null,
            'recovery' => $recovery && empty($recovery['recovery_expired']) ? $recovery : null,
            'hash' => (string) ($booking->hash ?? ''),
            'flight' => $stage !== null ? sender_booking_flight($booking, $trip, $departure, $arrival) : [],
            'dropoffs' => !$notReceived && $stage !== null ? $dropoffs : [],
            'items' => $items,
            // First entry is the name, the rest is small print.
            'agent' => sender_contact_lines($booking->agent_name ?? '', [$booking->agent_phone ?? '', $booking->agent_email ?? '',
                implode(', ', array_filter(array_map('trim', [(string) ($booking->agent_address ?? ''), (string) ($booking->agent_locality ?? ''), (string) ($booking->agent_postcode ?? '')])))]),
            'payment' => array_filter([
                'Space' => $space > 0 ? $symbol . number_format($space, 2) : '',
                'Service charge' => (float) ($booking->service_charge ?? 0) > 0 ? $symbol . number_format((float) $booking->service_charge, 2) : '',
                'Protection' => (float) ($booking->insurance ?? 0) > 0 ? $symbol . number_format((float) $booking->insurance, 2) : '',
                'Royal Mail ' . royal_mail_label($booking) => (float) ($booking->royal_mail_fee ?? 0) > 0 ? $symbol . number_format((float) $booking->royal_mail_fee, 2) : '',
                'VAT' => (float) ($booking->vat ?? 0) > 0 ? $symbol . number_format((float) $booking->vat, 2) : '',
            ]),
            'invoice' => $stage !== null ? base_url('invoice/' . $id) : '',
            'help' => $stage !== null ? booking_support_whatsapp_url($booking) : '',
            'search' => '',
        ];
        $row = &$rows[count($rows) - 1];
        $row['search'] = mb_strtolower(implode(' ', [$row['reference'], $row['route'], $from, $to, $route->location ?? '', $route->destination ?? '', $row['traveller'], $row['size'], $row['total'], $row['status']]));
        unset($row);
    }
    return $rows;
}


/**
 * What is missing before a sender can book: phone, address or both. Null when complete.
 * Mirrors Users_model::is_profile_incomplete().
 */
function sender_profile_gap($user)
{
    $phone = empty($user->number);
    $address = empty($user->address) || empty($user->state) || empty($user->post_code);
    if (!$phone && !$address) {
        return null;
    }
    if ($phone && $address) {
        return ['step' => 'Add phone and address', 'action' => 'Complete profile', 'title' => 'Complete your profile first',
            'copy' => 'Add your phone number and address to book a traveller.', 'path' => 'profile?add=phone', 'illustration' => 'address'];
    }
    if ($phone) {
        return ['step' => 'Add your phone', 'action' => 'Add phone', 'title' => 'Add your phone number first',
            'copy' => 'We need your phone number before you book a traveller.', 'path' => 'profile?add=phone', 'illustration' => 'address'];
    }
    return ['step' => 'Add your address', 'action' => 'Add address', 'title' => 'Add your address first',
        'copy' => 'Add your address to book a traveller.', 'path' => 'profile', 'illustration' => 'address'];
}

