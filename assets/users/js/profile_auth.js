// Profile: dialogs, phone verification, sign-in code methods and password guidance.
(function ($) {
    'use strict';
    var root = document.querySelector('[data-profile]');
    if (!root) return;

    var phoneVerified = root.getAttribute('data-phone-verified') === '1';
    var savedMethods = JSON.parse(root.getAttribute('data-methods') || '["email"]');
    var $switches = $(root).find('.pf-switch[data-method]');
    // WhatsApp is not offered here for now, so it does not count towards the choices shown.
    savedMethods = savedMethods.filter(function (method) {
        return $switches.is('[data-method="' + method + '"]');
    });
    var savingMethod = false;
    var opener = null;
    var themeSlide = null;

    // Dark mode: the new theme slides across the screen and is remembered in this browser for a year.
    $('#pf-dark-mode').on('change', function () {
        var theme = this.checked ? 'dark' : 'light';
        var page = document.documentElement;
        function applyTheme() { page.setAttribute('data-bs-theme', theme); }
        if (document.startViewTransition && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            page.classList.add('is-theme-sliding');
            var slide = document.startViewTransition(applyTheme);
            themeSlide = slide;
            slide.ready.catch(function () {}); // a quick second tap skips the first slide
            slide.finished.finally(function () {
                if (themeSlide === slide) page.classList.remove('is-theme-sliding');
            });
        } else {
            applyTheme();
        }
        document.cookie = 'smb_theme=' + theme + '; path=/; max-age=31536000; samesite=lax' +
            (location.protocol === 'https:' ? '; secure' : '');
    });

    // Dialogs
    function openDialog(dialog) {
        opener = document.activeElement;
        dialog.showModal();
        var first = dialog.querySelector('input:not([type=hidden]):not([disabled]), select, button:not([data-profile-close])');
        if (first) first.focus();
    }
    function closeDialog(dialog) {
        if (!dialog.open) return;
        dialog.setAttribute('data-closing', '');
        window.setTimeout(function () {
            dialog.removeAttribute('data-closing');
            dialog.close();
        }, window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 180);
    }
    $(root).on('click', '[data-profile-open]', function () {
        openDialog(document.getElementById(this.getAttribute('data-profile-open')));
    });
    root.querySelectorAll('.pf-dialog').forEach(function (dialog) {
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog || event.target.closest('[data-profile-close]')) closeDialog(dialog);
        });
        dialog.addEventListener('cancel', function (event) { event.preventDefault(); closeDialog(dialog); });
        dialog.addEventListener('close', function () {
            dialog.dispatchEvent(new CustomEvent('profile-dialog-closed'));
            if (opener && document.contains(opener)) opener.focus();
        });
    });

    // Password: show/hide icon and live guidance
    $(root).on('click', '.toggle-password', function () {
        var icon = this.querySelector('i');
        if (icon) icon.className = this.getAttribute('aria-pressed') === 'true' ? 'ti ti-eye-off' : 'ti ti-eye';
    });
    var $newPassword = $('#profileNewPassword');
    $newPassword.on('input', function () {
        var value = this.value;
        var rules = {length: value.length >= 6, upper: /[A-Z]/.test(value), number: /[0-9]/.test(value)};
        $(root).find('[data-password-rules] li').each(function () {
            this.classList.toggle('is-met', !!rules[this.getAttribute('data-rule')]);
        });
    });
    var passwordDialog = document.getElementById('pf-password');
    passwordDialog.addEventListener('profile-dialog-closed', function () {
        $(passwordDialog).find('input[type=password], input[type=text]').val('').attr('type', 'password');
        $(passwordDialog).find('.toggle-password').attr('aria-pressed', 'false').find('i').attr('class', 'ti ti-eye');
        $newPassword.trigger('input');
    });

    // Sign-in code methods: one or two, phone methods need a verified phone.
    function renderMethods(methods) {
        $switches.each(function () {
            var method = this.getAttribute('data-method');
            var selected = methods.indexOf(method) !== -1;
            this.checked = selected;
            this.disabled = savingMethod || (method !== 'email' && !phoneVerified)
                || (!selected && methods.length === 2) || (selected && methods.length === 1);
        });
    }
    renderMethods(savedMethods);
    $switches.on('change', function () {
        var method = this.getAttribute('data-method');
        if (savingMethod) { renderMethods(savedMethods); return; }
        var next = savedMethods.filter(function (item) { return item !== method; });
        if (this.checked) next.push(method);
        if (next.length < 1 || next.length > 2) { renderMethods(savedMethods); return; }
        savingMethod = true;
        renderMethods(next);
        var body = new FormData();
        next.forEach(function (item) { body.append('methods[]', item); });
        appendGlobalCsrfToFormData(body);
        $.ajax({
            url: base_url + 'profile/set_signin_code_methods_ajax',
            type: 'POST', data: body, dataType: 'json', processData: false, contentType: false,
            success: function (res) {
                updateGlobalCsrfHash(res.csrf_hash);
                if (!res.status) { toastr.error(res.msg || 'Could not save your sign-in method.'); return; }
                savedMethods = res.methods;
                toastr.success('Sign-in method updated.');
            },
            error: function (xhr) {
                toastr.error(getAjaxErrorMessage(xhr, 'Could not save your sign-in method. Please try again.').message);
            },
            complete: function () {
                savingMethod = false;
                renderMethods(savedMethods);
            },
        });
    });

    // Phone verification: number → code
    var phoneDialog = document.getElementById('pf-phone');
    if (!phoneDialog) return;
    // Arriving from "Add phone" opens the phone dialog straight away.
    if (new URLSearchParams(window.location.search).get('add') === 'phone') {
        window.setTimeout(function () { openDialog(phoneDialog); }, 250);
    }
    var $number = $('#profilePhoneNumber');
    var $country = $('#profileCountryCode');
    var $request = $('#requestPhoneVerification');
    var $form = $('#verifyPhoneNumberForm');
    var $status = $('#phoneVerificationStatus');
    var $resend = $form.find('[data-phone-resend]');
    var requesting = false, verifying = false, resendTimer = null;

    function hasNumber() { return /[0-9]{6,}/.test(($number.val() || '').replace(/\D/g, '')); }
    function updateRequest() { $request.prop('disabled', !hasNumber() || requesting); }
    $number.on('input change', updateRequest);
    updateRequest();

    function showStep(step) {
        $(phoneDialog).find('[data-phone-step]').each(function () {
            this.hidden = this.getAttribute('data-phone-step') !== step;
        });
    }
    function resetCode() {
        var $group = $form.find('.otp-input-container');
        $group.removeClass('is-invalid').attr('aria-invalid', 'false');
        $group.find('.otp-input').val('');
        $('#phoneVerificationCode').val('');
        $status.text('');
    }
    function startResendTimer() {
        var left = 30;
        window.clearInterval(resendTimer);
        $resend.prop('disabled', true).text('Resend in 0:30');
        resendTimer = window.setInterval(function () {
            left--;
            if (left <= 0) {
                window.clearInterval(resendTimer);
                $resend.prop('disabled', false).text('Resend code');
                return;
            }
            $resend.text('Resend in 0:' + String(left).padStart(2, '0'));
        }, 1000);
    }

    function requestCode() {
        if (requesting) return;
        requesting = true;
        updateRequest();
        $request.attr('aria-busy', 'true').find('[data-phone-spinner]').removeClass('d-none');
        var body = new FormData();
        body.append('country_code', $country.val() || '');
        body.append('number', $number.val() || '');
        appendGlobalCsrfToFormData(body);
        $.ajax({
            url: base_url + 'profile/request_phone_verification_ajax',
            type: 'POST', data: body, dataType: 'json', processData: false, contentType: false,
            success: function (res) {
                updateGlobalCsrfHash(res.csrf_hash);
                if (!res.status) { toastr.error(res.msg || 'We could not send a code.', res.title || 'Phone verification'); return; }
                $('#phoneVerificationChallengeToken').val(res.challenge_token || '');
                var by = res.delivery_channel === 'sms' ? 'SMS' : (res.delivery_channel === 'whatsapp' ? 'WhatsApp' : '');
                $(phoneDialog).find('[data-phone-step-copy]').text(res.msg ? res.msg.replace(/\.$/, '') + (by ? ' by ' + by + '.' : '.') : 'Enter the code we sent you.');
                resetCode();
                showStep('code');
                startResendTimer();
                $form.find('.otp-input').first().trigger('focus');
            },
            error: function (xhr) {
                toastr.error(getAjaxErrorMessage(xhr, 'We could not send a code. Please try again.').message);
            },
            complete: function () {
                requesting = false;
                updateRequest();
                $request.removeAttr('aria-busy').find('[data-phone-spinner]').addClass('d-none');
            },
        });
    }
    $request.on('click', requestCode);
    $resend.on('click', requestCode);
    $form.find('[data-phone-change]').on('click', function () {
        window.clearInterval(resendTimer);
        resetCode();
        $(phoneDialog).find('[data-phone-step-copy]').text('We’ll send you a 6-digit code.');
        showStep('number');
        $number.trigger('focus');
    });
    phoneDialog.addEventListener('profile-dialog-closed', function () {
        window.clearInterval(resendTimer);
        resetCode();
        $('#phoneVerificationChallengeToken').val('');
        $(phoneDialog).find('[data-phone-step-copy]').text('We’ll send you a 6-digit code.');
        showStep('number');
    });

    $form.on('submit', function (event) {
        event.preventDefault();
        if (verifying) return;
        var $group = $form.find('.otp-input-container');
        if ($('#phoneVerificationCode').val().length !== 6) {
            $group.addClass('is-invalid').attr('aria-invalid', 'true');
            $status.text('Enter the 6-digit code.');
            return;
        }
        var body = new FormData(this);
        appendGlobalCsrfToFormData(body);
        verifying = true;
        $group.attr('aria-busy', 'true');
        $status.text('Checking code…');
        $.ajax({
            url: this.action,
            type: 'POST', data: body, dataType: 'json', processData: false, contentType: false,
            success: function (res) {
                updateGlobalCsrfHash(res.csrf_hash);
                if (!res.status) {
                    $group.addClass('is-invalid').attr('aria-invalid', 'true');
                    $status.text('');
                    toastr.error(res.msg || 'This code could not be verified.', res.title || 'Phone verification');
                    return;
                }
                phoneVerified = true;
                var row = root.querySelector('[data-profile-phone-row]');
                var phone = (res.country_code || '') + ' ' + (res.local_number || '');
                row.querySelector('[data-profile-phone]').textContent = phone.trim() || row.querySelector('[data-profile-phone]').textContent;
                var action = row.querySelector('[data-profile-open]');
                var badge = document.createElement('span');
                badge.className = 'pf-pill pf-pill-green';
                badge.textContent = 'Verified';
                action.replaceWith(badge);
                $(root).find('[data-profile-codes-note]').remove();
                renderMethods(savedMethods);
                opener = null;
                closeDialog(phoneDialog);
                toastr.success(res.msg || 'Your phone number is now verified.', 'Phone verified');
            },
            error: function (xhr) {
                $status.text('');
                toastr.error(getAjaxErrorMessage(xhr, 'This code could not be verified.').message);
            },
            complete: function () {
                verifying = false;
                $group.removeAttr('aria-busy');
            },
        });
    });
    $form.on('otp-complete', '.otp-input-container', function () {
        if (!verifying) $form.trigger('submit');
    });
    $form.on('input', '.otp-input', function () {
        if (!verifying) {
            $status.text('');
            $form.find('.otp-input-container').removeClass('is-invalid').attr('aria-invalid', 'false');
        }
    });
})(jQuery);
