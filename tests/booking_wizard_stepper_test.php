<?php

$root = dirname(__DIR__);

function assert_contains_text($file, $needle, $message)
{
    $contents = file_get_contents($file);
    if (strpos($contents, $needle) === false) {
        fwrite(STDERR, "FAIL: {$message}\nMissing: {$needle}\nFile: {$file}\n");
        exit(1);
    }
}

function assert_not_contains_text($file, $needle, $message)
{
    $contents = file_get_contents($file);
    if (strpos($contents, $needle) !== false) {
        fwrite(STDERR, "FAIL: {$message}\nUnexpected: {$needle}\nFile: {$file}\n");
        exit(1);
    }
}

$booking_view = $root . '/application/views/users/book_space.php';
$booking_party = $root . '/application/views/users/partials/booking_party.php';
$booking_header = $root . '/application/views/users/partials/booking_header.php';
$booking_js = $root . '/assets/users/js/booking.js';
$layout_js = $root . '/assets/users/js/book-space.js';
$booking_css = $root . '/assets/users/css/book-space.css';
$ajax_helpers = $root . '/assets/general/js/my_functions.js';

assert_contains_text($booking_view, 'form-wizard-ajax booking-wizard-form', 'Booking checkout should use the existing wizard and submission flow.');
assert_contains_text($booking_view, 'class="available_space" space="<?= $max_space ?>"', 'Booking calculations should still receive the initial availability.');
assert_contains_text($booking_view, 'aria-controls="booking-summary-sheet"', 'The mobile total button should identify the sheet it opens.');
assert_contains_text($booking_view, '<dialog id="booking-summary-sheet"', 'Mobile checkout should use an accessible summary dialog.');
assert_contains_text($booking_view, 'booking-payment-input', 'Payment selection should use native radios.');
assert_contains_text($booking_party, 'booking-choice-input', 'Pickup and delivery selection should use native radios.');

assert_contains_text($booking_header, "['Parcel', 'Pickup', 'Delivery', 'Pay']", 'Checkout should display the four steps in order.');
assert_contains_text($booking_header, 'aria-current="step"', 'Checkout should identify the current step for assistive technology.');
assert_contains_text($booking_header, '<progress', 'Checkout should expose mobile progress.');
assert_contains_text($layout_js, '$(form).on(\'booking:step\', renderStep)', 'The visible stepper should follow the existing wizard.');
assert_contains_text($layout_js, 'sheet.showModal()', 'Opening the sheet should trap focus and prevent background interaction.');
assert_contains_text($layout_js, 'slot.append(summary)', 'Desktop and mobile should share a single summary.');
assert_contains_text($booking_js, 'showMobileItemAddedFeedback', 'Checkout should acknowledge newly added parcels on mobile.');
assert_contains_text($booking_css, 'transition: --book-progress 240ms ease', 'Booking progress ring should animate between steps.');
assert_contains_text($booking_css, 'prefers-reduced-motion: reduce', 'Progress and loading feedback should respect reduced motion.');
assert_contains_text($booking_css, '.book-option:has(input:checked)', 'Selected protection and payment options should have a visible selection state.');
assert_contains_text($booking_css, '.booking-choice-input:checked + .booking-choice-card', 'The selected pickup and delivery choice should be visible.');

assert_contains_text($ajax_helpers, "isBookingFlow && currentIndex === 3 ? 4 : currentIndex", 'The payment step should remain compatible with legacy saved checkouts.');
assert_contains_text($ajax_helpers, "[name='receiver_name']", 'Wizard validation should identify Delivery by its field.');
assert_contains_text($ajax_helpers, 'bookingAgentAndReceiverMatch', 'Checkout should compare agent and receiver details before leaving Delivery.');
assert_contains_text($ajax_helpers, 'Enter different details for the agent and receiver.', 'Duplicate parties should show the established validation error.');
assert_not_contains_text($ajax_helpers, 'age-2', 'Checkout should not include sample age-step logic.');

fwrite(STDOUT, "PASS: booking wizard retains its checkout hooks with responsive progress and summary.\n");
