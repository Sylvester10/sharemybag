jQuery(function ($) {
    'use strict';
    const root = document.querySelector('[data-book-layout]');
    const form = document.getElementById('booking_form');
    if (!root || !form?.querySelector('.steps')) return;
    const steps = ['Parcel', 'Pickup', 'Delivery', 'Pay'];
    const header = document.querySelector('.book-top');
    const summary = document.getElementById('booking-summary');
    const sheet = document.getElementById('booking-summary-sheet');
    const slot = summary.parentElement;
    const mobile = window.matchMedia('(max-width: 900px)');
    const advance = root.querySelectorAll('[data-book-advance]');
    const protection = form.querySelector('#insuranceBox');
    const summaryTrigger = document.getElementById('sign-in');
    let current = -1;
    let previous = 0;
    let restoring = true;
    let totals = null;
    form.addEventListener('submit', (event) => event.preventDefault());

    root.querySelectorAll('[data-book-dropoff]').forEach((target) => {
        target.append(document.getElementById('book-dropoff-copy').content.cloneNode(true));
    });

    function renderSummary() {
        if (!totals) return;
        const finalStep = current === 3;
        const items = [...form.querySelectorAll('.select_item')];
        const summaryItems = root.querySelector('[data-book-item-lines]');
        const showItemRows = current > 0 && items.length > 0;
        summaryItems.hidden = !showItemRows;
        if (showItemRows) {
            summaryItems.replaceChildren(...items.map((item, index) => {
                const row = document.createElement('div');
                const name = document.createElement('dt');
                const size = document.createElement('dd');
                const remove = document.createElement('button');
                name.textContent = item.getAttribute('itemName') + ' · ' + item.getAttribute('category');
                size.textContent = item.querySelector('.size').textContent;
                remove.type = 'button';
                remove.className = 'book-summary-remove';
                remove.dataset.bookRemove = String(index);
                remove.setAttribute('aria-label', 'Remove ' + item.getAttribute('itemName'));
                remove.innerHTML = '<i class="ti ti-trash" aria-hidden="true"></i>';
                size.append(remove);
                row.append(name, size);
                return row;
            }));
        }
        const itemNames = items.map((item) => item.getAttribute('itemName')).join(', ');
        const quantity = totals.selectedSpace;
        const pricing = document.getElementById('holdThisInfo');
        const currency = pricing.getAttribute('symbol');
        const total = document.getElementById('total-price').textContent;
        const paymentDisplay = document.getElementById('totalAmountDisplay');
        const charge = totals.paymentMethod === 'paystack' && paymentDisplay.textContent.includes('₦')
            ? paymentDisplay.textContent.match(/₦[^)]+/)[0] : total;
        const waiting = form.dataset.bookingSubmitting === '1';

        const capacity = root.querySelector('[data-book-item-capacity]');
        capacity.replaceChildren(Object.assign(document.createElement('strong'), {textContent: quantity + ' KG'}),
            document.createTextNode(' of ' + totals.initialAvailableSpace + ' KG'));
        root.querySelector('[data-book-capacity-fill]').style.width =
            Math.min(100, totals.initialAvailableSpace ? quantity / totals.initialAvailableSpace * 100 : 0) + '%';
        root.querySelector('[data-book-items-empty]').hidden = items.length > 0;
        root.querySelector('[data-book-summary-weight]').textContent = '· ' + quantity + ' KG';
        root.querySelector('[data-book-space-price]').textContent = currency + totals.selectedPrice.toFixed(2);
        root.querySelector('[data-book-summary-items]').textContent = itemNames;
        root.querySelector('[data-book-mobile-total]').textContent = finalStep ? charge : total;
        root.querySelector('[data-book-details]').hidden = current < 2 || !itemNames;
        root.querySelector('[data-book-items-caption]').hidden = true;
        root.querySelector('[data-book-pickup]').hidden = current < 2;
        root.querySelector('[data-book-receiver]').hidden = !finalStep;
        root.querySelector('[data-book-edit]').hidden = current <= 0 || finalStep;
        root.querySelector('.insurance').hidden = !totals.insurance;
        root.querySelector('.special_charge').hidden = !totals.specialCharge;
        root.querySelector('.royal_mail').hidden = !totals.royalMail;
        root.querySelector('[data-book-vat-copy]').hidden = Number(pricing.getAttribute('vat_rate')) === 0;
        root.querySelector('.book-desktop-warning').hidden = !finalStep;
        paymentDisplay.hidden = !finalStep || charge === total;
        document.getElementById('agentNameValue').textContent = document.getElementById('agentName').value;
        document.getElementById('receiverNameValue').textContent = document.getElementById('receiverName').value;

        advance.forEach((button) => {
            button.disabled = waiting || form.querySelector('#add-me').getAttribute('aria-busy') === 'true';
            button.toggleAttribute('data-book-loading', waiting);
            button.querySelector('i').hidden = waiting || !finalStep;
            button.querySelector('span').textContent = waiting
                ? 'Opening ' + (totals.paymentMethod === 'stripe' ? 'Stripe' : 'Paystack') + '…'
                : (finalStep ? 'Pay ' + charge : 'Continue');
        });

        root.querySelectorAll('[data-book-plan-price]').forEach((price) => {
            price.textContent = currency + (price.dataset.bookPlanPrice || '0');
        });
        root.querySelectorAll('[data-book-plan-coverage]').forEach((amount) => {
            amount.textContent = currency + amount.dataset.bookPlanCoverage;
        });
    }

    function renderStep() {
        const active = $(form).steps('getCurrentIndex');
        if (active === current) return;
        const alreadyOpen = current !== -1;
        current = active;
        header.querySelector('[data-book-step-label]').textContent = steps[active];
        header.querySelector('[data-book-step-count]').textContent = (active + 1) + '/' + steps.length;
        header.querySelector('progress').value = active + 1;
        header.style.setProperty('--book-progress', (active + 1) / steps.length);
        header.querySelector('[data-book-close]').hidden = active !== 0;
        root.querySelector('[data-book-restrictions]').hidden = active !== 0;
        header.querySelector('[data-book-mobile-back]').hidden = active === 0;
        header.querySelectorAll('[data-book-step]').forEach((button, index) => {
            button.disabled = index >= active;
            button.toggleAttribute('data-book-complete', index < active);
            if (index === active) button.setAttribute('aria-current', 'step');
            else button.removeAttribute('aria-current');
        });
        renderSummary();
        if (alreadyOpen) {
            const body = form.querySelector('.body.current');
            body.classList.remove('book-step-forward', 'book-step-back');
            void body.offsetWidth;
            body.classList.add(active > previous ? 'book-step-forward' : 'book-step-back');
            body.querySelector('h1')?.focus({preventScroll: true});
            window.scrollTo({top: 0, behavior: 'smooth'});
        }
        previous = active;
    }

    function goBack(target) {
        for (let index = current; index > target; index--) $(form).steps('previous');
    }

    header.addEventListener('click', (event) => {
        if (form.dataset.bookingSubmitting === '1') return;
        const step = event.target.closest('[data-book-step]');
        if (step) goBack(Number(step.dataset.bookStep));
        if (event.target.closest('[data-book-mobile-back]')) goBack(current - 1);
    });

    root.addEventListener('click', (event) => {
        if (event.target.closest('[data-book-advance]')) {
            if (form.dataset.bookingSubmitting === '1' || form.querySelector('#add-me').getAttribute('aria-busy') === 'true') return;
            closeSheet();
            if (current === 3) {
                $(form).find('.actions a[href="#finish"]').trigger('click');
            } else {
                const before = current;
                $(form).steps('next');
                if ($(form).steps('getCurrentIndex') === before) {
                    const invalid = form.querySelector('.body.current [aria-invalid="true"], .body.current .error:not(label)');
                    invalid?.scrollIntoView({behavior: 'smooth', block: 'center'});
                    invalid?.focus({preventScroll: true});
                }
            }
        }
        if (form.dataset.bookingSubmitting === '1') return;
        const remove = event.target.closest('[data-book-remove]');
        if (remove) {
            const item = form.querySelectorAll('.select_item')[Number(remove.dataset.bookRemove)];
            item?.querySelector('.delete')?.click();
            if (!form.querySelector('.select_item')) {
                closeSheet();
                goBack(0);
            }
            return;
        }        if (event.target.closest('[data-book-edit]')) {
            closeSheet();
            goBack(0);
        }
        if (event.target.closest('#sign-in') && mobile.matches) {
            sheet.append(summary);
            sheet.showModal();
            summaryTrigger.setAttribute('aria-expanded', 'true');
        }
        if (event.target === sheet || event.target.closest('[data-book-sheet-close]')) closeSheet();
    });
    sheet.addEventListener('cancel', (event) => {
        event.preventDefault();
        closeSheet();
    });

    // The summary sheet slides up on open and back down before it closes.
    function closeSheet() {
        if (!sheet.open || sheet.classList.contains('is-closing')) return;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return sheet.close();
        sheet.classList.add('is-closing');
        sheet.addEventListener('animationend', () => {
            sheet.classList.remove('is-closing');
            sheet.close();
        }, {once: true});
    }
    sheet.addEventListener('close', () => {
        slot.append(summary);
        summaryTrigger.setAttribute('aria-expanded', 'false');
        if (mobile.matches && (document.activeElement === document.body || document.activeElement === summaryTrigger)) {
            summaryTrigger.focus();
        }
    });
    mobile.addEventListener('change', () => { if (!mobile.matches && sheet.open) sheet.close(); });

    function syncProtectionCards() {
        const choice = Array.from(form.querySelectorAll('[name="book_protection_ui"]')).find((input) => input.value === protection.value);
        if (!choice) return;
        choice.checked = true;
        const notice = document.getElementById('parcel-guarantee-notice');
        if (choice.value) {
            choice.closest('label').after(notice);
            notice.classList.remove('book-reveal');
            void notice.offsetWidth;
            notice.classList.add('book-reveal');
        }
    }
    form.addEventListener('change', (event) => {
        if (event.target.name !== 'book_protection_ui') return;
        protection.value = event.target.value;
        $(protection).trigger('change');
    });
    $(protection).on('change', syncProtectionCards);
    $(form).on('booking:totals', (event, pricing) => {
        totals = pricing;
        renderSummary();
    });
    $(form).on('input change', 'input, select', renderSummary);
    // Add item stays off until item, category and weight are filled, and while the bag is full.
    const addButton = form.querySelector('#add-me');
    function syncAddButton() {
        if (addButton.getAttribute('aria-busy') === 'true') return;
        const filled = ['item-name', 'select1', 'select2'].every((id) => document.getElementById(id).value.trim() !== '');
        const full = totals && totals.initialAvailableSpace > 0 && totals.selectedSpace >= totals.initialAvailableSpace;
        const off = !filled || Boolean(full);
        if (addButton.disabled !== off) addButton.disabled = off;
        addButton.title = full ? 'The bag is full' : '';
    }
    new MutationObserver(() => { syncAddButton(); renderSummary(); })
        .observe(addButton, {attributes: true, attributeFilter: ['aria-busy', 'disabled']});
    $(form).on('input change', '#item-name, #select1, #select2', syncAddButton);
    $(form).on('booking:totals', syncAddButton);

    // Desktop: the summary starts level with the first block under the step heading.
    const desktop = window.matchMedia('(min-width: 901px)');
    function alignSummary() {
        const body = form.querySelector('.body.current');
        const target = body && [...body.children].find((child) => !child.matches('h1, .book-pickup-note') && child.offsetParent);
        slot.style.marginTop = desktop.matches && target
            ? Math.max(0, target.getBoundingClientRect().top - form.getBoundingClientRect().top) + 'px' : '';
    }
    $(form).on('booking:step', () => requestAnimationFrame(alignSummary));
    window.addEventListener('resize', alignSummary);
    $(form).on('booking:step', renderStep);
    new MutationObserver(renderSummary).observe(form, {attributes: true, attributeFilter: ['data-booking-submitting']});

    // Category notes (fish/meat, medication) and the rounding note slide open.
    ['category-advisory', 'weight-rounding-notice'].forEach((id) => {
        const note = document.getElementById(id);
        if (!note) return;
        let shown = '';
        const reveal = () => {
            const state = note.classList.contains('d-none') ? '' : note.textContent.trim();
            if (state === shown) return;
            shown = state;
            if (!state) return;
            note.classList.remove('book-reveal');
            void note.offsetWidth;
            note.classList.add('book-reveal');
        };
        new MutationObserver(reveal).observe(note, {childList: true, characterData: true, subtree: true, attributes: true, attributeFilter: ['class']});
    });

    // Each new item slides down into "Your items".
    new MutationObserver((records) => records.forEach((record) => record.addedNodes.forEach((node) => {
        if (node.nodeType !== 1 || !node.classList.contains('select_item') || restoring) return;
        node.classList.add('book-item-added');
        node.addEventListener('animationend', () => node.classList.remove('book-item-added'), {once: true});
    }))).observe(form.querySelector('#item-list'), {childList: true});

    // "What you can't send" opens and closes with a slide.
    form.querySelectorAll('[data-book-accordion]').forEach((details) => {
        const body = details.querySelector('.book-accordion-body');
        details.querySelector('summary').addEventListener('click', (event) => {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            event.preventDefault();
            const opening = !details.open;
            if (opening) details.open = true;
            const height = body.scrollHeight;
            const animation = body.animate(
                [{height: opening ? '0px' : height + 'px', opacity: opening ? 0 : 1},
                    {height: opening ? height + 'px' : '0px', opacity: opening ? 1 : 0}],
                {duration: 220, easing: 'cubic-bezier(.22, 1, .36, 1)'});
            animation.onfinish = () => { if (!opening) details.open = false; };
        });
    });

    // Warn before leaving once the booking has progress.
    const leave = document.getElementById('book-leave');
    let touched = false;
    let leaving = false;
    form.addEventListener('input', () => { touched = true; });
    const hasProgress = () => form.dataset.bookingSubmitting !== '1' && form.dataset.bookingRedirecting !== '1'
        && (touched || current > 0 || form.querySelector('.select_item') !== null);
    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link || leaving || link.closest('#book-leave, .book-layout form') || link.target === '_blank') return;
        if (link.getAttribute('href').startsWith('#') || event.metaKey || event.ctrlKey || !hasProgress()) return;
        event.preventDefault();
        leave.querySelector('[data-book-leave-go]').href = link.href;
        leave.showModal();
    });
    leave.addEventListener('click', (event) => {
        if (event.target === leave || event.target.closest('[data-book-leave-stay]')) leave.close();
        if (event.target.closest('[data-book-leave-go]')) leaving = true;
    });
    window.addEventListener('beforeunload', (event) => {
        if (leaving || !hasProgress()) return;
        event.preventDefault();
        event.returnValue = '';
    });

    syncProtectionCards();
    renderStep();
    syncAddButton();
    alignSummary();
    restoring = false;
    updateBooking();
});
