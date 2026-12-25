jQuery(document).ready(function ($) {
    ('use strict');

    var csrfTokenName = $('#homepage_csrf_name').val() || null;
    var csrfHashInput = $('#homepage_csrf_hash');

    // function appendCsrf(data) {
    //     if (!csrfTokenName || !csrfHashInput.length) {
    //         return data;
    //     }

    //     if (typeof data === 'string') {
    //         return data + '&' + encodeURIComponent(csrfTokenName) + '=' + encodeURIComponent(csrfHashInput.val());
    //     }

    //     data[csrfTokenName] = csrfHashInput.val();
    //     return data;
    // }

    function appendCsrf(data) {
        if (!csrfTokenName || !csrfHashInput.length) {
            return data;
        }

        if (data instanceof FormData) {
            data.append(csrfTokenName, csrfHashInput.val());
            return data;
        }

        if (typeof data === 'string') {
            return (
                data +
                '&' +
                encodeURIComponent(csrfTokenName) +
                '=' +
                encodeURIComponent(csrfHashInput.val())
            );
        }

        data[csrfTokenName] = csrfHashInput.val();
        return data;
    }

    function updateCsrf(newHash) {
		if (typeof updateGlobalCsrfHash === 'function') {
			updateGlobalCsrfHash(newHash);
		}

        if (!newHash || !csrfHashInput.length) {
            return;
        }

        csrfHashInput.val(newHash);
        $('#search_form')
            .find('input[name="' + csrfTokenName + '"]')
            .val(newHash);
    }

    /*=========== Disable Button ===========*/
    function disableSubmitBtn() {
        var submitButton = $('#submit');
        submitButton.addClass('disabled');
        submitButton.attr('disabled', true); // Disables the button
    }

    /*=========== Enable Button ===========*/
    function enableSubmitBtn() {
        var submitButton = $('#submit');
        submitButton.removeClass('disabled');
        submitButton.attr('disabled', false); // Enables the button
    }

    let resendCooldownTimer = null;

    function startResendCooldown(seconds) {
        let $wrapper = $('#resend_verification_email');
        let $link = $wrapper.find('.resend-link');
        let $countdown = $wrapper.find('.resend-countdown');
        let remaining = parseInt(seconds, 10);

        if (!$wrapper.length || !$link.length || !$countdown.length || Number.isNaN(remaining) || remaining <= 0) {
            return;
        }

        if (resendCooldownTimer) {
            clearInterval(resendCooldownTimer);
        }

        $wrapper.data('cooldown-active', '1');
        $link.prop('disabled', true).addClass('d-none');
        $countdown.removeClass('d-none').text('Resend in ' + remaining + 's');

        resendCooldownTimer = setInterval(function () {
            remaining -= 1;

            if (remaining <= 0) {
                clearInterval(resendCooldownTimer);
                resendCooldownTimer = null;
                $wrapper.data('cooldown-active', '0');
                $link.prop('disabled', false).removeClass('d-none');
                $countdown.addClass('d-none').text('');
                return;
            }

            $countdown.text('Resend in ' + remaining + 's');
        }, 1000);
    }

    function resetTravellerFormUi() {
        var travellerForm = $('#traveller_form');
        if (!travellerForm.length) {
            return;
        }

        travellerForm[0].reset();
        travellerForm.find('select').each(function () {
            $(this).niceSelect('update');
        });
        travellerForm.find('.location-flag, .destination-flag').addClass('d-none');
        $('#status_msg').html('').hide();
    }

    // Public traveller search: keep results in the shared Bootstrap dialog.
    $('#search_form').submit(function (e) {
        e.preventDefault();
        var form = this;
        var destination = $('#select_destination').val() || '';
        var errors = window.smbFieldErrors;
        errors.clear(form);
        if (!destination.trim()) {
            errors.show('select_destination', 'Please select where your parcel is going.');
            errors.focusFirst(form);
            return;
        }
        if ($('#submit').prop('disabled')) return;
        disableSubmitBtn();
        $('#submit').attr('aria-busy', 'true');
        $('#smb-search-label').addClass('d-none');
        $('#search-spinner').removeClass('d-none');

        $.ajax({
            url: $(form).attr('action'),
            type: 'POST',
            data: appendCsrf($(form).serialize()),
            dataType: 'json',
            success: function (response) {
                updateCsrf(response.csrf_hash);
                var body = $('#smb-traveller-results-body').empty();
                $('#smb-traveller-results-title').text('Search Results').toggleClass('d-none', !response.status);
                $('#search-results').attr('aria-label', response.status ? 'Search Results' : 'No traveller currently available');
                if (response.status) $('#search-results').attr('aria-labelledby', 'smb-traveller-results-title');
                else $('#search-results').removeAttr('aria-labelledby');
                if (response.status) {
                    var grid = $('<div class="smb-traveller-details"></div>');
                    var current = response.area ? response.current_state + ', ' + response.area : response.current_state;
                    var arrival = response.destination_area ? response.arrival_state + ', ' + response.destination_area : response.arrival_state;
                    [
                        ['calendar.png', 'Date', response.travel_date],
                        ['location.png', 'Current Location', current],
                        ['destination.png', 'Final Destination', arrival],
                        ['weight.png', 'Available space', parseFloat(response.available_space) > 0 ? response.available_space + ' kg' : 'Bag Full']
                    ].forEach(function (detail) {
                        var item = $('<div class="smb-traveller-detail"></div>');
                        $('<img alt="">').attr('src', base_url + 'assets/website/icons/' + detail[0]).appendTo(item);
                        $('<h6></h6>').text(detail[1]).appendTo(item);
                        $('<p></p>').text(detail[2] || '—').appendTo(item);
                        grid.append(item);
                    });
                    if (response.in_person_only) {
                        $('<span class="smb-dropoff-badge">Drop off in person only</span>').appendTo(body);
                    }
                    body.append(grid);
                    $('<a class="smb-estimate-primary smb-traveller-cta"></a>').attr('href', base_url + 'registration').text('Sign up to see all available travellers').appendTo(body);
                } else {
                    var empty = $('<div class="smb-traveller-empty"></div>');
                    $('<img alt="">').attr('src', base_url + 'assets/website/icons/no-bag.png').appendTo(empty);
                    $('<h6></h6>').text('No Traveller currently available').appendTo(empty);
                    body.append(empty);
                    $('<a class="smb-estimate-primary smb-traveller-cta"></a>').attr('href', base_url + 'registration').text('Sign up to join the wait list').appendTo(body);
                }
                $('#search-results').modal('show');
            },
            error: function () {
                errors.show('select_destination', 'We could not search right now. Please try again.');
            },
            complete: function () {
                enableSubmitBtn();
                $('#submit').removeAttr('aria-busy');
                $('#smb-search-label').removeClass('d-none');
                $('#search-spinner').addClass('d-none');
            }
        });
    });

    // Traveller request: retain the endpoint, upload and confirmation flow.
    $('#traveller_form').submit(function (e) {
        e.preventDefault();
        var form = this;
        if ($('#submit').prop('disabled')) return;
        $('#status_msg').empty().hide();
        if (window.smbValidateTraveller && !window.smbValidateTraveller()) return;
        $('#search-spinner').removeClass('d-none');
        $('#submit').attr({'aria-busy': 'true', 'aria-label': 'Submitting form'});
        $('#smb-traveller-submit-label').addClass('d-none');
        disableSubmitBtn();

        function showError(message) {
            $('#status_msg').empty().append($('<p class="smb-traveller-request-error"></p>').text(message)).show();
        }
        $.ajax({
            url: base_url + 'home/add_traveller_ajax',
            type: 'POST',
            data: appendCsrf(new FormData(form)),
            dataType: 'json',
            cache: false,
            contentType: false,
            processData: false,
            success: function (res) {
                updateCsrf(res.csrf_hash);
                if (res.status) {
                    if (window.smbFieldErrors) window.smbFieldErrors.clear(form);
                    resetTravellerFormUi();
                    $('#travellerSuccessModal').modal('show');
                } else if (!window.smbTravellerServerErrors || !window.smbTravellerServerErrors(res.errors)) {
                    showError(res.msg || 'We could not submit your request. Please try again.');
                }
            },
            error: function (xhr) {
                showError(xhr.status === 403
                    ? 'The form request was blocked. Please refresh the page and try again.'
                    : 'Server error. Please try again.');
            },
            complete: function () {
                $('#search-spinner').addClass('d-none');
                $('#submit').removeAttr('aria-busy').attr('aria-label', 'Submit');
                $('#smb-traveller-submit-label').removeClass('d-none');
                enableSubmitBtn();
            }
        });
    });

    $(document).on('click', '.traveller-scroll-trigger', function (e) {
        var targetId = $(this).attr('href');
        if (!targetId || targetId.charAt(0) !== '#') {
            return;
        }

        var target = $(targetId);
        if (!target.length) {
            return;
        }

        e.preventDefault();
        $('html, body').animate(
            {
                scrollTop: target.offset().top - 80,
            },
            700
        );
    });

    document.querySelectorAll('#signup_form, #verify_email_form, #recover_password_form, #change_pass_form, #user_login_form, #passwordless_code_form, #registration_recovery_form')
        .forEach(function (form) {
            form.addEventListener('invalid', function (event) {
                var group = event.target.closest('.otp-input-container');
                var hidden = group && document.getElementById(group.dataset.otpTarget);
                var field = hidden ? hidden.name : event.target.name;
                if (!field) return;
                event.preventDefault();
                if (form.dataset.authInvalidHandled === '1') return;
                form.dataset.authInvalidHandled = '1';
                window.setTimeout(function () { delete form.dataset.authInvalidHandled; }, 0);
                showAuthFieldError(form, field, event.target.validationMessage || 'Check this field.');
                event.target.focus();
            }, true);
        });

    $('#signup_form, #verify_email_form, #recover_password_form, #change_pass_form, #user_login_form, #registration_recovery_form')
        .on('input change', 'input, select', function () {
            clearAuthFieldError(this.form);
            $(this.form).find('#status_msg').empty();
        });

    function animateAuthStep($panel, backwards) {
        $panel.removeClass('auth-step-enter auth-step-back');
        if ($panel.length) void $panel[0].offsetWidth;
        $panel.toggleClass('auth-step-back', !!backwards).addClass('auth-step-enter');
    }

    function updateSignupProgress(step) {
        $('[data-auth-progress]').attr({'data-auth-progress': step, 'aria-valuenow': step});
        $('[data-auth-step-label]').text('Step ' + step + ' of 4');
    }

    // Sign up keeps the email in the form when switching to the details step.
    var signupResumeToken = '';
    var signupReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function showSignupDetails(show) {
        var $form = $('#signup_form');
        var $email = $form.find('[data-signup-email]');
        var $details = $form.find('[data-signup-details]');
        $email.toggleClass('d-none', show).find('input').prop('readonly', show);
        $details.toggleClass('d-none', !show).prop('disabled', !show);
        $('#signup_change_email').toggleClass('d-none', !show);
        $('[data-signup-legal]').toggleClass('d-none', show);
        $('[data-signup-title]').text(show ? 'Your details' : 'Create your account');
        updateSignupProgress(show ? 2 : 1);
        var $panel = show ? $details : $email;
        animateAuthStep($panel, !show);
        $panel.find('input').first().trigger('focus');
    }

    $('#signup_change_email').on('click', function () {
        signupResumeToken = '';
        $('#signup_form [data-signup-submit-label]').text('Continue');
        $('#signup_form #status_msg').empty();
        clearAuthFieldError($('#signup_form'));
        showSignupDetails(false);
    });
    $('#signup_form').submit(function (e) {
        e.preventDefault();
        if ($(this).find('#submit').prop('disabled')) return;
        var $details = $(this).find('[data-signup-details]');
        var $email = $(this).find('[name="email"]');
        var submittedEmail = $email.val();
        var emailStep = !signupResumeToken && $details.prop('disabled');
        submitInlineAjax(this, {
            url: base_url + (signupResumeToken ? 'registration/resend_verification_email_ajax' : emailStep ? 'registration/start_ajax' : 'registration/signup'),
            extraData: signupResumeToken ? { resume_token: signupResumeToken } : null,
            submitEl: $('#signup_form #submit, #signup_change_email'),
            suppressSuccess: true,
            onSuccess: function (res) {
                if (!res.new_registration) return;
                $email.val(submittedEmail);
                showSignupDetails(true);
                return false;
            },
            onError: function (res) {
                if (!res || !res.resume_token) return;
                signupResumeToken = res.resume_token;
                if (res.captcha_code) {
                    $('#signup_form #captcha_code').val(res.captcha_code);
                    $('#signup_form [name="c_captcha_code"]').val('');
                }
                $details.prop('disabled', true);
                $('#signup_form [data-signup-submit-label]').text('Retry sending code');
            },
            inlineErrorField: function (res) {
                if (emailStep) return res.field || 'email';
                if (!res.field || res.field === 'email' || signupResumeToken) return null;
                return res.field;
            },
            redirectDelay: 0,
            resetOnSuccess: false,
        });
    });

    $('#registration_recovery_form').on('submit', function (e) {
        e.preventDefault();
        if ($(this).find('#submit').prop('disabled')) return;
        var hasToken = !!$(this).find('[name="resume_token"]').val();
        submitInlineAjax(this, {
            url: base_url + (hasToken ? 'registration/resend_verification_email_ajax' : 'registration/start_ajax'),
            inlineErrorField: hasToken ? null : 'email',
            suppressSuccess: true,
            redirectDelay: 0,
            onSuccess: function (res) {
                if (res.new_registration) { window.location.href = base_url + 'registration'; return false; }
            }
        });
    });

    // Verify the code before revealing password creation; final POST rechecks the proof.
    var $registrationVerification = $('#verify_email_form');
    function registrationPasswordStep(show) {
        var $codePanel = $registrationVerification.find('[data-registration-code-panel]');
        var $passwordPanel = $registrationVerification.find('[data-registration-password-panel]');
        $registrationVerification.attr('data-auth-verification-step', show ? 'password' : 'code');
        $registrationVerification.find('[name="verification_step"]').val(show ? 'password' : 'code');
        $codePanel.toggleClass('d-none', show).find('.otp-input').prop('disabled', show);
        $codePanel.find('.otp-input-container').removeAttr('data-verified aria-busy');
        $passwordPanel.toggleClass('d-none', !show).prop('disabled', !show);
        $registrationVerification.find('#submit').toggleClass('auth-code-submit', !show);
        $('#resend_verification_email, #verification_intro').toggleClass('d-none', show);
        $('[data-registration-verification-title]').text(show ? 'Create a password' : 'Check your email');
        updateSignupProgress(show ? 4 : 3);
        animateAuthStep(show ? $passwordPanel : $codePanel, !show);
        if (show) {
            $registrationVerification.find('#status_msg').empty();
            clearAuthFieldError($registrationVerification);
            $passwordPanel.find('[name="password"]').trigger('focus');
        } else {
            if ($('#resend_verification_email').data('cooldown-active') !== '1') {
                $('#resend_verification_email .resend-link').prop('disabled', false);
            }
            $passwordPanel.find('input').val('').trigger('input');
            $codePanel.find('.otp-input').first().trigger('focus');
        }
    }
    $registrationVerification.on('otp-complete', function () {
        if ($(this).attr('data-auth-verification-step') === 'code' && !$(this).find('#submit').prop('disabled')) {
            this.requestSubmit();
        }
    });
    $('#verify_email_form').submit(function (e) {
        e.preventDefault();
        if ($(this).find('#submit').prop('disabled') || $(this).attr('data-auth-verification-step') === 'verified') return;
        submitInlineAjax(this, {
            url: base_url + 'registration/verify_email_ajax',
            suppressSuccess: true,
            onSuccess: function (res) {
                if (res.code_verified) {
                    $registrationVerification.attr('data-auth-verification-step', 'verified');
                    $('#resend_verification_email .resend-link').prop('disabled', true);
                    $registrationVerification.find('.otp-input-container').attr('data-verified', 'true');
                    $registrationVerification.find('.otp-input').prop('readonly', true);
                    $registrationVerification.find('#status_msg').text('Email verified');
                    window.setTimeout(function () {
                        $registrationVerification.find('.otp-input').prop('readonly', false);
                        registrationPasswordStep(true);
                    }, signupReducedMotion ? 0 : 240);
                    return false;
                }
            },
            onError: function (res) {
                if (res && (res.field === 'verification_code' || res.field === 'resume_token')) registrationPasswordStep(false);
            },
            inlineErrorField: function (res) {
                if (res.field) return res.field;
                var message = (res.msg || '').toLowerCase();
                if (message.indexOf('confirm') !== -1 || message.indexOf('match') !== -1) return 'confirm_password';
                if (message.indexOf('password') !== -1) return 'password';
                return $registrationVerification.find('[name="verification_step"]').val() === 'password' ? null : 'verification_code';
            },
            redirect: base_url + 'dashboard',
            redirectDelay: 0,
            resetOnSuccess: true,
        });
    });

    // Resend Verification email
    $('#resend_verification_email').on('click', '.resend-link', function () {
        var $resend = $(this);
        if ($resend.prop('disabled') || $registrationVerification.find('#submit').prop('disabled')
            || $registrationVerification.attr('data-auth-verification-step') !== 'code') {
            return;
        }

        let $spinner = $('#search-spinners');
        let $status = $('#status_msg');
        let resumeToken = $('#resume_token').val() || '';

        $spinner.removeClass('d-none');
        $resend.prop('disabled', true);

        let formData = new FormData();
        formData.append('resume_token', resumeToken);
        formData = appendGlobalCsrfToFormData(formData);

        $.ajax({
            url: base_url + 'registration/resend_verification_email_ajax',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (res) {
                if (res && res.csrf_hash) {
                    updateGlobalCsrfHash(res.csrf_hash);
                }

                let isOk = !!(res && res.status);
                let msg = (res && res.msg) || 'Request failed.';
                if (!isOk) {
                    showAuthFieldError($('#verify_email_form'), 'verification_code', msg);
                    return;
                }
                if (isOk) {
                    startResendCooldown((res && res.cooldown_seconds) || parseInt($('#resend_verification_email').data('cooldown'), 10) || 30);
                }
                clearAuthFieldError($('#verify_email_form'));
                $status.stop(true, true).text('Code sent').show();
            },
            error: function (xhr) {

                let responseJson = null;
                try {
                    responseJson = xhr && xhr.responseJSON
                        ? xhr.responseJSON
                        : xhr && xhr.responseText
                        ? JSON.parse(xhr.responseText)
                        : null;
                } catch (e) {}
                if (responseJson && responseJson.csrf_hash) {
                    updateGlobalCsrfHash(responseJson.csrf_hash);
                }

                let fallback = 'Something went wrong. Please try again.';
                if (xhr && xhr.status === 0) {
                    fallback = "Couldn't reach the server. Check your connection and try again.";
                } else if (xhr && xhr.status >= 500) {
                    fallback = 'The server hit a problem processing this request.';
                }

                let ajaxError = getAjaxErrorMessage(xhr, fallback);
                showAuthFieldError($('#verify_email_form'), 'verification_code', ajaxError.message);
            },
            complete: function () {
                $spinner.addClass('d-none');
                if ($('#resend_verification_email').data('cooldown-active') !== '1') $resend.prop('disabled', false);
            },
        });
    });

    $('#recover_password_form').submit(function (e) {
        e.preventDefault();
        var $form = $(this);
        if ($form.find('#submit').prop('disabled')) return;
        var email = $form.find('[name="email"]').val();
        submitInlineAjax(this, {
            url: base_url + 'recover_password/password_recovery_ajax',
            inlineErrorField: 'email',
            onSuccess: function () {
                $form.addClass('d-none');
                $('[data-reset-request-intro]').addClass('d-none');
                $('#recoveryTitle').text('Check your email').trigger('focus');
                var $sent = $('[data-reset-request-sent]').removeClass('d-none');
                $sent.find('strong').text(email);
                animateAuthStep($sent, false);
                return false;
            },
        });
    });

    var $resetForm = $('#change_pass_form');
    function resetPasswordStep(show) {
        var $code = $resetForm.find('[data-reset-code-panel]');
        var $password = $resetForm.find('[data-reset-password-panel]');
        $code.toggleClass('d-none', show).find('.otp-input').prop('disabled', show);
        $password.toggleClass('d-none', !show).prop('disabled', !show);
        $resetForm.find('[data-reset-back]').toggleClass('d-none', !show);
        $resetForm.find('#submit').toggleClass('auth-code-submit', !show);
        $('#resetCodeIcon').toggleClass('d-none', show);
        $('#resetTitle').text(show ? 'New password' : 'Reset password');
        animateAuthStep(show ? $password : $code, !show);
        (show ? $password.find('input') : $code.find('.otp-input')).first().trigger('focus');
    }
    $resetForm.on('otp-complete', function () { resetPasswordStep(true); });
    $resetForm.on('click', '[data-reset-back]', function () {
        if (!$resetForm.find('#submit').prop('disabled')) resetPasswordStep(false);
    });
    $resetForm.submit(function (e) {
        e.preventDefault();
        if ($(this).find('#submit').prop('disabled') || $(this).find('[data-reset-password-panel]').prop('disabled')) return;
        submitInlineAjax(this, {
            url: base_url + 'recover_password/change_password_ajax',
            onError: function (res) {
                if (res && res.field === 'pass_reset_code') resetPasswordStep(false);
            },
            inlineErrorField: function (res) { return res.field || null; },
            redirect: base_url + 'signin',
            redirectDelay: 1500,
            resetOnSuccess: false,
        });
    });

    // User login: one in-place flow for passwordless and password modes.
    (function initPasswordlessLogin() {
        var $loginForm = $('#user_login_form');
        var $codeForm = $('#passwordless_code_form');
        if (!$loginForm.length || !$codeForm.length) {
            return;
        }

        var passwordMode = false;
        var phoneMode = false;
        var $loginSubtitle = $('#loginSubtitle');
        var $loginTitle = $('#loginTitle');
        var $loginFooter = $('[data-login-footer]');
        var $emailInput = $('#login_email');
        var $phoneInputs = $loginForm.find('[data-login-phone-panel] input, [data-login-phone-panel] select');
        var $identifierToggle = $loginForm.find('[data-login-identifier-toggle]');
        var $passwordPanel = $loginForm.find('[data-password-panel]');
        var $passwordInput = $loginForm.find('input[name="password"]');
        var $submitLabel = $loginForm.find('[data-login-submit-label]');
		var $resendWrapper = $codeForm.find('[data-passwordless-resend]');
		var $resendButton = $codeForm.find('[data-passwordless-resend-button]');
		var $resendLabel = $codeForm.find('[data-passwordless-resend-label]');
		var $resendSpinner = $('#passwordless-resend-spinner');
		var passwordlessResendTimer = null;
		var passwordlessResendSentTimer = null;
		var verifyingCode = false;
		function identifierField() { return phoneMode ? 'phone' : 'email'; }

        function updateLoginLabels() {
            $submitLabel.text(passwordMode ? 'Sign in' : (phoneMode ? 'Send me a code' : 'Email me a code'));
        }
        $identifierToggle.on('click', function () {
            var nextMode = this.dataset.loginIdentifierToggle === 'phone';
            if (phoneMode === nextMode || $loginForm.find('#submit').prop('disabled')) return;
            phoneMode = nextMode;
            var $emailPanel = $loginForm.find('[data-login-email-panel]').toggleClass('d-none', phoneMode);
            var $phonePanel = $loginForm.find('[data-login-phone-panel]').toggleClass('d-none', !phoneMode);
            $emailInput.prop('disabled', phoneMode);
            $phoneInputs.prop('disabled', !phoneMode);
            $('#login_identifier_type').val(phoneMode ? 'phone' : 'email');
            $loginForm.find('[data-identifier-tabs]').attr('data-identifier-tabs', identifierField());
            $identifierToggle.each(function () {
                this.setAttribute('aria-pressed', String(this.dataset.loginIdentifierToggle === identifierField()));
            });
            $codeForm.find('[data-change-identifier]').text('Use a different ' + (phoneMode ? 'phone number' : 'email'));
            clearAuthFieldError($loginForm);
            $('#status_msg').empty();
            updateLoginLabels();
            animateAuthStep(phoneMode ? $phonePanel : $emailPanel, !phoneMode);
        });

		function clearPasswordlessResendTimer() {
			if (passwordlessResendTimer) {
				window.clearInterval(passwordlessResendTimer);
				passwordlessResendTimer = null;
			}
			if (passwordlessResendSentTimer) {
				window.clearTimeout(passwordlessResendSentTimer);
				passwordlessResendSentTimer = null;
			}
		}

		function resetPasswordlessResend() {
			clearPasswordlessResendTimer();
			$resendWrapper.data('cooldown-active', '0');
			$resendButton.prop('disabled', true).removeClass('disabled');
			$resendLabel.text('Resend Code');
			$resendSpinner.addClass('d-none');
		}

		function startPasswordlessResendCooldown(seconds) {
			var remaining = parseInt(seconds, 10);
			if (Number.isNaN(remaining) || remaining <= 0) {
				remaining = parseInt($resendWrapper.data('cooldown'), 10) || 30;
			}

			clearPasswordlessResendTimer();
			$resendWrapper.data('cooldown-active', '1');
			$resendButton.prop('disabled', true);
			$resendLabel.text('Resend in ' + remaining + 's');

			passwordlessResendTimer = window.setInterval(function () {
				remaining -= 1;
				if (remaining <= 0) {
					clearPasswordlessResendTimer();
					$resendWrapper.data('cooldown-active', '0');
					$resendButton.prop('disabled', false);
					$resendLabel.text('Resend Code');
					return;
				}

				$resendLabel.text('Resend in ' + remaining + 's');
			}, 1000);
		}

		function showPasswordlessResendSent(seconds) {
			clearPasswordlessResendTimer();
			$resendWrapper.data('cooldown-active', '1');
			$resendButton.prop('disabled', true);
			$resendLabel.text('Sent');
			passwordlessResendSentTimer = window.setTimeout(function () {
				passwordlessResendSentTimer = null;
				startPasswordlessResendCooldown(seconds);
			}, 1000);
		}

        function resetPasswordlessCode() {
            var $group = $codeForm.find('.otp-input-container');
            clearAuthFieldError($codeForm);
            $group.removeClass('is-invalid').attr('aria-invalid', 'false');
            $group.find('.otp-input').val('');
            $codeForm.find('input[name="code"]').val('');
            $('#passwordless_code_status').addClass('d-none');
            $group.find('.otp-input').first().trigger('focus');
        }

        function markPasswordlessCodeInvalid() {
            var $group = $codeForm.find('.otp-input-container');
            $group.addClass('is-invalid').attr('aria-invalid', 'true');
            var $firstEmpty = $group.find('.otp-input').filter(function () {
                return !this.value;
            }).first();
            ($firstEmpty.length ? $firstEmpty : $group.find('.otp-input').first()).trigger('focus');
        }

        function setPasswordMode(enabled) {
            passwordMode = enabled;
            // Pending registrations can resume with their email alone.
            $passwordInput.prop('disabled', !enabled);
            $passwordPanel.stop(true, false).attr('aria-hidden', String(!enabled)).prop('inert', !enabled);
            updateLoginLabels();
            $loginForm.find('[data-password-mode-toggle]')
                .attr('aria-expanded', String(enabled))
                .text(enabled ? 'Use one-time code instead' : 'Sign in with password');
            var duration = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 220;
            if (enabled) {
                if ($passwordPanel.hasClass('d-none')) $passwordPanel.hide().removeClass('d-none');
                $passwordPanel.slideDown(duration, function () { $passwordInput.trigger('focus'); });
            } else if (!$passwordPanel.hasClass('d-none')) {
                $passwordPanel.slideUp(duration, function () { $passwordPanel.addClass('d-none'); });
            }
        }

        $loginForm.on('click', '[data-password-mode-toggle]', function () {
            if ($loginForm.find('#submit').prop('disabled')) return;
            clearAuthFieldError($loginForm);
            setPasswordMode(!passwordMode);
        });

        $loginForm.on('submit', function (e) {
            e.preventDefault();
            if ($loginForm.find('#submit').prop('disabled')) return;

            if (passwordMode) {
                submitInlineAjax(this, {
                    url: base_url + 'user_login/login_ajax',
                    suppressSuccess: true,
                    redirect: function () {
                        return $('#requested_page').val() || base_url + 'dashboard';
                    },
                    redirectDelay: 0,
                    resetOnSuccess: true,
                    inlineErrorField: function (res) { return res.field || identifierField(); },
                });
                return;
            }

            var $submit = $loginForm.find('#submit');
            var $spinner = $loginForm.find('#search-spinner');
            var formData = appendCsrf($loginForm.serialize());
            var $credentials = $loginForm.find('[data-login-credentials-panel]');
            $credentials.find('[data-login-email-panel], [data-login-phone-panel]').attr('inert', '');
            $submit.prop('disabled', true).addClass('disabled');
            $loginForm.attr('aria-busy', 'true');
            $spinner.removeClass('d-none');
            $('#status_msg').empty();
            clearAuthFieldError($loginForm);

            $.ajax({
                url: base_url + 'user_login/passwordless_request_ajax',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function (res) {
                    updateCsrf(res.csrf_hash);
                    if (res.status && res.registration_pending && res.redirect) {
                        window.location.href = res.redirect;
                        return;
                    }
                    if (!res.status) {
                        showAuthFieldError($loginForm, identifierField(),
                            phoneMode && !res.field && (res.msg || '').indexOf('could not send') !== -1
                                ? 'Check the number, or sign in with email and enable phone sign-in in your profile.'
                                : (res.msg || 'We could not send a code.'));
                        return;
                    }

                    $codeForm.find('[data-challenge-token]').val(res.challenge_token || '');
                    $loginTitle.text(phoneMode ? 'Check your phone' : 'Check your email');
                    $loginSubtitle.text('Enter the code sent to ' + (res.destination_hint || 'your registered contact') + '.')
                        .removeClass('d-none');
                    $loginForm.addClass('d-none');
                    $loginFooter.addClass('d-none');
                    $codeForm.removeClass('d-none');
                    animateAuthStep($codeForm, false);
                    resetPasswordlessCode();
					startPasswordlessResendCooldown(res.resend_after || 30);
                },
                error: function (xhr) {
                    var error = getAjaxErrorMessage(xhr, 'We could not send a code. Please try again.');
                    showAuthFieldError($loginForm, identifierField(), error.message);
                },
                complete: function () {
                    $submit.prop('disabled', false).removeClass('disabled');
                    $loginForm.removeAttr('aria-busy');
                    $credentials.find('[data-login-email-panel], [data-login-phone-panel]').removeAttr('inert');
                    $spinner.addClass('d-none');
                },
            });
        });

        $codeForm.on('click', '[data-change-identifier]', function () {
            if (verifyingCode || !$resendSpinner.hasClass('d-none')) return;
            resetPasswordlessCode();
			resetPasswordlessResend();
            $codeForm.addClass('d-none');
            $loginForm.removeClass('d-none');
            $loginSubtitle.empty().addClass('d-none');
            $loginTitle.text('Sign in to your account');
            $loginFooter.removeClass('d-none');
            animateAuthStep($loginForm, true);
            (phoneMode ? $('#login_phone_number') : $emailInput).trigger('focus');
        });

		$codeForm.on('click', '[data-passwordless-resend-button]', function () {
			if (verifyingCode || $resendButton.prop('disabled') || $resendWrapper.data('cooldown-active') === '1') {
				return;
			}

			var $status = $('#passwordless_code_status');
			$resendButton.prop('disabled', true);
			$resendSpinner.removeClass('d-none');
			$status.addClass('d-none');

			$.ajax({
				url: base_url + 'user_login/passwordless_request_ajax',
				type: 'POST',
				data: appendCsrf($loginForm.serialize()),
				dataType: 'json',
				success: function (res) {
					updateCsrf(res.csrf_hash);
					if (!res.status) {
						showAuthFieldError($codeForm, 'code', res.msg || 'We could not resend the code.');
						return;
					}

					$codeForm.find('[data-challenge-token]').val(res.challenge_token || '');
					$loginSubtitle.text(
						'Code sent to ' + (res.destination_hint || 'your registered contact') + '.'
					);
					resetPasswordlessCode();
					showPasswordlessResendSent(res.resend_after || 30);
				},
				error: function (xhr) {
					var error = getAjaxErrorMessage(xhr, 'We could not resend the code. Please try again.');
					showAuthFieldError($codeForm, 'code', error.message);
				},
				complete: function () {
					$resendSpinner.addClass('d-none');
					if ($resendWrapper.data('cooldown-active') !== '1') {
						$resendButton.prop('disabled', false);
					}
				},
			});
		});

        $codeForm.on('submit', function (e) {
            e.preventDefault();
            if (verifyingCode || !$resendSpinner.hasClass('d-none')) return;
            verifyingCode = true;
            var $status = $('#passwordless_code_status');
            $status.removeClass('d-none');
            $codeForm.find('.otp-input-container').attr('aria-busy', 'true').find('.otp-input').prop('readonly', true);
            clearAuthFieldError($codeForm);

            $.ajax({
                url: base_url + 'user_login/passwordless_verify_ajax',
                type: 'POST',
                data: appendCsrf($codeForm.serialize()),
                dataType: 'json',
                success: function (res) {
                    updateCsrf(res.csrf_hash);
                    if (res.status) {
                        window.location.assign($('#requested_page').val() || base_url + 'dashboard');
                        return;
                    }
                    showAuthFieldError($codeForm, 'code', res.msg || 'This code could not be verified.');
                    markPasswordlessCodeInvalid();
                },
                error: function (xhr) {
                    var error = getAjaxErrorMessage(xhr, 'This code could not be verified.');
                    showAuthFieldError($codeForm, 'code', error.message);
                    markPasswordlessCodeInvalid();
                },
                complete: function () {
                    verifyingCode = false;
                    $codeForm.find('.otp-input-container').removeAttr('aria-busy').find('.otp-input').prop('readonly', false);
                    $status.addClass('d-none');
                },
            });
        });

		$codeForm.on('otp-complete', '.otp-input-container', function () {
			if (!verifyingCode) $codeForm.trigger('submit');
		});

        setPasswordMode(false);
		resetPasswordlessResend();
    })();

    //Date Picker
    if ($('#travelDate').length && typeof $.fn.daterangepicker === 'function' && typeof moment !== 'undefined') {
        $('#travelDate').daterangepicker(
            {
                singleDatePicker: true,
                minDate: moment(),
                autoUpdateInput: false,
                autoApply: true,
            },
            function (chosen_date) {
                if ($('#traveller_date_value').length) {
                    $('#traveller_date_value').val(chosen_date.format('YYYY-MM-DD'));
                    $('#travelDate').val(chosen_date.format('Do [of] MMMM YYYY')).trigger('change');
                } else {
                    $('#travelDate').val(chosen_date.format('YYYY-MM-DD'));
                }
            }
        );
    }

    // Login - specific
    // $(document).ready(function () {
    //   // --- Send OTP ---
    //   $("#send_otp_btn").on("click", function (e) {
    //     e.preventDefault();

    //     var phone = $("#phone_number").val();
    //     var country_code = $("#country_code").val();

    //     if (!phone) {
    //       $("#status_msg")
    //         .html(
    //           '<div class="alert alert-danger text-center" style="color: #000">Please enter your phone number.</div>'
    //         )
    //         .fadeIn("fast")
    //         .delay(5000)
    //         .fadeOut("slow");
    //       return;
    //     }

    //     $("#send_otp_spinner").removeClass("d-none");
    //     $("#send_otp_btn").addClass("d-none");
    //     $("#status_msg").html("");

    //     var postData = {
    //       phone: phone,
    //       country_code: country_code,
    //     };
    //     postData[csrf_token_name] = csrf_token_hash;

    //     $.ajax({
    //       url: base_url + "user_login/send_otp",
    //       type: "POST",
    //       data: postData,
    //       dataType: "json",
    //       success: function (res) {
    //         update_csrf(res.csrf_hash); // Update CSRF token if you're sending it back

    //         if (res.status) {
    //           $("#status_msg")
    //             .html(
    //               '<div class="alert alert-success text-center" style="color: #000">Verification code sent!</div>'
    //             )
    //             .fadeIn("fast")
    //             .delay(5000)
    //             .fadeOut("slow");
    //           $("#send_otp_wrapper")
    //             .html('<span class="text-success">Verification code sent!</span>')
    //             .fadeIn("fast")
    //             .delay(5000)
    //             .fadeOut("slow");
    //           $("#otp1").focus(); // Focus on the first OTP box
    //         } else {
    //           $("#status_msg")
    //             .html(
    //               '<div class="alert alert-danger text-center" style="color: #000">' +
    //                 (res.msg || "Failed to send code.") +
    //                 "</div>"
    //             )
    //             .fadeIn("fast")
    //             .delay(5000)
    //             .fadeOut("slow");
    //           $("#send_otp_spinner").addClass("d-none");
    //           $("#send_otp_btn").removeClass("d-none");
    //         }
    //       },
    //       error: function (xhr, status, error) {
    //         $("#status_msg").html(
    //           '<div class="alert alert-danger text-center" style="color: #000">An error occurred. Please try again.</div>'
    //         );
    //         $("#send_otp_spinner").addClass("d-none");
    //         $("#send_otp_btn").removeClass("d-none");
    //       },
    //     });
    //   });

    //   // --- Verify OTP (Form Submission) ---
    //   $("#verify_otp_form").on("submit", function (e) {
    //     e.preventDefault();

    //     // Combine OTP fields into the hidden input
    //     var otp_code =
    //       $("#otp1").val() +
    //       $("#otp2").val() +
    //       $("#otp3").val() +
    //       $("#otp4").val();
    //     $("#full_otp_code").val(otp_code);

    //     if (otp_code.length !== 4) {
    //       $("#status_msg").html(
    //         '<div class="alert alert-danger text-center" style="color: #000">Please enter the 4-digit code.</div>'
    //       );
    //       return;
    //     }

    //     $("#login_spinner").removeClass("d-none");
    //     $("#submit_otp_btn").prop("disabled", true);
    //     $("#status_msg").html("");

    //     var postData = {
    //       otp: otp_code,
    //     };
    //     postData[csrf_token_name] = csrf_token_hash;

    //     $.ajax({
    //       url: $(this).attr("action"), // Get action from form
    //       type: "POST",
    //       data: postData,
    //       dataType: "json",
    //       success: function (res) {
    //         update_csrf(res.csrf_hash); // Update CSRF

    //         if (res.status) {
    //           $("#status_msg").html(
    //             '<div class="alert alert-success text-center" style="color: #000">Login Successful! Redirecting...</div>'
    //           );
    //           // Redirect to dashboard (or requested page)
    //           window.location.href = base_url + "dashboard";
    //         } else {
    //           $("#status_msg").html(
    //             '<div class="alert alert-danger text-center">' +
    //               (res.msg || "Invalid or expired OTP.") +
    //               "</div>"
    //           );
    //           $("#login_spinner").addClass("d-none");
    //           $("#submit_otp_btn").prop("disabled", false);
    //         }
    //       },
    //       error: function (xhr, status, error) {
    //         $("#status_msg").html(
    //           '<div class="alert alert-danger text-center" style="color: #000">An error occurred. Please try again.</div>'
    //         );
    //         $("#login_spinner").addClass("d-none");
    //         $("#submit_otp_btn").prop("disabled", false);
    //       },
    //     });
    //   });

    //   // --- OTP Input Auto-Focus ---
    //   $(".otp-input").on("keyup", function (e) {
    //     var $this = $(this);
    //     if ($this.val().length === $this.attr("maxlength")) {
    //       var $next = $this.next(".otp-input");
    //       if ($next.length) {
    //         $next.focus();
    //       }
    //     }
    //     // Handle Backspace
    //     if (e.key === "Backspace") {
    //       var $prev = $this.prev(".otp-input");
    //       if ($prev.length) {
    //         $prev.focus();
    //       }
    //     }
    //   });
    // });
});
