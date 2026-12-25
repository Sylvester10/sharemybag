jQuery(function ($) {
    'use strict';

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function departsIn(days) {
        var text = String(days || '').trim();
        return /^\d/.test(text) ? 'in ' + text.toLowerCase() : text;
    }

    var lockIcon = '<i class="ti ti-lock" aria-hidden="true"></i>';

    function buildTravellerAction(traveller) {
        if (Number(traveller.bag_locked) === 1) {
            return '<button type="button" class="sender-button sender-button-small" disabled>' + lockIcon + 'Locked</button>';
        }
        if (Number(traveller.available_space) <= 0) {
            return '<button type="button" class="sender-button sender-button-small" disabled>Full</button>';
        }

        var needsIdentity = ['United Kingdom', 'Canada'].includes(traveller.destination) &&
            [0, 1].includes(Number(traveller.is_verified));
        var needsProfile = Number(traveller.profile_completed) === 0 &&
            (needsIdentity || traveller.destination === 'Nigeria');
        if (needsIdentity || needsProfile) {
            var target = needsIdentity && Number(traveller.is_verified) === 1 ? '#verifyPending'
                : (needsProfile ? '#goToProfile' : '#verifyID');
            return '<button type="button" class="sender-button sender-button-small" data-bs-toggle="modal" data-bs-target="' + target + '">Book</button>';
        }

        var href = base_url + 'buy-bag-space/' + encodeURIComponent(traveller.hash);
        return '<a href="' + escapeHtml(href) + '" class="sender-button sender-button-small" data-traveller-book>Book</a>';
    }

    // Book opens the booking page: show it is loading and ignore repeat clicks on slow connections.
    $(document).on('click', 'a[data-traveller-book]', function (event) {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button === 1) return;
        var link = $(this);
        if (link.attr('aria-busy') === 'true') {
            event.preventDefault();
            return;
        }
        link.attr('aria-busy', 'true').addClass('is-loading')
            .prepend('<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>');
    });
    // Coming back with the browser's Back button restores the page from cache: reset the buttons.
    window.addEventListener('pageshow', function () {
        $('a[data-traveller-book][aria-busy="true"]').removeAttr('aria-busy').removeClass('is-loading')
            .find('.spinner-border').remove();
    });

    function buildTravellerCard(traveller) {
        var from = [traveller.area, traveller.current_state].filter(Boolean).join(', ');
        var to = [traveller.destination_area, traveller.arrival_state].filter(Boolean).join(', ');
        var airports = [traveller.departure_state, traveller.arrival_airport].filter(Boolean).join(' → ');
        var locked = Number(traveller.bag_locked) === 1;
        var full = Number(traveller.available_space) <= 0;
        var space = locked ? lockIcon + '<strong>Bag locked</strong>'
            : (full ? '<strong>Full</strong>' : '<strong>' + escapeHtml(traveller.available_space) + ' KG</strong> <small>available</small>');
        return `
            <article class="sender-card sender-result${locked ? ' sender-result-unavailable sender-result-locked' : (full ? ' sender-result-unavailable' : '')}">
                <header class="sender-result-header">
                    <strong class="sender-result-date"><i class="ti ti-calendar" aria-hidden="true"></i>${escapeHtml(traveller.travel_date)}</strong>
                    <small class="${traveller.closes_today ? 'sender-closes-today' : ''}">${escapeHtml(traveller.closes_today ? 'Closes today' : departsIn(traveller.days_remaining))}</small>
                </header>
                <div class="sender-result-route">
                    <h3>${escapeHtml(from || 'Origin')} <span class="sender-result-to">to</span> ${escapeHtml(to || traveller.destination)}</h3>
                    ${traveller.in_person_only ? '<span class="smb-dropoff-badge">Drop off in person only</span>' : ''}
                    ${airports ? '<p>' + escapeHtml(airports) + '</p>' : ''}
                    ${traveller.flight_type ? '<p class="sender-result-flight"><i class="ti ti-plane" aria-hidden="true"></i>' + escapeHtml(traveller.flight_type) + '</p>' : ''}
                    ${traveller.arrival_time ? '<p class="sender-result-flight"><i class="ti ti-clock" aria-hidden="true"></i>Est. arrival ' + escapeHtml(traveller.arrival_time) + '</p>' : ''}
                </div>
                <footer class="sender-result-footer">
                    <span class="sender-result-space">${space}</span>
                    ${buildTravellerAction(traveller)}
                </footer>
            </article>`;
    }

    var flags = {'United Kingdom': 'gb', 'Nigeria': 'ng', 'Canada': 'ca'};
    function updateRouteOptionAvailability() {
        ['select_location', 'select_destination'].forEach(function (id) {
            var select = document.getElementById(id);
            var opposite = document.getElementById(id === 'select_location' ? 'select_destination' : 'select_location');
            if (!select || !opposite) return;
            var oppositeValue = opposite.value;
            $(select).find('option').each(function () {
                var shouldExclude = Boolean(oppositeValue) && this.value === oppositeValue;
                $(this).prop('disabled', shouldExclude).prop('hidden', shouldExclude);
            });

            var flag = flags[select.value];
            var flagNode = document.querySelector('[data-route-flag="' + id + '"]');
            if (!flagNode) return;
            flagNode.className = flag ? 'cf-16 cf-' + flag : 'cf-16';
            flagNode.hidden = !flag;
        });
    }

    function showDestinationLandmark() {
        var banner = document.querySelector('.sender-search');
        var to = document.getElementById('select_destination');
        if (banner && to) banner.setAttribute('data-destination', to.value);
    }

    function resetSearchResults() {
        $('.search-results-card, #sender-search-error').addClass('d-none');
        $('#sender-search-status').text('');
        $('[data-search-recent]').removeClass('d-none');
    }

    // Recent routes fill the form and search in place: no page load.
    $(document).on('click', '[data-route-from][data-route-to]', function (e) {
        var from = document.getElementById('select_location');
        var to = document.getElementById('select_destination');
        if (!from || !to || !document.getElementById('search_form')) return;
        e.preventDefault();
        from.value = this.getAttribute('data-route-from');
        to.value = this.getAttribute('data-route-to');
        updateRouteOptionAvailability();
        showDestinationLandmark();
        $('#search_form').trigger('submit');
    });

    $('#select_location, #select_destination').on('change', function () {
        updateRouteOptionAvailability();
        showDestinationLandmark();
        resetSearchResults();
    });

    $('[data-swap-route]').on('click', function () {
        var from = document.getElementById('select_location');
        var to = document.getElementById('select_destination');
        var previousOrigin = from.value;
        from.value = to.value;
        to.value = previousOrigin;
        updateRouteOptionAvailability();
        showDestinationLandmark();
        resetSearchResults();
    });

    updateRouteOptionAvailability();

    $('#search_form').submit(function (e) {
        e.preventDefault();
        var form = $(this);
        var location = $('#select_location').val();
        var destination = $('#select_destination').val();
        var submitButton = form.find('.traveller-search-submit');
        var errorMessage = $('#sender-search-error');
        var routeControls = form.find('select, [data-swap-route]');
        if (submitButton.prop('disabled')) return;

        if (!location || !destination || location === destination) {
            errorMessage.text('Select two different route locations.').removeClass('d-none');
            return;
        }

        var payload = form.serialize();
        $('[data-search-stage]').removeClass('d-none');
        $('#search-spinner').removeClass('d-none');
        $('.search-results-card, [data-search-recent], #sender-search-error').addClass('d-none');
        $('#search-results').attr('aria-busy', 'true').html('');
        $('#sender-search-status').text('');
        submitButton.prop('disabled', true);
        routeControls.prop('disabled', true);

        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: payload,
            dataType: 'json',
            success: function (response) {
                if (response.csrf_hash && typeof updateGlobalCsrfHash === 'function') {
                    updateGlobalCsrfHash(response.csrf_hash);
                }

                var travellers = Array.isArray(response.travellers) ? response.travellers : [];
                var html;
                var hasResults = response.status && travellers.length > 0;
                var resultLabel = travellers.length + (travellers.length === 1 ? ' traveller' : ' travellers');
                if (hasResults) {
                    html = `<header class="sender-section-heading sender-results-heading">
                        <h2>${resultLabel}</h2>
                    </header><div class="sender-search-grid">${travellers.map(buildTravellerCard).join('')}</div>`;
                } else {
                    html = $('#sender-search-empty').html();
                }

                $('#search-results').html(html);
                $('.search-results-card').removeClass('d-none');
                $('#sender-search-status').text(hasResults ? resultLabel + ' found' : 'No travellers on this route yet');
            },
            error: function (xhr) {
                var fallback = 'We could not complete your search. Please try again.';
                var message = typeof getAjaxErrorMessage === 'function' ? getAjaxErrorMessage(xhr, fallback).message : fallback;
                toastr.error(message, 'Search failed');
                $('[data-search-recent]').removeClass('d-none');
            },
            complete: function () {
                $('#search-spinner').addClass('d-none');
                $('#search-results').attr('aria-busy', 'false');
                routeControls.prop('disabled', false);
                submitButton.prop('disabled', false);
            },
        });
    });

    var prefilled = document.querySelector('#search_form[data-search-prefilled="true"]');
    if (prefilled) prefilled.requestSubmit();
});
