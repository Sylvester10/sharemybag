// Bookings: tabs and search filter the server-rendered rows, ten to a page; one dialog shows a row's details.
document.addEventListener('DOMContentLoaded', function () {
    'use strict';
    const root = document.querySelector('[data-bookings]');
    const dialog = document.getElementById('bk-detail');
    if (!root || !dialog) return;
    const rows = Array.from(root.querySelectorAll('[data-history-row]'));
    const tabs = Array.from(root.querySelectorAll('[data-bookings-tab]'));
    const search = root.querySelector('[data-bookings-search]');
    const none = root.querySelector('[data-bookings-none]');
    const pager = root.querySelector('[data-bookings-pager]');
    const prev = root.querySelector('[data-bookings-prev]');
    const next = root.querySelector('[data-bookings-next]');
    const pageLabel = root.querySelector('[data-bookings-page]');
    const perPage = 10;
    let filter = root.dataset.filter || 'all';
    let page = 0;
    let opener = null;

    function matches() {
        const query = (search.value || '').trim().toLowerCase();
        return rows.filter(function (row) {
            return (filter === 'all' || row.dataset.group === filter)
                && (!query || row.dataset.search.indexOf(query) !== -1);
        });
    }

    function render() {
        const query = (search.value || '').trim().toLowerCase();
        const matched = matches();
        const shown = matched.length;
        const pages = Math.max(1, Math.ceil(shown / perPage));
        page = Math.min(Math.max(page, 0), pages - 1);
        const onPage = matched.slice(page * perPage, (page + 1) * perPage);
        rows.forEach(function (row) { row.hidden = onPage.indexOf(row) === -1; });
        if (pager) {
            pager.hidden = pages < 2;
            pageLabel.textContent = (page * perPage + 1) + '–' + (page * perPage + onPage.length) + ' of ' + shown;
            prev.disabled = page === 0;
            next.disabled = page >= pages - 1;
        }
        tabs.forEach(function (tab) {
            if (tab.dataset.bookingsTab === filter) tab.setAttribute('aria-current', 'true');
            else tab.removeAttribute('aria-current');
        });
        none.hidden = shown > 0;
        none.querySelector('[data-bookings-none-text]').textContent = query
            ? 'No bookings match “' + search.value.trim() + '”.'
            : (filter === 'active' ? 'No active bookings.' : 'No past bookings yet.');
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function (event) {
            event.preventDefault();
            filter = tab.dataset.bookingsTab;
            page = 0;
            history.replaceState(null, '', tab.href);
            render();
        });
    });
    search.addEventListener('input', function () {
        page = 0;
        render();
    });
    function turn(step) {
        page += step;
        render();
        root.querySelector('.bk-list').scrollIntoView({block: 'start', behavior: 'smooth'});
    }
    if (prev) prev.addEventListener('click', function () { turn(-1); });
    if (next) next.addEventListener('click', function () { turn(1); });

    function open(row) {
        opener = document.activeElement;
        dialog.replaceChildren(row.querySelector('[data-bookings-detail]').content.cloneNode(true));
        dialog.showModal();
        dialog.querySelector('[data-bookings-close]').focus();
    }
    function close() {
        if (!dialog.open) return;
        dialog.setAttribute('data-closing', '');
        const finish = function () {
            dialog.removeAttribute('data-closing');
            dialog.close();
        };
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) finish();
        else window.setTimeout(finish, 200);
    }

    root.addEventListener('click', function (event) {
        const row = event.target.closest('[data-history-row]');
        if (!row || event.target.closest('a, [data-booking-recovery], input')) return;
        open(row);
    });
    dialog.addEventListener('click', function (event) {
        if (event.target === dialog || event.target.closest('[data-bookings-close]')) close();
    });
    dialog.addEventListener('cancel', function (event) {
        event.preventDefault();
        close();
    });
    dialog.addEventListener('close', function () {
        dialog.replaceChildren();
        if (opener && document.contains(opener)) opener.focus();
        if (new URLSearchParams(location.search).has('booking')) {
            history.replaceState(null, '', location.pathname + '?filter=' + filter);
        }
    });

    const initial = rows.find(function (row) { return row.dataset.bookingId === root.dataset.open; });
    if (initial) {
        page = Math.max(0, Math.floor(matches().indexOf(initial) / perPage));
    }
    if (rows.length) render();
    if (initial) {
        initial.scrollIntoView({block: 'nearest'});
        open(initial);
    }
});
