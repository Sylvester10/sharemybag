// Move the existing menu, including its role checks and submenu handlers, into
// a native modal on phones. The desktop toggle keeps its original behaviour.
(function () {
    const drawer = document.getElementById('admin-drawer');
    if (!drawer || !drawer.showModal) return;

    const mobile = window.matchMedia('(max-width: 991px)');
    const menu = document.querySelector('.left_col.scroll-view');
    const home = menu.parentElement;
    const opener = document.querySelector('.admin-drawer-open');
    const closer = menu.querySelector('.admin-drawer-close');
    const desktopToggle = document.getElementById('menu_toggle');
    let restoreCompact = false;

    function closeMenu() {
        if (!drawer.open) return;
        drawer.close();
        home.appendChild(menu);
        document.documentElement.classList.remove('admin-drawer-visible');
        opener.setAttribute('aria-expanded', 'false');
        if (restoreCompact) desktopToggle.click();
        (mobile.matches ? opener : desktopToggle).focus({ preventScroll: true });
    }

    document.documentElement.classList.add('admin-drawer-ready');
    opener.addEventListener('click', function () {
        if (!mobile.matches || drawer.open) return;
        restoreCompact = document.body.classList.contains('nav-sm');
        if (restoreCompact) desktopToggle.click();
        drawer.appendChild(menu);
        document.documentElement.classList.add('admin-drawer-visible');
        opener.setAttribute('aria-expanded', 'true');
        drawer.showModal();
        closer.focus({ preventScroll: true });
    });
    closer.addEventListener('click', closeMenu);
    drawer.addEventListener('cancel', function (event) {
        event.preventDefault();
        closeMenu();
    });
    drawer.addEventListener('click', function (event) {
        if (event.target === drawer || event.target.closest('a[href]')) closeMenu();
    });
    mobile.addEventListener('change', closeMenu);

    menu.querySelectorAll('.side-menu > li > a:not([href])').forEach(function (link) {
        link.setAttribute('role', 'button');
        link.tabIndex = 0;
        link.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                link.click();
            }
        });
        const sync = () => link.setAttribute('aria-expanded', link.parentElement.classList.contains('active'));
        new MutationObserver(sync).observe(link.parentElement, { attributeFilter: ['class'] });
        sync();
    });
})();

