// Resume or re-check an unfinished checkout from the Bookings list, until its deadline passes.
jQuery(function ($) {
    'use strict';
    function scheduleBookingRecoveryExpiry(button, timestamp) {
        window.clearTimeout(button.data('booking-recovery-timeout'));
        const deadline = Number(timestamp) * 1000;
        if (!Number.isFinite(deadline) || deadline <= 0) return;
        button.attr('data-resume-until', timestamp);
        const expire = function () {
            button.addClass('d-none').prop('disabled', true);
            const container = button.closest('[data-booking-recovery]');
            container.find('[data-booking-recovery-status]').text('');
            if (button.attr('data-booking-mode') === 'check' || button.attr('data-expiry-checking') === 'true') {
                container.closest('[data-history-row]').find('[data-history-status] .badge').first()
                    .removeClass('bg-danger-subtle text-danger text_danger')
                    .addClass('bg-warning-subtle text-warning').text('Checking payment');
            } else {
                container.closest('[data-history-row]').find('[data-history-status] .badge').first()
                    .removeClass('bg-warning-subtle text-warning text-danger')
                    .addClass('bg-danger-subtle text_danger').text('Canceled');
            }
        };
        if (deadline <= Date.now()) expire();
        else button.data('booking-recovery-timeout', window.setTimeout(expire, Math.min(900001, deadline - Date.now() + 1)));
    }
    function initializeBookingRecoveryButtons(buttons) {
        buttons.each(function () {
            const button = $(this);
            if (button.data('booking-recovery-initialized')) return;
            button.data('booking-recovery-initialized', true).prop('disabled', false);
            scheduleBookingRecoveryExpiry(button, button.attr('data-resume-until'));
        });
    }
    initializeBookingRecoveryButtons($('[data-booking-resume]'));
    $(document).on('click.bookingResume', '[data-booking-resume]', function () {
        const button = $(this);
        if (button.prop('disabled')) return;
        const container = button.closest('[data-booking-recovery]');
        const body = new FormData();
        body.append('booking_hash', button.attr('data-booking-hash'));
        body.append('mode', button.attr('data-booking-mode') === 'check' ? 'check' : 'resume');
        body.append('booking_checkout_token', container.attr('data-checkout-token'));
        appendGlobalCsrfToFormData(body);
        button.prop('disabled', true).attr('aria-busy', 'true');
        button.find('[data-booking-resume-spinner]').removeClass('d-none');
        $.ajax({
            url: base_url + 'user_bookings/resume_ajax',
            type: 'POST', data: body, dataType: 'json', processData: false, contentType: false,
            success: function (response) {
                updateGlobalCsrfHash(response.csrf_hash);
                if (response.status && response.redirect) {
                    window.location.assign(response.redirect);
                    return;
                }
                const message = response.msg || 'We could not resume this booking. Please try again.';
                container.find('[data-booking-recovery-status]').text(message);
                toastr.error(message, response.title || 'Booking unavailable', {progressBar: true, timeOut: 6000});
                const badge = container.closest('[data-history-row]').find('[data-history-status] .badge').first();
                if (response.review_required === true || response.review === true) {
                    window.clearTimeout(button.data('booking-recovery-timeout'));
                    button.addClass('d-none');
                    badge.removeClass('bg-danger-subtle text-danger text_danger').addClass('bg-warning-subtle text-warning').text('Payment needs review');
                    return;
                }
                if (response.checking_payment === true) {
                    button.removeClass('d-none').attr('data-booking-mode', 'check');
                    button.find('[data-booking-resume-label]').text('Check payment');
                    badge.removeClass('bg-danger-subtle text-danger text_danger').addClass('bg-warning-subtle text-warning').text('Checking payment');
                    scheduleBookingRecoveryExpiry(button, response.resume_until || button.attr('data-resume-until'));
                    return;
                }
                if (response.recovery_expired === true) {
                    button.attr('data-booking-mode', 'resume');
                    scheduleBookingRecoveryExpiry(button, response.resume_until || 1);
                    return;
                }
                if (response.resume_available === true) {
                    button.removeClass('d-none').attr('data-booking-mode', 'resume');
                    button.find('[data-booking-resume-label]').text('Resume booking');
                    badge.removeClass('bg-danger-subtle text-danger text_danger').addClass('bg-warning-subtle text-warning').text('Not completed');
                    scheduleBookingRecoveryExpiry(button, response.resume_until);
                    return;
                }
                if (response.resume_available === false && response.checking_payment !== true) button.addClass('d-none');
            },
            error: function (xhr) {
                const error = getAjaxErrorMessage(xhr, 'We could not check this booking. Please try again.');
                container.find('[data-booking-recovery-status]').text(error.message);
                toastr.error(error.message, error.title, {progressBar: true, timeOut: 6000});
            },
            complete: function () {
                button.prop('disabled', false).attr('aria-busy', 'false');
                button.find('[data-booking-resume-spinner]').addClass('d-none');
            },
        });
    });
});