jQuery(document).ready(function ($) {
    // Traveller forms: the arrival date can't be before the travel date.
    (function () {
        const $travel = $('input[name="travel_date"]').closest('.calendar_date_datepicker');
        const $arrival = $('input[name="arrival_date"]').closest('.calendar_date_datepicker');
        if (!$travel.length || !$arrival.length) return;
        const limitArrival = function () {
            const travelDate = $travel.find('input').val();
            if (travelDate) $arrival.datepicker('setStartDate', travelDate);
        };
        limitArrival();
        $travel.on('changeDate', function () {
            const $input = $arrival.find('input');
            // Dates are yyyy-mm-dd, so they compare correctly as text.
            if ($input.val() && $input.val() < $travel.find('input').val()) $arrival.datepicker('clearDates');
            limitArrival();
        });
    })();

    ('use strict');

    $(document).on('click', 'a[data-traveller-back]', function (event) {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        if (window.history.length > 1) {
            event.preventDefault();
            window.history.back();
            return;
        }

        // A newly opened tab may still have a same-site source page.
        if (document.referrer) {
            try {
                var source = new URL(document.referrer);
                if (source.origin === window.location.origin && source.href !== window.location.href) {
                    event.preventDefault();
                    window.location.assign(source.href);
                }
            } catch (error) {
                // Keep the link's fallback when the source URL is unavailable.
            }
        }
    });

    let csrfHash = $('#csrf_hash').val();

    function getCsrfHash() {
        return $('#csrf_hash').val() || csrfHash;
    }

    function updateCsrfHash(newHash) {
        if (!newHash) {
            return;
        }

        csrfHash = newHash;
        $('#csrf_hash').val(newHash);
        $('input[type="hidden"][name="q2r_secure"]').val(newHash);
    }

    if ($.fn.dataTable && $.fn.dataTable.ext) {
        $.fn.dataTable.ext.errMode = 'none';
    }

    function getDataTableAjaxErrorMessage(xhr) {
        var responseText = xhr && xhr.responseText ? xhr.responseText : '';

        if (
            xhr &&
            (xhr.status === 403 ||
                responseText.indexOf('The action you have requested is not allowed.') !== -1)
        ) {
            return 'Your session token expired. Refresh this page and try again.';
        }

        if (xhr && xhr.status === 401) {
            return 'Your admin session expired. Sign in again to continue.';
        }

        if (xhr && xhr.status >= 500) {
            return 'The server could not load this table. Please try again.';
        }

        return 'This table could not load right now. Please try again.';
    }

    function showDataTableAjaxError(selector, message) {
        var table = $(selector);
        if (table.closest('.smb-card').length) {
            smbToast('Couldn\u2019t load the table', message);
            return;
        }
        var shell = table.closest('.admin-table-shell');
        var target = shell.length ? shell : table;
        var alertId = table.attr('id') + '_ajax_error';
        var alert = $('#' + alertId);

        if (!alert.length) {
            alert = $(
                '<div id="' +
                    alertId +
                    '" class="alert alert-danger admin-table-ajax-error" role="alert"></div>'
            );
            target.before(alert);
        }

        alert.text(message).stop(true, true).fadeIn('fast');
    }

    $(document).on('click', 'a.smb-file-preview', function (e) {
        e.preventDefault();

        var previewSrc = $(this).data('preview-src');
        var previewTitle = $(this).data('preview-title') || 'Document Preview';

        if (!previewSrc) {
            return;
        }

        $('#filePreviewModalLabel').text(previewTitle);
        $('#filePreviewModalImage').attr('src', previewSrc);
        $('#filePreviewModal').modal('show');
    });

    function setAdminVerificationLoading(element) {
        var target = $(element);
        var loadingText = target.data('loading-text') || 'Please wait...';

        if (target.data('loading')) {
            return false;
        }

        target.data('loading', true);
        target.data('original-html', target.html());
        target
            .addClass('disabled')
            .attr('aria-disabled', 'true')
            .prop('disabled', true)
            .html('<i class="las la-spinner la-spin"></i> &nbsp; ' + loadingText);

        return true;
    }

    $(document).on('click', 'a.admin-verification-action', function (e) {
        if (!setAdminVerificationLoading(this)) {
            e.preventDefault();
        }
    });

    $(document).on('submit', 'form.admin-verification-form', function () {
        if (
            $(this).hasClass('admin-form-modal__form') &&
            !this.checkValidity()
        ) {
            return;
        }

        var submitButton = $(this).find('.admin-verification-submit');

        if (submitButton.length) {
            setAdminVerificationLoading(submitButton);
        }
    });

    // Shared inline validation for modal forms using the admin form system.
    var adminModalFieldIndex = 0;
    var adminModalFieldSelector =
        'input:not([type="hidden"]):not([type="submit"]):not([type="button"]), select, textarea';
    var adminModalDelegatedFieldSelector =
        'form.admin-form-modal__form input:not([type="hidden"]):not([type="submit"]):not([type="button"]), ' +
        'form.admin-form-modal__form select, ' +
        'form.admin-form-modal__form textarea';

    function getAdminModalValidationMessage(field) {
        var customMessage = field.getAttribute('data-validation-message');

        if (customMessage) {
            return customMessage;
        }

        if (field.validity) {
            if (field.validity.valueMissing) {
                return 'This field is required.';
            }

            if (field.validity.typeMismatch && field.type === 'email') {
                return 'Enter a valid email address.';
            }

            if (field.validity.patternMismatch) {
                return 'Enter a value in the required format.';
            }

            if (field.validity.tooShort) {
                return 'Enter at least ' + field.minLength + ' characters.';
            }

            if (field.validity.tooLong) {
                return 'Enter no more than ' + field.maxLength + ' characters.';
            }

            if (field.validity.rangeUnderflow) {
                return 'Enter a value of at least ' + field.min + '.';
            }

            if (field.validity.rangeOverflow) {
                return 'Enter a value no greater than ' + field.max + '.';
            }

            if (field.validity.stepMismatch || field.validity.badInput) {
                return 'Enter a valid value.';
            }
        }

        return field.validationMessage || 'Check this field and try again.';
    }

    function prepareAdminModalField(field) {
        var $field = $(field);
        var fieldId = $field.attr('id');

        if (!fieldId) {
            adminModalFieldIndex += 1;
            fieldId = 'admin_modal_field_' + adminModalFieldIndex;
            $field.attr('id', fieldId);
        }

        var $fieldContainer = $field.closest(
            '.form-group, [class*="col-"], .admin-form-modal__section'
        );
        var $label = $fieldContainer.find('label').first();

        if ($label.length && !$label.attr('for')) {
            $label.attr('for', fieldId);
        }

        return fieldId;
    }

    function getAdminModalErrorAnchor(field) {
        var $field = $(field);
        var $phoneGroup = $field.closest('[data-smb-phone-input]');

        if ($phoneGroup.length) {
            return $phoneGroup;
        }

        if ($field.hasClass('select2-hidden-accessible')) {
            var $select2 = $field.next('.select2-container');
            if ($select2.length) {
                return $select2;
            }
        }

        return $field;
    }

    function clearAdminModalFieldError(field) {
        var $field = $(field);
        var errorId = $field.attr('data-admin-error-id');
        var $phoneGroup = $field.closest('[data-smb-phone-input]');

        $field
            .removeClass('admin-form-modal__control--invalid')
            .removeAttr('aria-invalid');

        if ($field.hasClass('select2-hidden-accessible')) {
            $field
                .next('.select2-container')
                .find('.select2-selection')
                .removeClass('admin-form-modal__control--invalid')
                .removeAttr('aria-invalid');
        }

        if ($phoneGroup.length) {
            $phoneGroup.removeClass('admin-form-modal__field-group--invalid');
        }

        if (errorId) {
            $('#' + errorId).remove();
            $field.removeAttr('data-admin-error-id');

            var describedBy = ($field.attr('aria-describedby') || '')
                .split(/\s+/)
                .filter(function (id) {
                    return id && id !== errorId;
                })
                .join(' ');

            if (describedBy) {
                $field.attr('aria-describedby', describedBy);
            } else {
                $field.removeAttr('aria-describedby');
            }
        }
    }

    function showAdminModalFieldError(field, message) {
        var $field = $(field);
        var fieldId = prepareAdminModalField(field);
        var errorId = fieldId + '_error';
        var $anchor = getAdminModalErrorAnchor(field);
        var $phoneGroup = $field.closest('[data-smb-phone-input]');
        var describedBy = ($field.attr('aria-describedby') || '')
            .split(/\s+/)
            .filter(Boolean);

        $('#' + errorId).remove();
        $anchor.after(
            $('<span>', {
                class: 'admin-form-modal__field-error',
                id: errorId,
                text: message,
            })
        );

        if (describedBy.indexOf(errorId) === -1) {
            describedBy.push(errorId);
        }

        $field
            .addClass('admin-form-modal__control--invalid')
            .attr('aria-invalid', 'true')
            .attr('aria-describedby', describedBy.join(' '))
            .attr('data-admin-error-id', errorId);

        if ($field.hasClass('select2-hidden-accessible')) {
            $field
                .next('.select2-container')
                .find('.select2-selection')
                .addClass('admin-form-modal__control--invalid')
                .attr('aria-invalid', 'true');
        }

        if ($phoneGroup.length) {
            $phoneGroup.addClass('admin-form-modal__field-group--invalid');
        }
    }

    function validateAdminModalField(field) {
        if (field.disabled || !field.willValidate) {
            clearAdminModalFieldError(field);
            return true;
        }

        if (
            field.required &&
            (field.tagName === 'INPUT' || field.tagName === 'TEXTAREA') &&
            typeof field.value === 'string' &&
            field.value.trim() === ''
        ) {
            showAdminModalFieldError(field, 'This field is required.');
            return false;
        }

        if (field.checkValidity()) {
            clearAdminModalFieldError(field);
            return true;
        }

        showAdminModalFieldError(field, getAdminModalValidationMessage(field));
        return false;
    }

    function clearAdminModalErrorSummary($form) {
        $form.find('.admin-form-modal__error-summary').remove();
    }

    function showAdminModalErrorSummary($form, invalidCount) {
        var $body = $form.find('.admin-form-modal__body').first();
        var message =
            invalidCount === 1
                ? 'Please correct the highlighted field.'
                : 'Please correct the ' + invalidCount + ' highlighted fields.';
        var $summary = $('<div>', {
            class: 'admin-form-modal__error-summary',
            role: 'alert',
            tabindex: '-1',
            text: message,
        });

        clearAdminModalErrorSummary($form);
        $body.prepend($summary);
        return $summary;
    }

    function focusAdminModalField(field) {
        var $field = $(field);

        if ($field.hasClass('select2-hidden-accessible')) {
            $field.select2('open');
            return;
        }

        field.focus();
    }

    function clearAdminModalValidation($form) {
        clearAdminModalErrorSummary($form);
        $form.find(adminModalFieldSelector).each(function () {
            clearAdminModalFieldError(this);
            $(this).removeData('admin-validation-touched');
        });
        $form.removeData('admin-validation-submitted');
    }

    function prepareAdminModalForm(form) {
        var $form = $(form);

        $form.attr('novalidate', 'novalidate');
        $form.find(adminModalFieldSelector).each(function () {
            prepareAdminModalField(this);
        });
    }

    function ensureOfflineBookingForm(modal) {
        var $modal = $(modal);
        var $form = $modal.find('form.admin-offline-booking-form').first();

        if ($form.length) {
            return $form;
        }

        var action = $modal.attr('data-form-action');
        var $body = $modal.find('.admin-offline-booking-body').first();
        var $footer = $modal.find('.admin-offline-booking-footer').first();

        if (!action || !$body.length || !$footer.length) {
            return $();
        }

        $form = $('<form>', {
            action: action,
            method: 'post',
            enctype: 'multipart/form-data',
            class: 'admin-form-modal__form admin-offline-booking-form',
            novalidate: 'novalidate',
        });

        $form.attr('id', 'offline_booking_form_' + ($modal.attr('id') || 'modal'));
        $form.insertBefore($body);

        $modal
            .find('.admin-form-modal__content > input[type="hidden"]')
            .appendTo($form);
        $form.append($body, $footer);

        if (!$form.find('input[name="q2r_secure"]').length && getCsrfHash()) {
            $('<input>', {
                type: 'hidden',
                name: 'q2r_secure',
                value: getCsrfHash(),
            }).prependTo($form);
        }

        return $form;
    }

    function validateAdminModalForm(form, focusFirstInvalid) {
        var $form = $(form);
        var invalidFields = [];

        prepareAdminModalForm(form);
        $form.data('admin-validation-submitted', true);
        $form.find(adminModalFieldSelector).each(function () {
            if (!validateAdminModalField(this)) {
                invalidFields.push(this);
            }
        });

        if (!invalidFields.length) {
            clearAdminModalErrorSummary($form);
            return true;
        }

        showAdminModalErrorSummary($form, invalidFields.length);

        if (focusFirstInvalid) {
            focusAdminModalField(invalidFields[0]);
        }

        return false;
    }

    $('form.admin-form-modal__form').each(function () {
        prepareAdminModalForm(this);
    });

    $(document).on('show.bs.modal', '.admin-form-modal', function () {
        var $modal = $(this);

        if (
            $modal.parents('form').length &&
            ($modal.hasClass('admin-offline-booking-modal') ||
                $modal.find('form.admin-form-modal__form').length)
        ) {
            $modal.appendTo(document.body);
        }

        if ($modal.hasClass('admin-offline-booking-modal')) {
            ensureOfflineBookingForm(this);
        }

        $modal.find('form.admin-form-modal__form').each(function () {
            prepareAdminModalForm(this);
        });
    });

    $(document).on(
        'blur',
        adminModalDelegatedFieldSelector,
        function () {
            $(this).data('admin-validation-touched', true);
            validateAdminModalField(this);
        }
    );

    $(document).on(
        'input change',
        adminModalFieldSelector,
        function () {
            var $field = $(this);
            var $form = $field.closest('form');
            var $group = $field.closest('.form-group, .admin-parcel-field');
            var parcelErrorId = $field.attr('data-parcel-error-id');

            // Editing dismisses the previous error; blur/submit validates again.
            clearAdminModalFieldError(this);
            $field.data('admin-validation-touched', false);
            $field.data('validation-touched', false);
            $group.removeClass('has-error');
            $group.children('.form-error').empty();
            if (parcelErrorId) {
                $('#' + parcelErrorId).addClass('d-none').text('');
            }

            if (!$form.find('[aria-invalid="true"]').length) {
                clearAdminModalErrorSummary($form);
            }
        }
    );

    $(document).on('submit', 'form.admin-form-modal__form', function (event) {
        if (validateAdminModalForm(this, true)) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
    });

    $(document).on('hidden.bs.modal', '.admin-form-modal', function () {
        clearAdminModalValidation($(this).find('form.admin-form-modal__form'));
    });

    window.AdminModalValidation = {
        clear: function (form) {
            clearAdminModalValidation($(form));
        },
        clearFieldError: function (field) {
            var target = $(field)[0];
            if (target) {
                clearAdminModalFieldError(target);
            }
        },
        setFieldError: function (field, message) {
            var target = $(field)[0];
            if (target) {
                showAdminModalFieldError(target, message);
            }
        },
        validate: function (form) {
            return validateAdminModalForm($(form)[0], true);
        },
    };

    $('#filePreviewModal').on('hidden.bs.modal', function () {
        $('#filePreviewModalImage').attr('src', '');
    });

    // Dropzone Configuration
    if (Dropzone.instances.length > 0)
        Dropzone.instances.forEach((dz) => dz.destroy());
    Dropzone.options.upload_photo_form = {
        maxFilesize: 5,
        acceptedFiles: '.jpg, .jpeg, .png, .gif',
        init: function () {
            this.on('success', function () {
                if (
                    this.getQueuedFiles().length === 0 &&
                    this.getUploadingFiles().length === 0
                ) {
                    location.reload();
                }
            });
        },
    };

    // Utility functions to handle button states
    function toggleSubmitBtn(isDisabled) {
        const submitButton = $('#submit');
        submitButton.prop('disabled', isDisabled);
        submitButton.toggleClass('disabled', isDisabled);
        submitButton.html(isDisabled ? 'Please Wait...' : 'Submit');
    }

    // Quick Mail Form Submission
    $('#quick_mail_form').on('submit', function (e) {
        e.preventDefault();
        const formData = $(this).serialize();

        $.post(
            base_url + 'admin/send_quick_mail_ajax',
            formData,
            function (msg) {
                const alertType = msg == 1 ? 'success' : 'danger';
                const alertMessage =
                    msg == 1 ? 'Mail successfully sent.' : 'Email not Sent!';
                $('#q_status_msg')
                    .html(
                        `<div class="alert alert-${alertType} text-center">${alertMessage}</div>`
                    )
                    .fadeIn('fast')
                    .delay(30000)
                    .fadeOut('slow');
                if (msg == 1) $('#quick_mail_form')[0].reset();
            }
        );
    });

    //Loading icon on submit
    $(document).ready(function () {
        $('#submit_button').submit(function (e) {
            $('#send_mail_btn').attr('disabled', true);
            $('#btn_text').text('Please wait...');
            $('#loading_icon').show();
        });
    });

    //Loading icon on submit
    $(document).ready(function () {
        $('#submit_buttons').submit(function (e) {
            $('#send_mail_btns').attr('disabled', true);
            $('#btn_texts').text('Please wait...');
            $('#loading_icons').show();
        });
    });

    // Reusable DataTable Initialization Function
    // UPDATED: Added extraDataCallback to handle custom filters reliably
    function initializeDataTable(
        selector,
        ajaxUrl,
        searchLabel,
        extraDataCallback = null,
        options = null
    ) {
        var config = {
            paging: true,
            pageLength: 10,
            lengthChange: true,
            searching: true,
            info: true,
            scrollX: true,
            autoWidth: false,
            ordering: true,
            stateSave: false, // CHANGED: Set to false to prevent filter caching issues
            processing: true,
            serverSide: true,
            searchDelay: 800,
            pagingType: 'simple_numbers',
            dom: "<'dt_len_change'l>f<'dt_buttons'B>trip",
            language: {
                search: searchLabel,
                processing: 'Please wait a sec...',
                info: 'Showing _START_ to _END_ of _TOTAL_',
                infoFiltered: '(filtered from _MAX_ total)',
                emptyTable: 'No data to show.',
                lengthMenu: 'Show _MENU_ entries',
            },
            ajax: {
                url: ajaxUrl,
                type: 'POST',
                data: function (d) {
                    d.q2r_secure = getCsrfHash();
                    // If a callback is provided, run it to append extra data (filters)
                    if (extraDataCallback) {
                        extraDataCallback(d);
                    }
                },
                dataSrc: function (json) {
                    if (json && json.csrf_hash) {
                        updateCsrfHash(json.csrf_hash);
                    }

                    $(selector).removeData('csrfRetried');
                    $(selector + '_ajax_error').fadeOut('fast');
                    return json && json.data ? json.data : [];
                },
                error: function (xhr, textStatus) {
                    // A newer search replaced this request: not an error.
                    if (textStatus === 'abort') {
                        return;
                    }

                    var table = $(selector);
                    // Stale security token: fetch a fresh one and retry once, silently.
                    if (xhr && xhr.status === 403 && !table.data('csrfRetried')) {
                        table.data('csrfRetried', true);
                        $.getJSON(base_url + 'admin/csrf_token')
                            .done(function (res) {
                                updateCsrfHash(res && res.csrf_hash);
                                table.DataTable().ajax.reload(null, false);
                            })
                            .fail(function () {
                                showDataTableAjaxError(selector, getDataTableAjaxErrorMessage(xhr));
                            });
                        return;
                    }

                    showDataTableAjaxError(
                        selector,
                        getDataTableAjaxErrorMessage(xhr)
                    );
                },
            },
            initComplete: function () {
                // Search after a pause, and only from 2 characters (or when cleared),
                // so large tables are not queried on every keystroke.
                var api = this.api();
                var timer = null;
                $(api.table().container())
                    .find('div.dataTables_filter input')
                    .off('.DT')
                    .on('input.smbSearch', function () {
                        var value = this.value.trim();
                        clearTimeout(timer);
                        if (value.length === 1) {
                            return;
                        }
                        timer = setTimeout(function () {
                            if (api.search() !== value) {
                                api.search(value).draw();
                            }
                        }, 800);
                    });
            },
            columnDefs: [{ targets: [0, 1], orderable: false }],
            buttons: [
                { extend: 'colvis', className: 'data_export_buttons' },
                { extend: 'print', className: 'data_export_buttons' },
                { extend: 'excel', className: 'data_export_buttons' },
                { extend: 'csv', className: 'data_export_buttons' },
                { extend: 'pdf', className: 'data_export_buttons' },
            ],
        };

        options = options || {};
        config.__smbId = $(selector).attr('id');
        return $(selector).DataTable(applyCardLayout(config, options));
    }

    // Card table system, shared by every redesigned admin list.
    // One toolbar (title + count, search, filters, page action, Columns, Export),
    // skeleton loading, empty and no-results states, an optional bulk bar that
    // drives the existing bulk form, and a footer (showing, rows, pages).
    // Tables that don't pass { card: true } keep their current layout.
    var SMB_ICONS = {
        columns: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"></rect><path d="M9 4v16M15 4v16"></path></svg>',
        export: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11"></path><path d="m7 10 5 5 5-5"></path><path d="M5 20h14"></path></svg>',
        caret: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>',
    };

    function smbToast(title, message) {
        var stack = $('.smb-toasts');
        if (!stack.length) {
            stack = $('<div class="smb-toasts" aria-live="assertive"></div>').appendTo('body');
        }
        var toast = $(
            '<div class="smb-toast" role="alert"><i class="las la-exclamation-circle" aria-hidden="true"></i>' +
                '<div><b></b><span></span></div>' +
                '<button type="button" class="smb-toast-close" aria-label="Dismiss">&times;</button></div>'
        );
        toast.find('b').text(title);
        toast.find('span').text(message);
        toast.find('.smb-toast-close').on('click', function () {
            toast.remove();
        });
        stack.append(toast);
        setTimeout(function () {
            toast.fadeOut(200, function () {
                toast.remove();
            });
        }, 6000);
    }

    function smbSkeletonRows(api, rows) {
        var cols = api.columns(':visible').count();
        var html = '';
        for (var r = 0; r < rows; r++) {
            html += '<tr class="smb-skeleton">';
            for (var c = 0; c < cols; c++) {
                html += '<td><span class="smb-sk" style="width:' + (50 + ((r * 7 + c * 13) % 45)) + '%"></span></td>';
            }
            html += '</tr>';
        }
        return html;
    }

    function applyCardLayout(config, options) {
        if (!options.card) {
            return config;
        }

        var baseInit = config.initComplete;
        var noun = options.noun || 'records';
        config.dom = "<'smb-bar'<'smb-bar-title'><'smb-bar-tools'fB>>" +
            "<'smb-scroll'tr>" +
            "<'smb-foot'i<'smb-foot-right'lp>>";
        config.scrollX = false;
        config.autoWidth = false;
        config.pageLength = options.pageLength || 10;
        config.lengthMenu = [10, 25, 50, 100];
        config.pagingType = 'simple_numbers';
        config.language = $.extend({}, config.language, {
            search: '',
            searchPlaceholder: options.searchPlaceholder || 'Search',
            processing: '',
            info: 'Showing _START_–_END_ of _TOTAL_',
            infoEmpty: 'Showing 0 of 0',
            infoFiltered: '',
            lengthMenu: 'Rows _MENU_',
            zeroRecords:
                '<div class="smb-empty"><i class="las la-search" aria-hidden="true"></i><b>No ' + noun + ' match your search</b>' +
                'Check the spelling, or clear the search and filters.' +
                '<div><button type="button" class="btn btn-default btn-sm smb-clear">Clear search</button></div></div>',
            emptyTable:
                '<div class="smb-empty"><i class="las la-inbox" aria-hidden="true"></i><b>No ' + noun + ' yet</b>' +
                'They will show here once they are added.</div>',
            paginate: { previous: '‹', next: '›' },
        });
        config.buttons = [
            { extend: 'colvis', columns: options.visibleColumns || '', text: SMB_ICONS.columns + 'Columns', className: 'btn btn-default' },
            {
                extend: 'collection',
                text: SMB_ICONS.export + 'Export' + SMB_ICONS.caret,
                className: 'btn btn-default',
                buttons: ['print', 'excel', 'csv', 'pdf'].map(function (format) {
                    return options.exportColumns ? { extend: format, exportOptions: { columns: options.exportColumns } } : format;
                }),
            },
        ];
        if (options.columnDefs) {
            config.columnDefs = options.columnDefs;
        }
        if (options.order) {
            config.order = options.order;
        }

        var buildCard = function (api) {
            var wrapper = $(api.table().container()).addClass('smb-dt');
            var card = wrapper.closest('.smb-card');
            var tools = wrapper.find('.smb-bar-tools');
            var count = $('<span class="smb-count"></span>');
            wrapper
                .find('.smb-bar-title')
                .append($('<h2></h2>').text(options.title || ''), count, options.titleNote ? $(options.titleNote) : null);

            if (options.filters) {
                wrapper.find('.dataTables_filter').after($(options.filters).children());
            }
            if (options.actions) {
                tools.find('.dt-buttons').before($(options.actions).children());
            }

            var updateCount = function () {
                count.text(Number(api.page.info().recordsTotal).toLocaleString());
            };
            api.on('draw', updateCount);

            // Clear search and filters from the no-results state.
            wrapper.on('click', '.smb-clear', function () {
                wrapper.find('.dataTables_filter input').val('');
                tools.find('select').each(function () {
                    this.selectedIndex = 0;
                    $(this).trigger('change');
                });
                api.search('').draw();
            });

            // Bulk bar: shows when rows are ticked and drives the page's existing bulk form.
            if (options.bulk && $(options.bulk).length) {
                var bulk = $(
                    '<div class="smb-bulk" hidden><b class="smb-bulk-count"></b><span class="smb-grow"></span>' +
                        '<span class="smb-bulk-actions"></span>' +
                        '<button type="button" class="btn btn-sm smb-bulk-clear">Clear</button></div>'
                );
                bulk.find('.smb-bulk-actions').append($(options.bulk).find('select, .bulk_action_btn, button[type=submit]'));
                $(options.bulk).hide();
                wrapper.find('.smb-bar').after(bulk);
                var syncBulk = function () {
                    var ticked = wrapper.find('.bulk_select_box:checked').length;
                    bulk.prop('hidden', ticked === 0);
                    bulk.find('.smb-bulk-count').text(ticked + ' selected');
                };
                wrapper.on('change', '.bulk_select_box, .select_all', function () {
                    if ($(this).hasClass('select_all')) {
                        wrapper.find('.bulk_select_box').prop('checked', this.checked);
                    }
                    syncBulk();
                });
                bulk.on('click', '.smb-bulk-clear', function () {
                    wrapper.find('.bulk_select_box, .select_all').prop('checked', false);
                    syncBulk();
                });
                api.on('draw', function () {
                    wrapper.find('.select_all').prop('checked', false);
                    syncBulk();
                });
            }

            card.removeClass('smb-booting');
        };
        config.initComplete = function (settings, json) {
            if (baseInit) {
                baseInit.call(this, settings, json);
            }
        };
        // Build the toolbar before the first request so it shows while rows load.
        $(document).on('preInit.dt', function (e, settings) {
            if (settings.nTable && settings.nTable.id === config.__smbId && !settings._smbBuilt) {
                settings._smbBuilt = true;
                buildCard(new $.fn.dataTable.Api(settings));
            }
        });

        // Loading: skeleton rows on first load, a soft fade while paging or searching.
        var firstLoad = true;
        $(document).on('processing.dt', function (e, settings, processing) {
            if (!settings.nTable || settings.nTable.id !== config.__smbId) {
                return;
            }
            var api = new $.fn.dataTable.Api(settings);
            var card = $(settings.nTable).closest('.smb-card');
            if (processing && firstLoad) {
                $(settings.nTBody).html(smbSkeletonRows(api, 5));
            }
            card.toggleClass('smb-loading', processing && !firstLoad);
            if (!processing) {
                firstLoad = false;
            }
        });

        return config;
    }

    // admins list (client-side)
    if ($('#admins-table').length) {
        $('#admins-table').DataTable(applyCardLayout({
            __smbId: 'admins-table',
            order: [],
            initComplete: function () {
                var api = this.api();
                $('#admins_role_filter').on('change', function () {
                    api.column(3).search(this.value ? '^' + $.fn.dataTable.util.escapeRegex(this.value) + '$' : '', true, false).draw();
                });
            },
        }, {
            card: true,
            title: 'Admins',
            noun: 'admins',
            filters: '#admins-table_filters',
            actions: '#admins-table_actions',
            searchPlaceholder: 'Name, email or role',
            columnDefs: [{ targets: [1, 2, 3, 4, 5, 6], orderable: false }, { targets: [6], searchable: false }],
        }));
    }

    // Bookings on a traveller's trip (client-side, same card table as the bookings list)
    if ($('#traveller_bookings_table').length) {
        var tripTable = $('#traveller_bookings_table');
        var tripHeadings = tripTable.find('thead th').map(function () { return $(this).text().trim(); }).get();
        var tripPhoto = tripHeadings.indexOf('Parcel photo') === 1;
        var tripApi = tripTable.DataTable(applyCardLayout({
            __smbId: 'traveller_bookings_table',
            order: [],
        }, {
            card: true,
            title: 'Bookings on this trip',
            noun: 'bookings',
            searchPlaceholder: 'Search bookings',
            exportColumns: function (index, data, header) { return index >= 1 && header.parentNode !== null; },
            columnDefs: [{ targets: [0, tripHeadings.indexOf('Items')].concat(tripPhoto ? [1] : []), orderable: false, searchable: false }],
        }));
        $(tripApi.rows().nodes()).each(function () {
            $(this).children('td').each(function (index) {
                this.dataset.label = tripHeadings[index];
            });
        });
        pinTableColumns(tripTable, tripApi, tripPhoto ? [0, 1, 2] : [0, 1]);

        // Show a traveller's photo as soon as it comes in, while the page is in use and any link is still open.
        var waitingForPhoto = function () { return $(tripApi.cells().nodes()).filter('[data-parcel-photo]').has('.smb-copy-link'); };
        var lastActive = Date.now();
        var checkingPhotos = false;
        var checkPhotos = function () {
            if (checkingPhotos || document.hidden || Date.now() - lastActive > 15 * 60000 || !waitingForPhoto().length) return;
            checkingPhotos = true;
            $.ajax({
                url: location.pathname + '?photos=1', dataType: 'json', cache: false, timeout: 8000,
                success: function (result) {
                    waitingForPhoto().each(function () {
                        var html = result && result.cells && result.cells[this.dataset.parcelPhoto];
                        if (html && $(html).attr('data-photos') !== $(this).children('.smb-photo-cell').attr('data-photos')) tripApi.cell(this).data(html);
                    });
                },
                complete: function () { checkingPhotos = false; },
            });
        };
        if (waitingForPhoto().length) {
            $(document).on('mousemove keydown click touchstart scroll', function () { lastActive = Date.now(); });
            document.addEventListener('visibilitychange', function () { lastActive = Date.now(); checkPhotos(); });
            setInterval(checkPhotos, 10000);
        }
    }

    // Initialize DataTables

    [
        ['users_table', 'user_ajax', 'All users'],
        ['pending_users_table', 'pending_users_ajax', 'Pending users'],
        ['approved_users_table', 'approved_users_ajax', 'Approved users'],
    ].forEach(function (list) {
        var selector = '#' + list[0];
        var table = $(selector).addClass('smb-user-list');
        if (!table.length) return;
        var headings = table.find('th').map(function () { return $(this).text().trim(); }).get();
        var bulk = table.find('.select_all').length > 0;
        var country = $('#user_country');
        var verification = $('#user_verification');
        var docs = headings.indexOf('Utility bill');
        var api = initializeDataTable(selector, base_url + 'admin_users/' + list[1], 'Search users', function (data) {
            data.country = country.val();
            if (verification.length) data.verification = verification.val();
        }, {
            card: true, title: list[2], noun: 'users', searchPlaceholder: 'Name, email or phone',
            filters: selector + '_filters', bulk: bulk ? '.bulk-section' : null,
            order: [[headings.length - 1, 'desc']], visibleColumns: ':not(.noVis)',
            exportColumns: function (index, data, header) { return index >= 2 && header.parentNode !== null; },
            columnDefs: [
                { targets: 0, visible: bulk, orderable: false, searchable: false, className: 'noVis' },
                { targets: docs < 0 ? [1] : [1, docs], orderable: false },
                { targets: '_all', createdCell: function (cell, value, row, index, column) { cell.dataset.label = headings[column]; } },
            ],
        });
        country.add(verification).on('change', function () { api.ajax.reload(); });
    });

    function pinTableColumns(table, api, indices) {
        var pinned = indices.map(function (index) {
            var header = api.column(index).header();
            header.classList.add('table-pin-' + index);
            return header;
        });
        function updatePinOffsets() {
            var left = 0;
            pinned.forEach(function (header, index) {
                table[0].style.setProperty('--table-pin-left-' + index, left + 'px');
                left += header.getBoundingClientRect().width;
            });
        }
        var observer = new ResizeObserver(updatePinOffsets);
        pinned.forEach(function (header) { observer.observe(header); });
        api.on('column-visibility.dt draw.dt', updatePinOffsets);
    }

    ['upcoming', 'approved', 'pending'].forEach(function (kind) {
        var selector = '#' + kind + '_travellers_table';
        var table = $(selector).addClass('smb-traveller-list');
        if (!table.length) return;
        var headings = table.find('thead th').map(function () { return $(this).text().trim(); }).get();
        var canBulk = table.find('.select_all').length > 0;
        var titles = { upcoming: 'Upcoming travellers', approved: 'All travellers', pending: 'Pending travellers' };
        var destination = $('#destination_filter');
        var api = initializeDataTable(selector, base_url + 'admin_travellers/' + kind + '_travellers_ajax', 'Search travellers', function (d) {
            if (destination.length) d.destination = destination.val();
        }, {
            card: true, title: titles[kind], noun: 'travellers', searchPlaceholder: 'Search travellers',
            titleNote: '<span class="smb-bag-key" aria-label="Bag space key"><span><i class="is-used"></i>Used</span><span><i></i>Available</span></span>',
            filters: selector + '_filters', bulk: canBulk ? '.bulk-section' : null,
            visibleColumns: ':not(.noVis)', order: [[2, kind === 'approved' ? 'desc' : 'asc']],
            exportColumns: function (index, data, header) { return index >= 2 && header.parentNode !== null; },
            columnDefs: [
                { targets: 0, visible: canBulk, orderable: false, searchable: false, className: 'noVis' },
                { targets: headings.indexOf('Itinerary') === -1 ? [1] : [1, 3], orderable: false },
                { targets: '_all', createdCell: function (cell, value, row, index, column) {
                    cell.dataset.label = headings[column];
                    if (column < 3) cell.classList.add('table-pin-' + column);
                } },
            ],
        });
        pinTableColumns(table, api, [0, 1, 2]);
        destination.on('change', function () { api.ajax.reload(); });
    });

    if ($('#arrivals_travellers_table').length) {
        var arrivalDestination = $('#arrivals_destination_filter');
        var arrivalsDestinationKey = 'smb_arrivals_destination';
        var destination = '';
        try {
            var saved = sessionStorage.getItem(arrivalsDestinationKey);
            if (['', 'Nigeria', 'United Kingdom'].indexOf(saved) !== -1) destination = saved;
        } catch (error) { /* Storage is optional. */ }
        arrivalDestination.val(destination);
        var arrivalsTable = initializeDataTable('#arrivals_travellers_table', base_url + 'shipping/arrivals_ajax', 'Search arrivals', function (d) {
            d.destination = arrivalDestination.val();
        }, {
            card: true, title: 'Arrivals', noun: 'arrivals', searchPlaceholder: 'Search arrivals',
            filters: '#arrivals_travellers_table_filters', order: [[1, 'desc']],
            exportColumns: function (index, data, header) { return index > 0 && header.parentNode !== null; },
            columnDefs: [
                {targets: $('#arrivals_travellers_table th').length === 7 ? [0, 6] : [0], orderable: false},
                {targets: 0, className: 'table-pin-0'},
                {targets: 1, className: 'table-pin-1'},
            ],
        });
        pinTableColumns($('#arrivals_travellers_table'), arrivalsTable, [0, 1]);
        arrivalDestination.on('change', function () {
            try { sessionStorage.setItem(arrivalsDestinationKey, this.value); } catch (error) { /* Storage is optional. */ }
            arrivalsTable.ajax.reload();
        });
    }

    // Mark all of a traveller's parcels as arrived
    var arrivedTravellerId = 0;
    $(document).on('click', '.smb-mark-arrived', function () {
        var button = $(this);
        var ready = Number(button.data('ready'));
        arrivedTravellerId = Number(button.data('traveller-id'));
        $('#markArrivedModal [data-arrived-name]').text(button.data('name'));
        $('#markArrivedModal [data-arrived-text]').text(
            'Record arrival for ' + (ready === 1 ? '1 booking' : ready + ' bookings') +
            '? Existing shipping and delivery updates will stay in place.'
        );
        $('#markArrivedModal').modal('show');
    });
    $('#mark_arrived_submit').on('click', function () {
        var button = $(this).prop('disabled', true);
        $.ajax({
            url: base_url + 'shipping/mark_arrived_ajax/' + arrivedTravellerId,
            type: 'POST', timeout: 20000, data: { q2r_secure: getCsrfHash() },
            success: function (response) {
                var result = parseJsonResponse(response) || {};
                updateCsrfHash(result.csrf_hash);
                if (!result.status) { smbToast('Not marked as arrived', result.msg || 'Please try again.'); return; }
                sessionStorage.setItem('parcel_success_msg', result.msg);
                location.reload();
            },
            error: function (xhr) {
                var result = parseJsonResponse(xhr.responseText) || {};
                updateCsrfHash(result.csrf_hash);
                smbToast('Not marked as arrived', result.msg || 'Please try again.');
            },
            complete: function () { button.prop('disabled', false); $('#markArrivedModal').modal('hide'); },
        });
    });

    $(document).on('click', '.smb-copy-link', function () {
        var label = $(this).find('span').text('Copied');
        setTimeout(function () { label.text('Copy link'); }, 2000);
    });

    /////////////////////////////////////////////////////////

    initializeDataTable(
        '#unapproved_travellers_table',
        base_url + 'admin_travellers/unapproved_travellers_ajax',
        'Search/filter Traveller:'
    );

    /////////////////////////////////////////////////////////

    var bookingLists = [
        ['bookings_table', 'all_bookings_ajax', 'All bookings'],
        ['completed_bookings_table', 'completed_bookings_ajax', 'Completed bookings'],
        ['canceled_bookings_table', 'canceled_bookings_ajax', 'Cancelled bookings'],
        ['user_bookings_table', 'all_bookings_ajax', 'Bookings'],
    ];
    bookingLists.forEach(function (list) {
        var table = $('#' + list[0]);
        if (!table.length) return;
        var headings = table.find('thead th').map(function () { return $(this).text().trim(); }).get();
        var canBulk = table.find('.select_all').length > 0;
        var userId = table.data('userId');
        var api = initializeDataTable('#' + list[0], base_url + 'admin_bookings/' + list[1], 'Search bookings', userId ? function (d) { d.user_id = userId; } : null, {
            card: true, title: list[2], noun: 'bookings', searchPlaceholder: 'Search bookings', pageLength: 10,
            bulk: canBulk ? '.booking-bulk-controls' : null,
            visibleColumns: ':not(.noVis)',
            exportColumns: function (index, data, header) {
                return index >= 2 && header.parentNode !== null;
            },
            order: [[2, 'desc']],
            columnDefs: [
                { targets: 0, visible: canBulk, orderable: false, searchable: false, className: 'noVis' },
                { targets: [1, headings.indexOf('Items')], orderable: false },
                { targets: '_all', createdCell: function (cell, value, row, index, column) {
                    cell.dataset.label = headings[column];
                    if (column < 3) cell.classList.add('table-pin-' + column);
                } },
            ],
        });

        pinTableColumns(table, api, [0, 1, 2]);
    });

    $('#arrivals_travellers_table, .smb-user-list, .smb-traveller-list, #bookings_table, #completed_bookings_table, #canceled_bookings_table, #traveller_bookings_table, #user_bookings_table')
        .on('show.bs.modal', '.modal', function () {
            var cell = this.parentNode;
            $(this).appendTo(document.body).one('hidden.bs.modal', function () {
                cell.appendChild(this);
            });
        });

    initializeDataTable(
        '#exchange_table',
        base_url + 'admin_exchange/all_exchange_rates',
        'Search/filter rates:',
        null,
        {
            card: true,
            title: 'Exchange rates',
            actions: '#exchange_table_actions',
            searchPlaceholder: 'Currency or date', noun: 'exchange rates',
            columnDefs: [
                { targets: [0, 1], orderable: false },
                { targets: [1], className: 'smb-num' },
            ],
        }
    )
        .order([2, 'desc'])
        .draw();

    /////////////////////////////////////////////////////////
    // FINANCE: card layout, Booking ID first, money right-aligned
    function financeTableOptions(title, filters) {
        return {
            card: true,
            title: title,
            filters: filters,
            searchPlaceholder: 'Booking ID, traveller, sender or KG', noun: 'bookings',
            columnDefs: [
                { targets: [2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14], orderable: false },
                { targets: [3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13], className: 'smb-num' },
            ],
        };
    }

    /////////////////////////////////////////////////////////
    // FINANCE (GBP)
    // ------------------------------------------------------
    if ($.fn.DataTable.isDataTable('#finances_table')) {
        $('#finances_table').DataTable().clear().destroy();
    }

    var gbpTable = initializeDataTable(
        '#finances_table',
        base_url + 'admin_finances/all_finances_ajax',
        'Search/filter Finance:',
        function (d) {
            d.month = $('#month_filter_gbp').val();
            d.year = $('#year_filter_gbp').val();
            d.route = $('#route_filter_gbp').val(); // UPDATED: route
        },
        financeTableOptions('Finance (GBP)', '#finances_table_filters')
    )
        .order([])
        .draw();

    // Trigger reload on filter change
    $('#month_filter_gbp, #year_filter_gbp, #route_filter_gbp').on(
        'change',
        function () {
            gbpTable.ajax.reload(null, true);
        }
    );

    /////////////////////////////////////////////////////////
    // CAD FINANCE
    // ------------------------------------------------------
    if ($.fn.DataTable.isDataTable('#finances_cad_table')) {
        $('#finances_cad_table').DataTable().clear().destroy();
    }

    var cadTable = initializeDataTable(
        '#finances_cad_table',
        base_url + 'admin_finances/all_cad_finances_ajax',
        'Search/filter Finance:',
        function (d) {
            d.month = $('#month_filter_cad').val();
            d.year = $('#year_filter_cad').val();
            d.route = $('#route_filter_cad').val(); // UPDATED: route
        },
        financeTableOptions('Finance (CAD)', '#finances_cad_table_filters')
    )
        .order([])
        .draw();

    // Trigger reload on filter change
    $('#month_filter_cad, #year_filter_cad, #route_filter_cad').on(
        'change',
        function () {
            cadTable.ajax.reload(null, true);
        }
    );

    // Trumbowyg Text Editor
    $(document).ready(function () {
        if ($('#email_message').length) {
            $('#email_message').trumbowyg({
                btns: [
                    ['viewHTML'],
                    ['formatting'],
                    ['bold', 'italic', 'underline', 'del'],
                    [
                        'justifyLeft',
                        'justifyCenter',
                        'justifyRight',
                        'justifyFull',
                    ],
                    ['unorderedList', 'orderedList'],
                    ['link'],
                    ['removeformat'],
                    ['fullscreen'],
                ],
            });
        }

        if ($('#email_messages').length) {
            $('#email_messages').trumbowyg({
                btns: [
                    ['viewHTML'],
                    ['formatting'],
                    ['bold', 'italic', 'underline', 'del'],
                    [
                        'justifyLeft',
                        'justifyCenter',
                        'justifyRight',
                        'justifyFull',
                    ],
                    ['unorderedList', 'orderedList'],
                    ['link'],
                    ['removeformat'],
                    ['fullscreen'],
                ],
            });
        }
    });

    // -----------------------------------------------------------------
    // OFFLINE BOOKING MODAL SCRIPT
    // -----------------------------------------------------------------

    $(document).on('shown.bs.modal', '.modal', function () {
        var selectElement = $(this).find('.select2-user');
        if (selectElement.length > 0) {
            if (!selectElement.hasClass('select2-hidden-accessible')) {
                selectElement.select2({
                    placeholder: 'Search and select user...',
                    allowClear: true,
                    dropdownParent: $(this).find('.modal-content'),
                });
            }
        }

        if (typeof window.initSmbPhoneInputs === 'function') {
            window.initSmbPhoneInputs(this);
        }
    });

    function syncModalPhoneInputs(modal) {
        if (typeof window.initSmbPhoneInputs === 'function') {
            window.initSmbPhoneInputs(modal[0]);
        }
    }

    function setAutofillPhone(modal, type, userData) {
        var countryCode = userData.phone_country_code || '+44';
        var localNumber = userData.phone_local_number || userData.phone || '';

        modal.find('select[name="' + type + '_country_code"]').val(countryCode);
        modal.find('input[name="' + type + '_phone"]').val(localNumber);
        syncModalPhoneInputs(modal);
    }

    function clearAutofillFields(modal, type) {
        modal.find('input[name="' + type + '_name"]').val('');
        modal.find('input[name="' + type + '_email"]').val('');
        modal.find('input[name="' + type + '_phone"]').val('');
        modal.find('select[name="' + type + '_country_code"]').val('+44');
        modal.find('input[name="' + type + '_address"]').val('');
        modal.find('input[name="' + type + '_locality"]').val('');
        modal.find('input[name="' + type + '_postcode"]').val('');
        syncModalPhoneInputs(modal);
        modal
            .find('input[name^="' + type + '_"], select[name^="' + type + '_"]')
            .trigger('input');
    }

    $(document).on('change', '.select2-user', function () {
        var userId = $(this).val();
        var modal = $(this).closest('.modal');

        modal.data('smb-user-details', null);
        modal
            .find('.autofill-agent, .autofill-receiver')
            .prop('checked', false);
        clearAutofillFields(modal, 'agent');
        clearAutofillFields(modal, 'receiver');

        if (userId) {
            $.ajax({
                url: base_url + 'admin_travellers/get_user_details/' + userId,
                type: 'GET',
                dataType: 'json',
                beforeSend: function () {
                    console.log('Fetching user data...');
                },
                success: function (data) {
                    modal.data('smb-user-details', data);
                },
                error: function (xhr, status, error) {
                    console.error('Failed to fetch user details:', error);
                    modal.data('smb-user-details', null);
                },
            });
        }
    });

    $(document).on('change', '.autofill-agent', function () {
        var modal = $(this).closest('.modal');
        var userData = modal.data('smb-user-details');

        if ($(this).is(':checked')) {
            if (userData) {
                modal.find('input[name="agent_name"]').val(userData.fullname);
                modal.find('input[name="agent_email"]').val(userData.email);
                setAutofillPhone(modal, 'agent', userData);
                modal.find('input[name="agent_address"]').val(userData.address);
                modal.find('input[name="agent_locality"]').val(userData.city);
                modal
                    .find('input[name="agent_postcode"]')
                    .val(userData.postal_code);
                modal
                    .find('input[name^="agent_"], select[name^="agent_"]')
                    .trigger('input');
            } else {
                alert('Please select an SMB User first.');
                $(this).prop('checked', false);
            }
        } else {
            clearAutofillFields(modal, 'agent');
        }
    });

    $(document).on('change', '.autofill-receiver', function () {
        var modal = $(this).closest('.modal');
        var userData = modal.data('smb-user-details');

        if ($(this).is(':checked')) {
            if (userData) {
                modal
                    .find('input[name="receiver_name"]')
                    .val(userData.fullname);
                modal.find('input[name="receiver_email"]').val(userData.email);
                setAutofillPhone(modal, 'receiver', userData);
                modal
                    .find('input[name="receiver_address"]')
                    .val(userData.address);
                modal
                    .find('input[name="receiver_locality"]')
                    .val(userData.city);
                modal
                    .find('input[name="receiver_postcode"]')
                    .val(userData.postal_code);
                modal
                    .find('input[name^="receiver_"], select[name^="receiver_"]')
                    .trigger('input');
            } else {
                alert('Please select an SMB User first.');
                $(this).prop('checked', false);
            }
        } else {
            clearAutofillFields(modal, 'receiver');
        }
    });

    $(document).ready(function () {
        $('#populateDropAddress').change(function () {
            if ($(this).is(':checked')) {
                var currentAddress = $('input[name="address"]').val();
                $('input[name="drop_address1"]').val(currentAddress);
            } else {
                $('input[name="drop_address1"]').val('');
            }
        });
    });

    $(document).ready(function () {
        $('#populateDropAddress2').change(function () {
            if ($(this).is(':checked')) {
                var currentAddress = $('input[name="address"]').val();
                $('input[name="drop_address2"]').val(currentAddress);
            } else {
                $('input[name="drop_address2"]').val('');
            }
        });
    });

    var selectedRemoveIndex = null;

    /* ================================================================
       ON PAGE LOAD: Check sessionStorage for a pending success message
       Show it as a dismissible banner at the top of the content area,
       then clear it so it doesn't show again on subsequent reloads.
    ================================================================ */
    $(function () {
        var pendingMsg = sessionStorage.getItem('parcel_success_msg');
        if (pendingMsg) {
            sessionStorage.removeItem('parcel_success_msg');

            var $banner = $(
                '<div class="alert alert-success alert-dismissible" id="parcel_success_banner" role="alert" style="margin-bottom:16px;">' +
                    '<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span>&times;</span></button>' +
                    '<i class="las la-check-circle me-2"></i> ' +
                    $('<div>').text(pendingMsg).html() +
                    '</div>'
            );

            // Insert at the top of the main content panel, after existing flash messages
            $('.x_content').prepend($banner);

            // Auto-dismiss after 5 seconds
            setTimeout(function () {
                $banner.fadeOut(400, function () {
                    $(this).remove();
                });
            }, 5000);
        }
    });

    /* ================================================================
       OPEN ADD PARCEL MODAL
    ================================================================ */
    window.openAddParcelModal = function (bookingId) {
        bookingId = parseInt(bookingId, 10) || 0;
        selectedRemoveIndex = null;
        if (!bookingId) {
            return;
        }
        $('#add_booking_id').val(bookingId);
        $('#add_item_name').val('');
        $('#add_category').val('');
        $('#add_item_size').val('');
        $('#add_notes').val('');
        $('#add_parcel_error').addClass('d-none').text('');
        $('#add_size_label').text('Size (KG) *');
        $('#addParcelModal').modal('show');
    };

    // Update size label when category changes
    $(document).on('change', '#add_category', function () {
        var label =
            $(this).val() === 'Documents/Small Electronics' || $(this).val() === 'Laptop' || $(this).val() === 'Documents/Electronics' || $(this).val() === 'Gold'
                ? 'Quantity (PC) *'
                : 'Size (KG) *';
        $('#add_size_label').text(label);
    });

    /* ================================================================
       OPEN REMOVE PARCEL MODAL
    ================================================================ */
    window.openRemoveParcelModal = function (bookingId, itemsJson) {
        bookingId = parseInt(bookingId, 10) || 0;
        selectedRemoveIndex = null;
        if (!bookingId) {
            return;
        }
        $('#remove_booking_id').val(bookingId);
        $('#remove_notes').val('');
        $('#remove_parcel_error').addClass('d-none').text('');
        $('#confirmRemoveParcel').prop('disabled', true);

        var items = [];
        try {
            items = JSON.parse(itemsJson);
        } catch (e) {
            items = [];
        }

        var html = '';
        if (!items || !items.length) {
            html = '<p class="text-muted">No items found on this booking.</p>';
        } else {
            $.each(items, function (index, item) {
                var name = $('<div>')
                    .text(item.item_name || item.name || '')
                    .html();
                var category = $('<div>')
                    .text(item.category || '')
                    .html();
                var size = (item.size || 0) + (item.unit || 'KG');
                html +=
                    '<div class="form-check border rounded p-2 mb-2 remove-item-option" data-index="' +
                    index +
                    '">' +
                    '<input class="form-check-input" type="radio" name="remove_item_radio" id="ri_' +
                    index +
                    '" value="' +
                    index +
                    '">' +
                    '<label class="form-check-label w-100" for="ri_' +
                    index +
                    '" style="cursor:pointer;">' +
                    '<strong>' +
                    name +
                    '</strong> &mdash; ' +
                    category +
                    ' &mdash; ' +
                    size +
                    '</label>' +
                    '</div>';
            });
        }
        $('#remove_items_list').html(html);

        $(document)
            .off('change', 'input[name="remove_item_radio"]')
            .on('change', 'input[name="remove_item_radio"]', function () {
                selectedRemoveIndex = parseInt($(this).val());
                $('.remove-item-option').removeClass('is-selected');
                $(this).closest('.remove-item-option').addClass('is-selected');
                $('#confirmRemoveParcel').prop('disabled', false);
            });

        $('#removeParcelModal').modal('show');
    };

    /* ================================================================
       CONFIRM ADD PARCEL
       On success: store message in sessionStorage, reload page.
       On error: show inline error in modal, do NOT reload.
    ================================================================ */
    $(document).on('click', '#confirmAddParcel', function () {
        var bookingId = parseInt($('#add_booking_id').val(), 10) || 0;
        var itemName = $.trim($('#add_item_name').val());
        var category = $('#add_category').val();
        var itemSize = parseFloat($('#add_item_size').val());
        var notes = $.trim($('#add_notes').val());
        var errBox = $('#add_parcel_error');

        errBox.addClass('d-none').text('');

        if (!bookingId) {
            errBox
                .text('Could not detect the selected booking. Close the modal and try again.')
                .removeClass('d-none');
            return;
        }

        if (!itemName || !category || !itemSize || itemSize <= 0) {
            errBox
                .text('Please fill in all required fields with valid values.')
                .removeClass('d-none');
            return;
        }

        var $btn = $(this)
            .prop('disabled', true)
            .html('<i class="las la-spinner la-spin me-1"></i> Adding...');

        $.ajax({
            url: base_url + 'admin_bookings/add_parcel_ajax',
            type: 'POST',
            data: {
                booking_id: bookingId,
                item_name: itemName,
                category: category,
                item_size: itemSize,
                notes: notes,
                q2r_secure: getCsrfHash(),
            },
            success: function (response) {
                var res;
                try {
                    res = JSON.parse(response);
                } catch (e) {
                    res = { status: false, msg: 'Invalid server response.' };
                }

                updateCsrfHash(res.csrf_hash);

                if (res.status) {
                    // Store success message and reload
                    sessionStorage.setItem(
                        'parcel_success_msg',
                        res.msg ||
                            'Parcel added successfully. Traveller has been notified.'
                    );
                    $('#addParcelModal').modal('hide');
                    location.reload();
                } else {
                    // Stay in modal, show error
                    $btn.prop('disabled', false).html(
                        '<i class="las la-plus me-1"></i> Add Parcel'
                    );
                    errBox
                        .text(
                            res.msg || 'Something went wrong. Please try again.'
                        )
                        .removeClass('d-none');
                }
            },
            error: function (xhr) {
                var res = null;
                try {
                    res = JSON.parse(xhr.responseText);
                } catch (e) {
                    res = null;
                }

                if (res && res.csrf_hash) {
                    updateCsrfHash(res.csrf_hash);
                }

                $btn.prop('disabled', false).html(
                    '<i class="las la-plus me-1"></i> Add Parcel'
                );
                errBox
                    .text(
                        (res && res.msg) || 'Server error. Please try again.'
                    )
                    .removeClass('d-none');
            },
        });
    });

    /* ================================================================
       CONFIRM REMOVE PARCEL
       On success: store message in sessionStorage, reload page.
       On error: show inline error in modal, do NOT reload.
    ================================================================ */
    $(document).on('click', '#confirmRemoveParcel', function () {
        if (selectedRemoveIndex === null) return;

        var bookingId = parseInt($('#remove_booking_id').val(), 10) || 0;
        var notes = $.trim($('#remove_notes').val());
        var errBox = $('#remove_parcel_error');

        errBox.addClass('d-none').text('');

        if (!bookingId) {
            errBox
                .text('Could not detect the selected booking. Close the modal and try again.')
                .removeClass('d-none');
            return;
        }

        var $btn = $(this)
            .prop('disabled', true)
            .html('<i class="las la-spinner la-spin me-1"></i> Removing...');

        $.ajax({
            url: base_url + 'admin_bookings/remove_parcel_ajax',
            type: 'POST',
            data: {
                booking_id: bookingId,
                item_index: selectedRemoveIndex,
                notes: notes,
                q2r_secure: getCsrfHash(),
            },
            success: function (response) {
                var res;
                try {
                    res = JSON.parse(response);
                } catch (e) {
                    res = { status: false, msg: 'Invalid server response.' };
                }

                updateCsrfHash(res.csrf_hash);

                if (res.status) {
                    // Store success message and reload
                    sessionStorage.setItem(
                        'parcel_success_msg',
                        res.msg ||
                            'Parcel removed successfully. Traveller has been notified.'
                    );
                    $('#removeParcelModal').modal('hide');
                    location.reload();
                } else {
                    // Stay in modal, show error
                    $btn.prop('disabled', false).html(
                        '<i class="las la-minus me-1"></i> Remove Selected'
                    );
                    errBox
                        .text(
                            res.msg || 'Something went wrong. Please try again.'
                        )
                        .removeClass('d-none');
                }
            },
            error: function (xhr) {
                var res = null;
                try {
                    res = JSON.parse(xhr.responseText);
                } catch (e) {
                    res = null;
                }

                if (res && res.csrf_hash) {
                    updateCsrfHash(res.csrf_hash);
                }

                $btn.prop('disabled', false).html(
                    '<i class="las la-minus me-1"></i> Remove Selected'
                );
                errBox
                    .text(
                        (res && res.msg) || 'Server error. Please try again.'
                    )
                    .removeClass('d-none');
            },
        });
    });

    /* ================================================================
       CONTROLLED PARCEL CANCELLATION
       Super Admin only. Errors remain inside the modal; reload happens
       only after the server commits the cancellation and audit entry.
    ================================================================ */
    function setParcelInlineError(fieldSelector, errorSelector, isValid, message, showAll) {
        var $field = $(fieldSelector);
        var $error = $(errorSelector);
        var shouldShow = !isValid && (showAll || $field.data('validation-touched'));

        $field.attr('aria-invalid', shouldShow ? 'true' : 'false');
        $field.attr('data-parcel-error-id', $error.attr('id'));
        $field.closest('.admin-parcel-field').toggleClass('has-error', shouldShow);
        $error.toggleClass('d-none', !shouldShow).text(shouldShow ? message : '');
    }

    function validateCancelParcel(showAll) {
        var bookingId = parseInt($('#cancel_booking_id').val(), 10) || 0;
        var reason = $.trim($('#cancellation_reason').val());
        var refundStatus = String($('#cancel_refund_status').val() || '');
        var refundReference = $.trim($('#cancel_refund_reference').val());
        var refundAmount = refundStatus === 'not_required'
            ? 0
            : parseFloat($('#cancel_refund_amount').val());
        var confirmed = $('#confirm_cancel_parcel').is(':checked');
        var validStatuses = ['refunded', 'not_required'];
        var reasonValid = reason.length >= 5 && reason.length <= 500;
        var statusValid = validStatuses.indexOf(refundStatus) !== -1;
        var amountValid = refundStatus === 'not_required' || (!isNaN(refundAmount) && refundAmount >= 0);
        var referenceValid = refundStatus !== 'refunded' || refundReference.length > 0;

        setParcelInlineError('#cancellation_reason', '#cancellation_reason_error', reasonValid, 'Enter a cancellation reason between 5 and 500 characters.', showAll);
        setParcelInlineError('#cancel_refund_status', '#cancel_refund_status_error', statusValid, 'Select a valid refund status.', showAll);
        setParcelInlineError('#cancel_refund_amount', '#cancel_refund_amount_error', amountValid, 'Enter a valid refund amount.', showAll);
        setParcelInlineError('#cancel_refund_reference', '#cancel_refund_reference_error', referenceValid, 'Enter the manual refund reference.', showAll);
        setParcelInlineError('#confirm_cancel_parcel', '#confirm_cancel_parcel_error', confirmed, 'Confirm that you want to cancel this parcel.', showAll);

        return bookingId > 0 && reasonValid && statusValid && amountValid && referenceValid && confirmed;
    }

    function syncCancelParcelSubmitState() {
        $('#confirmCancelParcel').prop('disabled', !validateCancelParcel(false));
    }

    $(document).on('click', '.open-cancel-parcel', function (event) {
        event.preventDefault();

        var $trigger = $(this);
        var bookingId = parseInt($trigger.data('booking-id'), 10) || 0;
        var reference = String($trigger.data('booking-reference') || ('#' + bookingId));
        var amount = parseFloat($trigger.data('refund-amount'));
        var currency = String($trigger.data('currency') || '').toUpperCase();

        if (!bookingId) {
            return;
        }

        $('#cancel_booking_id').val(bookingId);
        $('#cancel_parcel_reference').text(reference);
        $('#cancellation_reason').val('');
        $('#cancel_refund_status').val('');
        $('#cancel_refund_amount')
            .val(isNaN(amount) ? '0.00' : amount.toFixed(2))
            .prop('disabled', false);
        $('#cancel_refund_currency').text(currency || 'Currency');
        $('#cancel_refund_reference').val('');
        $('#cancel_refund_reference_group').hide();
        $('#confirm_cancel_parcel').prop('checked', false);
        $('#cancelParcelModal').find('input, select, textarea').removeData('validation-touched').attr('aria-invalid', 'false');
        $('#cancelParcelModal').find('.admin-parcel-field').removeClass('has-error');
        $('#cancelParcelModal').find('.admin-form-field-error').addClass('d-none').text('');
        $('#cancel_parcel_error').addClass('d-none').text('');
        $('#confirmCancelParcel').prop('disabled', true).html('<i class="las la-times"></i> Cancel Parcel');

        var $actionModal = $trigger.closest('.modal');
        if ($actionModal.length) {
            $actionModal.modal('hide');
            setTimeout(function () {
                $('#cancelParcelModal').modal('show');
            }, 200);
        } else {
            $('#cancelParcelModal').modal('show');
        }
    });

    $(document).on('change', '#cancel_refund_status', function () {
        var status = $(this).val();
        var requiresReference = status === 'refunded';
        $('#cancel_refund_reference_group').toggle(requiresReference);
        $('#cancel_refund_reference').prop('required', requiresReference);

        if (status === 'not_required') {
            $('#cancel_refund_amount').val('0.00').prop('disabled', true);
            $('#cancel_refund_reference').val('');
        } else {
            $('#cancel_refund_amount').prop('disabled', false);
        }
        syncCancelParcelSubmitState();
    });

    $(document).on('input', '#cancellation_reason, #cancel_refund_amount, #cancel_refund_reference', syncCancelParcelSubmitState);
    $(document).on('change', '#confirm_cancel_parcel', function () {
        $(this).data('validation-touched', false);
        syncCancelParcelSubmitState();
    });
    $(document).on('blur', '#cancellation_reason, #cancel_refund_amount, #cancel_refund_reference', function () {
        $(this).data('validation-touched', true);
        validateCancelParcel(false);
    });

    $(document).on('click', '#confirmCancelParcel', function () {
        var bookingId = parseInt($('#cancel_booking_id').val(), 10) || 0;
        var reason = $.trim($('#cancellation_reason').val());
        var refundStatus = $('#cancel_refund_status').val();
        var refundReference = $.trim($('#cancel_refund_reference').val());
        var refundAmount = refundStatus === 'not_required'
            ? 0
            : parseFloat($('#cancel_refund_amount').val());
        var confirmed = $('#confirm_cancel_parcel').is(':checked');
        var $error = $('#cancel_parcel_error');

        $error.addClass('d-none').text('');

        if (!bookingId) {
            $error.text('Could not detect the selected booking. Close the modal and try again.').removeClass('d-none');
            return;
        }
        if (!validateCancelParcel(true)) {
            return;
        }

        var $button = $(this)
            .prop('disabled', true)
            .html('<i class="las la-spinner la-spin"></i> Cancelling...');

        $.ajax({
            url: base_url + 'admin_bookings/cancel_parcel_ajax',
            type: 'POST',
            data: {
                booking_id: bookingId,
                cancellation_reason: reason,
                refund_status: refundStatus,
                refund_reference: refundReference,
                refund_amount: refundAmount,
                q2r_secure: getCsrfHash(),
            },
            success: function (response) {
                var result = response;
                if (typeof response !== 'object') {
                    try {
                        result = JSON.parse(response);
                    } catch (e) {
                        result = { status: false, msg: 'Invalid server response.' };
                    }
                }

                updateCsrfHash(result.csrf_hash);

                if (result.status) {
                    sessionStorage.setItem('parcel_success_msg', result.msg || 'Parcel cancelled successfully.');
                    $('#cancelParcelModal').modal('hide');
                    location.reload();
                    return;
                }

                $button.html('<i class="las la-times"></i> Cancel Parcel');
                syncCancelParcelSubmitState();
                $error.text(result.msg || 'Unable to cancel this parcel.').removeClass('d-none');
            },
            error: function (xhr) {
                var result = null;
                try {
                    result = JSON.parse(xhr.responseText);
                } catch (e) {
                    result = null;
                }

                if (result && result.csrf_hash) {
                    updateCsrfHash(result.csrf_hash);
                }

                $button.html('<i class="las la-times"></i> Cancel Parcel');
                syncCancelParcelSubmitState();
                $error.text((result && result.msg) || 'Server error. Please try again.').removeClass('d-none');
            },
        });
    });

    /* ================================================================
       CONTROLLED PARCEL MOVE
       Loads eligible travellers from the server, then submits a confirmed
       reassignment. Validation failures remain in the modal.
    ================================================================ */
    var moveParcelContextRequest = null;

    function validateMoveParcel(showAll) {
        var bookingId = parseInt($('#move_booking_id').val(), 10) || 0;
        var hasTraveller = !!$('#move_target_traveller_id').val();
        var reason = $.trim($('#move_parcel_reason').val());
        var reasonValid = reason.length >= 5 && reason.length <= 500;
        var confirmed = $('#confirm_move_parcel').is(':checked');

        setParcelInlineError('#move_target_traveller_id', '#move_target_traveller_error', hasTraveller, 'Select a destination traveller.', showAll);
        setParcelInlineError('#move_parcel_reason', '#move_parcel_reason_error', reasonValid, 'Enter a move reason between 5 and 500 characters.', showAll);
        setParcelInlineError('#confirm_move_parcel', '#confirm_move_parcel_error', confirmed, 'Confirm that you want to move this parcel.', showAll);

        return bookingId > 0 && hasTraveller && reasonValid && confirmed;
    }

    function syncMoveParcelSubmitState() {
        $('#confirmMoveParcel').prop('disabled', !validateMoveParcel(false));
    }

    function showMoveParcelModal(bookingId, reference, successUrl) {
        $('#move_booking_id').val(bookingId);
        $('#moveParcelModal').data('success-url', successUrl || '');
        $('#move_parcel_reference').text(reference || ('#' + bookingId));
        $('#move_parcel_reason').val('');
        $('#confirm_move_parcel').prop('checked', false);
        $('#moveParcelModal').find('input, select, textarea').removeData('validation-touched').attr('aria-invalid', 'false');
        $('#moveParcelModal').find('.admin-parcel-field').removeClass('has-error');
        $('#moveParcelModal').find('.admin-form-field-error').addClass('d-none').text('');
        $('#move_parcel_error').addClass('d-none').text('');
        $('#move_parcel_context').html('<i class="las la-spinner la-spin"></i> Loading eligible travellers...');
        $('#move_target_traveller_id')
            .empty()
            .append($('<option>').val('').text('Loading eligible travellers...'))
            .prop('disabled', true);
        $('#confirmMoveParcel').prop('disabled', true).html('<i class="las la-exchange-alt"></i> Move Parcel');
        $('#moveParcelModal').modal('show');

        if (moveParcelContextRequest) {
            moveParcelContextRequest.abort();
        }

        moveParcelContextRequest = $.ajax({
            url: base_url + 'admin_bookings/move_parcel_context_ajax/' + bookingId,
            type: 'POST',
            data: { q2r_secure: getCsrfHash() },
            success: function (response) {
                var result = response;
                if (typeof response !== 'object') {
                    try {
                        result = JSON.parse(response);
                    } catch (e) {
                        result = { status: false, msg: 'Invalid server response.' };
                    }
                }

                updateCsrfHash(result.csrf_hash);
                if (!result.status || !result.context) {
                    $('#move_parcel_context').html('<i class="las la-exclamation-circle"></i> Move unavailable');
                    $('#move_parcel_error').text(result.msg || 'Unable to load eligible travellers.').removeClass('d-none');
                    return;
                }

                var context = result.context;
                var travellers = context.eligible_travellers || [];
                var $select = $('#move_target_traveller_id').empty();
                $('#move_parcel_context').text(
                    'Current traveller: ' + context.current_traveller +
                    ' | Route: ' + context.route +
                    ' | Parcel: ' + parseFloat(context.parcel_size || 0).toFixed(2) + ' KG'
                );

                if (!travellers.length) {
                    $select.append($('<option>').val('').text('No eligible travellers available')).prop('disabled', true);
                    $('#move_parcel_error')
                        .text('No approved traveller on this route currently has enough available space.')
                        .removeClass('d-none');
                    return;
                }

                $select.append($('<option>').val('').text('Select destination traveller'));
                $.each(travellers, function (_, traveller) {
                    var label = traveller.fullname +
                        ' — ' + (traveller.travel_date_label || traveller.travel_date) +
                        ' — ' + parseFloat(traveller.available_space || 0).toFixed(2) + ' KG available';
                    $select.append($('<option>').val(traveller.id).text(label));
                });
                $select.prop('disabled', false);
                syncMoveParcelSubmitState();
            },
            error: function (xhr, status) {
                if (status === 'abort') {
                    return;
                }

                var result = null;
                try {
                    result = JSON.parse(xhr.responseText);
                } catch (e) {
                    result = null;
                }
                if (result && result.csrf_hash) {
                    updateCsrfHash(result.csrf_hash);
                }
                $('#move_parcel_context').html('<i class="las la-exclamation-circle"></i> Move unavailable');
                $('#move_parcel_error').text((result && result.msg) || 'Unable to load eligible travellers.').removeClass('d-none');
            },
            complete: function () {
                moveParcelContextRequest = null;
            },
        });
    }

    $(document).on('click', '.open-move-parcel', function (event) {
        event.preventDefault();
        var $trigger = $(this);
        var bookingId = parseInt($trigger.data('booking-id'), 10) || 0;
        var reference = String($trigger.data('booking-reference') || ('#' + bookingId));
        var successUrl = String($trigger.data('success-url') || '');
        if (!bookingId) {
            return;
        }

        var $actionModal = $trigger.closest('.modal');
        if ($actionModal.length) {
            $actionModal.modal('hide');
            setTimeout(function () {
                showMoveParcelModal(bookingId, reference, successUrl);
            }, 200);
        } else {
            showMoveParcelModal(bookingId, reference, successUrl);
        }
    });

    $(document).on('input', '#move_parcel_reason', syncMoveParcelSubmitState);
    $(document).on('change', '#move_target_traveller_id, #confirm_move_parcel', function () {
        $(this).data('validation-touched', false);
        syncMoveParcelSubmitState();
    });
    $(document).on('blur', '#move_parcel_reason', function () {
        $(this).data('validation-touched', true);
        validateMoveParcel(false);
    });

    $(document).on('click', '#confirmMoveParcel', function () {
        var bookingId = parseInt($('#move_booking_id').val(), 10) || 0;
        var targetTravellerId = parseInt($('#move_target_traveller_id').val(), 10) || 0;
        var reason = $.trim($('#move_parcel_reason').val());
        var confirmed = $('#confirm_move_parcel').is(':checked');
        var $error = $('#move_parcel_error');

        $error.addClass('d-none').text('');
        if (!bookingId) {
            $error.text('Could not detect the selected booking. Close the modal and try again.').removeClass('d-none');
            return;
        }
        if (!validateMoveParcel(true)) {
            return;
        }

        var $button = $(this)
            .prop('disabled', true)
            .html('<i class="las la-spinner la-spin"></i> Moving...');

        $.ajax({
            url: base_url + 'admin_bookings/move_parcel_ajax',
            type: 'POST',
            data: {
                booking_id: bookingId,
                target_traveller_id: targetTravellerId,
                move_reason: reason,
                q2r_secure: getCsrfHash(),
            },
            success: function (response) {
                var result = response;
                if (typeof response !== 'object') {
                    try {
                        result = JSON.parse(response);
                    } catch (e) {
                        result = { status: false, msg: 'Invalid server response.' };
                    }
                }

                updateCsrfHash(result.csrf_hash);
                if (result.status) {
                    sessionStorage.setItem('parcel_success_msg', result.msg || 'Parcel moved successfully.');
                    $('#moveParcelModal').modal('hide');
                    var successUrl = String($('#moveParcelModal').data('success-url') || '');
                    if (successUrl) {
                        window.location.href = successUrl;
                    } else {
                        location.reload();
                    }
                    return;
                }

                $button.html('<i class="las la-exchange-alt"></i> Move Parcel');
                syncMoveParcelSubmitState();
                $error.text(result.msg || 'Unable to move this parcel.').removeClass('d-none');
            },
            error: function (xhr) {
                var result = null;
                try {
                    result = JSON.parse(xhr.responseText);
                } catch (e) {
                    result = null;
                }
                if (result && result.csrf_hash) {
                    updateCsrfHash(result.csrf_hash);
                }
                $button.html('<i class="las la-exchange-alt"></i> Move Parcel');
                syncMoveParcelSubmitState();
                $error.text((result && result.msg) || 'Server error. Please try again.').removeClass('d-none');
            },
        });
    });

    /////////////////////////////////////////////////////////
    // ARRIVAL COLLECTION ADDRESS
    var collectionAddressSaving = false;
    $('#travellerCollectionAddressModal').on('hide.bs.modal', function (event) {
        if (collectionAddressSaving) event.preventDefault();
    }).on('show.bs.modal', function () {
        $('#traveller_collection_address_form_error').addClass('d-none').text('');
    });
    $(document).on('submit', '#travellerCollectionAddressForm', function (event) {
        event.preventDefault();
        if (collectionAddressSaving || !window.AdminModalValidation.validate(this)) return;
        var $form = $(this);
        var data = $form.serializeArray();
        data.push({ name: 'q2r_secure', value: getCsrfHash() });
        collectionAddressSaving = true;
        var $button = $('#traveller_collection_address_submit');
        var $error = $('#traveller_collection_address_form_error').addClass('d-none').text('');
        $button.prop('disabled', true).html('<i class="las la-spinner la-spin"></i> Saving...');
        function showCollectionAddressError(result) {
            updateCsrfHash(result.csrf_hash);
            if (result.field_errors && result.field_errors.collection_address) {
                window.AdminModalValidation.setFieldError($('#traveller_collection_address'), result.field_errors.collection_address);
            } else {
                $error.text(result.msg || 'Unable to save the collection address. Please try again.').removeClass('d-none');
            }
        }
        $.ajax({
            url: base_url + 'shipping/update_collection_address_ajax/' + $form.data('traveller-id'),
            type: 'POST', data: data, timeout: 20000,
            success: function (response) {
                var result = parseJsonResponse(response) || {};
                updateCsrfHash(result.csrf_hash);
                if (result.status) {
                    sessionStorage.setItem('parcel_success_msg', result.msg || 'Collection address updated successfully.');
                    location.reload();
                    return;
                }
                showCollectionAddressError(result);
            },
            error: function (xhr) { showCollectionAddressError(parseJsonResponse(xhr.responseText) || {}); },
            complete: function () {
                collectionAddressSaving = false;
                $button.prop('disabled', false).html('<i class="las la-check"></i> Save Address');
            }
        });
    });

    // BAG SPACE MODALS: preview the original space after the change
    // All users: show the selfie and ID card side by side so staff can compare them.
    $(document).on('click', '[data-user-documents]', function () {
        var button = $(this);
        var modal = $('#userDocumentsModal');
        var fill = function (frame, url, label) {
            frame.empty();
            if (!url) {
                frame.append($('<span class="smb-doc-empty"></span>').text(label + ' not uploaded'));
                return;
            }
            var path = url.split('?')[0];
            var media = /\.pdf$/i.test(path)
                ? $('<iframe></iframe>').attr({ src: url, title: label })
                : $('<img>').attr({ src: url, alt: label });
            frame.append(media, $('<a class="smb-doc-open" target="_blank" rel="noopener"></a>').attr('href', url).html('<i class="las la-external-link-alt" aria-hidden="true"></i> Open in new tab'));
        };
        modal.find('.modal-title').text('Documents · ' + (button.data('name') || ''));
        fill(modal.find('[data-doc="selfie"]'), button.attr('data-selfie'), 'Selfie');
        fill(modal.find('[data-doc="id"]'), button.attr('data-id-card'), 'ID card');
        modal.modal('show');
    });

    // Itinerary drop zone: show the chosen file's name.
    $(document).on('change', '.smb-drop-input', function () {
        var file = this.files && this.files[0];
        $(this).closest('.smb-drop').find('[data-drop-name]').text(file ? file.name : 'Drag a file here or choose one');
    });
    $(document).on('dragenter dragover', '.smb-drop', function () { $(this).addClass('is-over'); });
    $(document).on('dragleave drop', '.smb-drop', function () { $(this).removeClass('is-over'); });
    $(document).on('click', '#remove_image', function () {
        $('.smb-drop [data-drop-name]').text('Drag a file here or choose one');
    });

    function updateBagResult(select) {
        var $select = $(select);
        var original = parseFloat($select.data('original')) || 0;
        var change = parseFloat($select.val()) || 0;
        var next = original + change * (parseInt($select.data('direction'), 10) || 1);
        $select.closest('.modal-body').find('[data-bag-result]').text((Math.round(Math.max(next, 0) * 10) / 10) + ' KG');
    }
    $(document).on('change', '.smb-bag-change', function () { updateBagResult(this); });
    $(document).on('show.bs.modal', '.smb-modal', function () {
        $(this).find('.smb-bag-change').each(function () { updateBagResult(this); });
    });

    // TRAVELLER PAYOUT CONFIRMATION
    var travellerPayoutContext = null;
    var travellerPayoutRequest = null;
    var travellerPayoutLoad = 0;
    var travellerPayoutSaving = false;

    function syncTravellerPayoutSubmit() {
        $('#traveller_payout_submit').prop('disabled', travellerPayoutSaving || !travellerPayoutContext || !travellerPayoutContext.eligible || !$('#traveller_payout_confirm_paid').is(':checked'));
    }

    function loadTravellerPayout(travellerId) {
        if (travellerPayoutSaving) return;
        var load = ++travellerPayoutLoad;
        if (travellerPayoutRequest) travellerPayoutRequest.abort();
        travellerPayoutContext = null;
        $('#traveller_payout_error').addClass('d-none').text('');
        $('#traveller_payout_name').empty();
        $('#travellerPayoutModal .modal-footer').hide();
        $('#traveller_payout_details').addClass('d-none');
        $('#traveller_payout_loading').removeClass('d-none');
        $('#traveller_payout_confirm_paid').prop('checked', false).prop('disabled', false);
        window.AdminModalValidation.clear($('#travellerPayoutForm'));
        syncTravellerPayoutSubmit();
        $('#travellerPayoutModal').modal('show');
        travellerPayoutRequest = $.ajax({
            url: base_url + 'shipping/payout_context_ajax/' + travellerId,
            type: 'POST', data: { q2r_secure: getCsrfHash() }, timeout: 20000,
            success: function (response) {
                if (load !== travellerPayoutLoad) return;
                var result = parseJsonResponse(response) || {};
                updateCsrfHash(result.csrf_hash);
                if (!result.status || !result.context) {
                    $('#traveller_payout_error').text(result.msg || 'Unable to load the payout details.').removeClass('d-none');
                    return;
                }
                travellerPayoutContext = result.context;
                $('#traveller_payout_name').text(result.context.traveller_name);
                var groups = result.context.currencies;
                var currencies = Object.keys(groups).filter(function (key) { return Number(groups[key].earned) > 0 || Number(groups[key].amount) > 0; });
                if (!currencies.length) currencies = Object.keys(groups);
                $('#traveller_payout_amounts [data-total]').each(function () {
                    var field = this.dataset.total;
                    $(this).empty();
                    currencies.forEach(function (currency) {
                        var value = groups[currency][field];
                        $('<b>').text((currency === 'GBP' ? '£' : 'CA$') + value).appendTo(this);
                    }, this);
                });
                $('#travellerPayoutModal .modal-footer').toggle(!!result.context.eligible);
                $('#traveller_payout_eligibility').text(result.context.eligibility_message || '');
                $('#traveller_payout_confirmation').toggle(!!result.context.eligible);
                $('#traveller_payout_confirm_paid').prop('disabled', !result.context.eligible);
                var $history = $('#traveller_payout_history_rows').empty();
                $.each(result.context.history || [], function (_, payout) {
                    var $row = $('<tr>');
                    $('<td>').text(payout.recorded_at).append($('<span class="smb-sub">').text(payout.time)).appendTo($row);
                    $('<td>').text((payout.currency === 'GBP' ? '£' : 'CA$') + payout.amount).appendTo($row);
                    $('<td>').append($('<span class="smb-pill">').addClass(payout.source === 'Opening balance' ? 'smb-pill-mute' : 'smb-pill-ok').text(payout.source)).appendTo($row);
                    $('<td>').text(payout.by).appendTo($row);
                    $row.appendTo($history);
                });
                $('#traveller_payout_history').toggleClass('d-none', !$history.children().length);
                $('#traveller_payout_details').removeClass('d-none');
                syncTravellerPayoutSubmit();
            },
            error: function (xhr, status) {
                if (status === 'abort' || load !== travellerPayoutLoad) return;
                var result = parseJsonResponse(xhr.responseText) || {};
                updateCsrfHash(result.csrf_hash);
                $('#traveller_payout_error').text(result.msg || 'Unable to load the payout details. Please try again.').removeClass('d-none');
            },
            complete: function () {
                if (load === travellerPayoutLoad) $('#traveller_payout_loading').addClass('d-none');
            }
        });
    }

    $(document).on('click', '.open-traveller-payout', function (event) {
        event.preventDefault();
        var id = parseInt($(this).data('traveller-id'), 10) || 0;
        if (!id || travellerPayoutSaving) return;
        var $options = $(this).closest('.modal');
        if ($options.length && $options.hasClass('in')) {
            $options.one('hidden.bs.modal', function () { loadTravellerPayout(id); }).modal('hide');
        } else loadTravellerPayout(id);
    });
    $(document).on('change', '#traveller_payout_confirm_paid', syncTravellerPayoutSubmit);
    $(document).on('submit', '#travellerPayoutForm', function (event) {
        event.preventDefault();
        if (travellerPayoutSaving || !travellerPayoutContext || !travellerPayoutContext.eligible) return;
        if (!window.AdminModalValidation.validate(this)) return;
        travellerPayoutSaving = true;
        syncTravellerPayoutSubmit();
        $('#traveller_payout_error').addClass('d-none').text('');
        $('#traveller_payout_confirm_paid').prop('disabled', true);
        $('#traveller_payout_submit').html('<i class="las la-spinner la-spin"></i> Saving...');
        $.ajax({
            url: base_url + 'shipping/mark_traveller_paid_ajax/' + travellerPayoutContext.traveller_id,
            type: 'POST', timeout: 20000,
            data: { confirm_paid: '1', request_key: travellerPayoutContext.request_key, snapshot_token: travellerPayoutContext.snapshot_token, q2r_secure: getCsrfHash() },
            success: function (response) {
                var result = parseJsonResponse(response) || {};
                updateCsrfHash(result.csrf_hash);
                if (result.status) {
                    sessionStorage.setItem('parcel_success_msg', result.msg || 'Traveller payout recorded.');
                    location.reload();
                    return;
                }
                $.each(result.field_errors || {}, function (field, message) {
                    if (field === 'confirm_paid') window.AdminModalValidation.setFieldError($('#traveller_payout_confirm_paid'), message);
                });
                $('#traveller_payout_error').text(result.msg || 'Unable to record the payout.').removeClass('d-none');
            },
            error: function (xhr) {
                var result = parseJsonResponse(xhr.responseText) || {};
                updateCsrfHash(result.csrf_hash);
                $('#traveller_payout_error').text(result.msg || 'Unable to confirm the result. Retry to check whether the payout was recorded.').removeClass('d-none');
            },
            complete: function () {
                travellerPayoutSaving = false;
                $('#traveller_payout_confirm_paid').prop('disabled', false);
                $('#traveller_payout_submit').html('<i class="las la-check"></i> Mark as Paid');
                syncTravellerPayoutSubmit();
            }
        });
    });
    $(document).on('hidden.bs.modal', '#travellerPayoutModal', function () {
        ++travellerPayoutLoad;
        if (travellerPayoutRequest) travellerPayoutRequest.abort();
    });

    // SHIPPING RECORDS
    // ------------------------------------------------------
    var shippingRecordsTable = null;
    var shippingSelectedContext = null;

    function parseJsonResponse(response) {
        if (typeof response === 'object') {
            return response;
        }

        try {
            return JSON.parse(response);
        } catch (e) {
            return null;
        }
    }

    function shippingShowDetails(showDetails, fromSearch) {
        $('#manageShippingModal').toggleClass('shipping-search-mode', !showDetails);
        $('#shipping_search_panel').toggleClass('d-none', showDetails);
        $('#shipping_details_panel, #shipping_details_footer').toggleClass('d-none', !showDetails);
        $('#shipping_back_btn').toggleClass('d-none', !fromSearch);
    }

    function shippingResetMessages() {
        $('#shipping_modal_error, #shipping_modal_success')
            .addClass('d-none')
            .text('');
        $('#manageShippingModal [id^="shipping_"]').each(function () {
            window.AdminModalValidation.clearFieldError(this);
        });
    }

    function shippingShowFieldErrors(errors) {
        $.each(errors || {}, function (field, message) {
            if (field === 'pickup_address') {
                $('#shipping_pickup_address').addClass('admin-form-modal__control--invalid').attr('aria-invalid', 'true');
                return;
            }
            window.AdminModalValidation.setFieldError($('#shipping_' + field), message);
        });
    }

    function shippingRenderSelectedContext(context) {
        shippingSelectedContext = context || null;
        if (!context) {
            $('#shipping_selected_context').html(
                '<div class="admin-shipping-context__tracking">No booking selected yet.</div>'
            );
            return;
        }

        $('#shipping_selected_context').html(
            '<div class="admin-shipping-context__tracking"><strong>Booking Reference:</strong> ' +
                $('<div>').text(context.tracking_id || '').html() +
                '</div>' +
                '<div class="admin-shipping-context__meta">' +
                '<span><strong>User:</strong> ' + $('<div>').text(context.user || '').html() + '</span>' +
                '<span><strong>Traveller:</strong> ' + $('<div>').text(context.traveller || '').html() + '</span>' +
                '</div>'
        );
    }

    function shippingStatusLabel(status) {
        return { 'Awaiting Collection': 'Awaiting collection', 'In Transit': 'Collected by courier' }[status] || status;
    }

    function shippingApplyContext(context) {
        $('#shipping_booking_id').val(context.booking_id || 0);
        $('#shipping_carrier_tracking_id').val(context.carrier_tracking_id || '');
        $('#shipping_pickup_address').val(context.pickup_address || '');
        $('#shipping_dropoff_address').val(context.dropoff_address || '');
        $('#shipping_pickup_country').val(context.pickup_country || '');
        $('#shipping_courier').val(context.courier || '');
        $('#shipping_staff_admin_id').val(context.staff_admin_id || '');
        // Status changes belong to Update status. Editing details preserves the current stage.
        var editing = $('#shipping_mode').val() === 'edit';
        var select = $('#shipping_status').empty().prop('disabled', editing);
        var options = editing ? [context.confirmed ? 'Delivered' : context.status] : context.status_next_options;
        $.each(options, function (_, status) {
            select.append($('<option>').val(status).text(shippingStatusLabel(status === 'Completed' ? 'In Transit' : status)));
        });
        shippingRenderSelectedContext(context);
        if (!context.pickup_address) {
            shippingShowFieldErrors({ pickup_address: "Enter the traveler's collection address." });
        }
    }

    function shippingOpenModal(mode, bookingId, fromSearch) {
        bookingId = parseInt(bookingId, 10) || 0;
        shippingResetMessages();
        $('#shipping_mode').val(mode);
        $('#shipping_booking_id').val(bookingId);
        $('#shipping_carrier_tracking_id, #shipping_tracking_note').val('');

        if (!bookingId) {
            $('#shipping_search_query').val('');
            shippingSearchMessage('Enter a booking or carrier tracking ID.');
            $('#shippingModalTitle').text('Add shipping · find the booking');
            shippingShowDetails(false, false);
            $('#manageShippingModal').modal('show');
            return;
        }

        var title = mode === 'edit' ? 'Edit shipping record' : 'Book shipping';
        var $selection = $('#shipping_search_query, .shipping-booking-reference').prop('disabled', true);

        $.ajax({
            url: base_url + 'shipping/shipping_context_ajax/' + bookingId,
            type: 'POST',
            data: { q2r_secure: getCsrfHash() },
        }).done(function (response) {
            var res = parseJsonResponse(response) || {};
            updateCsrfHash(res.csrf_hash);
            if (fromSearch && !$('#shipping_search_query').val()) return;
            if (!res.status || !res.context) {
                showContextError(res.msg);
                return;
            }

            shippingApplyContext(res.context);
            $('#shippingModalTitle').text(title);
            shippingShowDetails(true, fromSearch);
            $('#manageShippingModal').modal('show');
            $('#shipping_carrier_tracking_id').trigger('focus');
        }).fail(function (xhr) {
            var res = parseJsonResponse(xhr.responseText) || {};
            updateCsrfHash(res.csrf_hash);
            if (!fromSearch || $('#shipping_search_query').val()) showContextError(res.msg);
        }).always(function () {
            $selection.prop('disabled', false);
        });

        function showContextError(message) {
            if (!fromSearch) {
                $('#shippingModalTitle').text(title);
                shippingShowDetails(false, false);
                $('#shipping_search_panel').addClass('d-none');
            }
            $('#shipping_modal_error').text(message || 'Unable to load the booking context.').removeClass('d-none');
            $('#manageShippingModal').modal('show');
        }
    }

    function shippingReloadViews() {
        if (shippingRecordsTable) {
            shippingRecordsTable.ajax.reload(null, false);
        } else {
            location.reload();
        }
    }

    if ($('#shipping_records_table').length) {
        var shippingHeadings = $('#shipping_records_table thead th').map(function () { return $(this).text(); }).get();
        shippingRecordsTable = initializeDataTable(
            '#shipping_records_table',
            base_url + 'shipping/records_ajax',
            'Search shipping:',
            function (request) {
                request.shipping_status = $('#shipping_status_filter').val();
                request.shipping_country = $('#shipping_country_filter').val();
            },
            {
                card: true,
                title: 'Shipping',
                filters: '#shipping_records_table_filters',
                actions: '#shipping_records_table_actions',
                searchPlaceholder: 'Booking, courier or contact',
                noun: 'shipping records',
                pageLength: 25,
                order: [[8, 'desc']],
                columnDefs: [
                    { targets: 0, orderable: false, searchable: false },
                    { targets: '_all', createdCell: function (cell, _, row, rowIndex, columnIndex) {
                        cell.dataset.label = shippingHeadings[columnIndex];
                    } },
                ],
            }
        );

        $('#shipping_status_filter, #shipping_country_filter').on('change', function () {
            shippingRecordsTable.ajax.reload();
        });
    }

    function openDeliveryDialog(id, reference, note) {
        $('#delivery-note').val(note || '');
        $('#delivery-reference').text(reference);
        $('#delivery-form').attr('action', base_url + 'shipping/mark_delivered/' + id);
        document.getElementById('delivery-dialog').showModal();
    }

    $(document).on('click', '.open-not-received', function () {
        var button = $(this);
        var modal = $('#notReceivedModal');
        modal.find('[name=booking_id]').val(button.attr('data-booking-id'));
        modal.find('[data-reference]').text(button.attr('data-reference'));
        modal.find('[name=confirm]').prop('checked', false);
        button.closest('.modal').one('hidden.bs.modal', function () {
            modal.modal('show');
        }).modal('hide');
    });

    $(document).on('click', '.open-arrival-delivery', function () {
        var button = $(this);
        button.closest('.modal').one('hidden.bs.modal', function () {
            openDeliveryDialog(button.data('booking-id'), button.attr('data-reference'));
        }).modal('hide');
    });

    if (shippingRecordsTable || $('#delivery-form [name=arrival_id]').length) {
        $('#delivery-form').on('submit', function (event) {
            event.preventDefault();
            var form = this;
            var dialog = document.getElementById('delivery-dialog');
            var submit = form.querySelector('[type=submit]');
            if (submit.disabled || !form.elements.photo.files.length) return;
            var data = new FormData(form);
            var error = form.querySelector('[role=alert]');
            error.textContent = '';
            dialog.oncancel = function (e) { e.preventDefault(); };
            $(dialog).find('button, input[type=file]').prop('disabled', true);
            submit.textContent = 'Saving…';
            $.ajax({
                url: form.action,
                type: 'POST',
                data: data,
                processData: false,
                contentType: false,
                dataType: 'json',
                timeout: 60000
            }).done(function (res) {
                updateCsrfHash(res.csrf_hash);
                if (!res.status) {
                    error.textContent = res.msg || 'Unable to confirm delivery.';
                    return;
                }
                dialog.close();
                shippingReloadViews();
            }).fail(function () {
                error.textContent = 'Unable to verify delivery. Check the shipping status before trying again.';
            }).always(function () {
                dialog.oncancel = null;
                $(dialog).find('button, input[type=file]').prop('disabled', false);
                submit.textContent = 'Mark as delivered';
            });
        });
    }

    $(document).on('click', '.open-create-shipping', function () {
        shippingOpenModal('create', $(this).data('booking-id'));
    });

    $(document).on('click', '.open-edit-shipping', function () {
        shippingOpenModal('edit', $(this).data('booking-id'));
    });

    var shippingSearchTimer;
    var shippingSearchBusy = false;
    var shippingPendingQuery = '';

    function shippingSearchMessage(message) {
        var $cell = $('<td>', { colspan: 4, class: 'text-center text-muted' }).text(message);
        $('#shipping_search_results tbody').empty().append($('<tr>').append($cell));
    }

    function runShippingBookingSearch() {
        if (shippingSearchBusy || !shippingPendingQuery) return;

        var query = shippingPendingQuery;
        shippingPendingQuery = '';
        shippingSearchBusy = true;

        $.ajax({
            url: base_url + 'shipping/search_bookings_ajax',
            type: 'POST',
            data: { query: query, q2r_secure: getCsrfHash() },
        }).done(function (response) {
            var res = parseJsonResponse(response) || {};
            updateCsrfHash(res.csrf_hash);
            if (query !== $.trim($('#shipping_search_query').val())) return;
            if (!res.status) {
                shippingSearchMessage(res.msg || 'Search failed. Change the search term to try again.');
                return;
            }
            if (!res.results || !res.results.length) {
                shippingSearchMessage('No matching bookings found.');
                return;
            }

            var html = '';
            $.each(res.results, function (_, row) {
                var statusClass = {
                    'Awaiting collection': 'smb-pill-warn',
                    'Collected by courier': 'smb-pill-info',
                    'Delivered': 'smb-pill-ok',
                };
                var status = row.shipping_status || (row.shipping_exists ? 'Has shipping' : 'No shipping yet');
                var stateBadge = '<span class="smb-pill ' + (statusClass[status] || 'smb-pill-mute') + '">' +
                    $('<div>').text(status).html() + '</span>';
                var reference = $('<div>').text(row.tracking_id || '').html();
                var selection = '';
                if (!row.shipping_exists) {
                    selection = ' class="shipping-booking-option" data-booking-id="' + Number(row.booking_id) + '"';
                    reference = '<button type="button" class="shipping-booking-reference"><span class="sr-only">Book shipping for </span>' + reference + '</button>';
                }
                html += '<tr' + selection + '>' +
                    '<td class="smb-mono">' + reference + '</td>' +
                    '<td>' + $('<div>').text(row.user || '').html() + '</td>' +
                    '<td>' + $('<div>').text(row.traveller || '').html() + '</td>' +
                    '<td>' + stateBadge + '</td></tr>';
            });

            $('#shipping_search_results tbody').html(html);
        }).fail(function (xhr) {
            var res = parseJsonResponse(xhr.responseText) || {};
            updateCsrfHash(res.csrf_hash);
            if (query === $.trim($('#shipping_search_query').val())) {
                shippingSearchMessage(res.msg || 'Search failed. Change the search term to try again.');
            }
        }).always(function () {
            shippingSearchBusy = false;
            runShippingBookingSearch();
        });
    }

    $(document).on('input', '#shipping_search_query', function () {
        var query = $.trim(this.value);
        clearTimeout(shippingSearchTimer);
        shippingPendingQuery = '';
        shippingResetMessages();
        if (!query) {
            shippingSearchMessage('Enter a booking or carrier tracking ID.');
            return;
        }

        shippingSearchMessage('Searching bookings…');
        shippingSearchTimer = setTimeout(function () {
            shippingPendingQuery = query;
            runShippingBookingSearch();
        }, 300);
    });

    $(document).on('shown.bs.modal', '#manageShippingModal', function () {
        $(this).find('#shipping_search_panel:not(.d-none) #shipping_search_query, #shipping_details_panel:not(.d-none) #shipping_carrier_tracking_id').trigger('focus');
    });

    $(document).on('hide.bs.modal', '#manageShippingModal', function () {
        clearTimeout(shippingSearchTimer);
        shippingPendingQuery = '';
        $('#shipping_search_query').val('');
    });

    $(document).on('click', '#shipping_search_results .shipping-booking-option', function () {
        if ($('#shipping_search_query').prop('disabled')) return;
        shippingOpenModal('create', $(this).data('booking-id'), true);
    });

    $(document).on('click', '#shipping_back_btn', function () {
        shippingResetMessages();
        $('#shippingModalTitle').text('Add shipping · find the booking');
        shippingShowDetails(false, false);
        $('#shipping_search_query').trigger('focus');
    });

    $(document).on('click', '#shipping_submit_btn', function () {
        shippingResetMessages();
        var bookingId = parseInt($('#shipping_booking_id').val(), 10) || 0;
        var mode = $('#shipping_mode').val() || 'create';
        var payload = {
            booking_id: bookingId,
            carrier_tracking_id: $.trim($('#shipping_carrier_tracking_id').val()),
            pickup_address: $.trim($('#shipping_pickup_address').val()),
            dropoff_address: $.trim($('#shipping_dropoff_address').val()),
            pickup_country: $.trim($('#shipping_pickup_country').val()),
            courier: $('#shipping_courier').val(),
            staff_admin_id: $('#shipping_staff_admin_id').val(),
            status: $('#shipping_status').val(),
            tracking_note: $.trim($('#shipping_tracking_note').val()),
            q2r_secure: getCsrfHash(),
        };

        if (!bookingId) {
            $('#shipping_modal_error')
                .text('Select a booking before saving.')
                .removeClass('d-none');
            return;
        }
        var fieldErrors = {};
        $.each({
            carrier_tracking_id: 'Enter the carrier tracking ID.',
            pickup_address: "Enter the traveler's collection address.",
            dropoff_address: "Enter the receiver's drop-off address.",
            pickup_country: 'Enter the pickup country.',
            courier: 'Select a courier.',
            staff_admin_id: 'Select a staff member.',
            status: 'Select the next shipping status.',
        }, function (field, message) {
            if (!payload[field]) fieldErrors[field] = message;
        });
        if (Object.keys(fieldErrors).length) {
            shippingShowFieldErrors(fieldErrors);
            return;
        }

        var url =
            mode === 'edit'
                ? base_url + 'shipping/edit_shipping_ajax/' + bookingId
                : base_url + 'shipping/create_shipping_ajax';

        var $btn = $(this)
            .prop('disabled', true)
            .html('<i class="las la-spinner la-spin"></i> Saving...');

        shippingResetMessages();

        $.ajax({
            url: url,
            type: 'POST',
            data: payload,
            success: function (response) {
                var res = parseJsonResponse(response) || {};
                updateCsrfHash(res.csrf_hash);
                $btn.prop('disabled', false).html('<i class="las la-save"></i> Save Shipping');

                if (!res.status) {
                    shippingShowFieldErrors(res.field_errors);
                    $('#shipping_modal_error')
                        .text(res.msg || 'Unable to save shipping details.')
                        .removeClass('d-none');
                    return;
                }

                $('#shipping_modal_success')
                    .text(res.msg || 'Shipping saved successfully.')
                    .removeClass('d-none');

                setTimeout(function () {
                    $('#manageShippingModal').modal('hide');
                    shippingReloadViews();
                }, 400);
            },
            error: function (xhr) {
                var res = parseJsonResponse(xhr.responseText) || {};
                updateCsrfHash(res.csrf_hash);
                $btn.prop('disabled', false).html('<i class="las la-save"></i> Save Shipping');
                $('#shipping_modal_error')
                    .text(res.msg || 'Unable to save shipping details.')
                    .removeClass('d-none');
            },
        });
    });

    $('#shippingActions').on('show.bs.modal', function (event) {
        var trigger = $(event.relatedTarget);
        var id = Number(trigger.data('booking-id'));
        $(this).data('booking-id', id);
        var deliveryState = trigger.attr('data-delivery-state');
        $(this).find('[data-shipping-action="deliver"]').parent().toggleClass('d-none', deliveryState !== 'ready');
        $(this).find('[data-shipping-action="delete"], [data-shipping-action="update"]').parent().toggleClass('d-none', deliveryState === 'confirmed');
        $(this).find('.shipping-action-reference').text(trigger.attr('data-reference'));
        $(this).find('.shipping-action-view').attr('href', base_url + 'shipping/view_shipping/' + id);
    }).on('click', '[data-shipping-action]', function () {
        var menu = $('#shippingActions');
        var id = menu.data('booking-id');
        var action = $(this).data('shipping-action');
        menu.one('hidden.bs.modal', function () {
            if (action === 'edit') {
                shippingOpenModal('edit', id);
            } else if (action === 'update') {
                openShippingStatus(id);
            } else if (action === 'deliver') {
                openDeliveryDialog(id, menu.find('.shipping-action-reference').text());
            } else if (action === 'delete') {
                var dialog = $('#shippingListDelete');
                dialog.find('.shipping-delete-reference').text(menu.find('.shipping-action-reference').text());
                dialog.find('form').attr('action', base_url + 'shipping/delete_shipping/' + id);
                dialog.modal('show');
            }
        }).modal('hide');
    });

    $(document).on('click', '.open-status-shipping', function () {
        openShippingStatus(Number($(this).data('booking-id')));
    });

    function openShippingStatus(bookingId) {
        $('#shipping_status_booking_id').val(bookingId);
        $('#shipping_status_body').val('');
        $('#shipping_status_update').empty().append('<option value="">Loading...</option>').prop('disabled', true);
        $('#shipping_status_error').addClass('d-none').text('');
        $('#shipping_status_submit_btn').prop('disabled', true);
        $('#shippingStatusModal').modal('show');

        $.ajax({
            url: base_url + 'shipping/shipping_context_ajax/' + bookingId,
            type: 'POST',
            data: { q2r_secure: getCsrfHash() },
            success: function (response) {
                var res = parseJsonResponse(response) || {};
                updateCsrfHash(res.csrf_hash);
                if (!res.status || !res.context) {
                    $('#shipping_status_error').text(res.msg || 'Unable to load the current status.').removeClass('d-none');
                    return;
                }

                if (Number($('#shipping_status_booking_id').val()) !== bookingId) return;
                if (res.context.confirmed || !res.context.shipping_exists) {
                    $('#shipping_status_error').text('This shipment is no longer available for updates.').removeClass('d-none');
                    return;
                }
                var select = $('#shipping_status_update').empty().prop('disabled', false)
                    .data('reference', res.context.tracking_id)
                    .append($('<option>').val('').text('Select the next status'));
                $.each(res.context.status_next_options.concat('Delivered'), function (_, status) {
                    select.append($('<option>').val(status).text(shippingStatusLabel(status)));
                });
            },
            error: function (xhr) {
                var res = parseJsonResponse(xhr.responseText) || {};
                updateCsrfHash(res.csrf_hash);
                $('#shipping_status_error').text(res.msg || 'Unable to load the current status.').removeClass('d-none');
            },
        });
    }

    $(document).on('change', '#shipping_status_update', function () {
        var delivery = this.value === 'Delivered';
        $('#shipping_status_submit_btn').prop('disabled', !this.value || delivery);
        if (!delivery) return;
        var id = Number($('#shipping_status_booking_id').val());
        var reference = $(this).data('reference');
        var note = $('#shipping_status_body').val();
        $('#shippingStatusModal').one('hidden.bs.modal', function () {
            openDeliveryDialog(id, reference, note);
        }).modal('hide');
    });

    $(document).on('click', '#shipping_status_submit_btn', function () {
        var bookingId = parseInt($('#shipping_status_booking_id').val(), 10) || 0;
        var payload = {
            status: $('#shipping_status_update').val(),
            body: $.trim($('#shipping_status_body').val()),
            q2r_secure: getCsrfHash(),
        };

        if (!bookingId) {
            $('#shipping_status_error')
                .text('Invalid booking selected.')
                .removeClass('d-none');
            return;
        }

        var $btn = $(this)
            .prop('disabled', true)
            .html('<i class="las la-spinner la-spin"></i> Saving...');

        $.ajax({
            url: base_url + 'shipping/update_status_ajax/' + bookingId,
            type: 'POST',
            data: payload,
            success: function (response) {
                var res = parseJsonResponse(response) || {};
                updateCsrfHash(res.csrf_hash);
                $btn.prop('disabled', false).html('<i class="las la-sync"></i> Add Update');

                if (!res.status) {
                    $('#shipping_status_error')
                        .text(res.msg || 'Unable to add the shipping update.')
                        .removeClass('d-none');
                    return;
                }

                $('#shippingStatusModal').modal('hide');
                shippingReloadViews();
            },
            error: function (xhr) {
                var res = parseJsonResponse(xhr.responseText) || {};
                updateCsrfHash(res.csrf_hash);
                $btn.prop('disabled', false).html('<i class="las la-sync"></i> Add Update');
                $('#shipping_status_error')
                    .text(res.msg || 'Unable to add the shipping update.')
                    .removeClass('d-none');
            },
        });
    });









































});
