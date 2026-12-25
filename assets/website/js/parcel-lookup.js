(() => {
    const form = document.getElementById('parcel-lookup');
    const reference = form.elements.reference;
    const button = form.querySelector('button[type=submit]');
    const result = document.getElementById('tracking-result');

    reference.addEventListener('input', () => result.replaceChildren());
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (button.disabled) return;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 20000);
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.setAttribute('aria-label', 'Tracking parcel');
        reference.readOnly = true;
        result.setAttribute('aria-busy', 'true');
        result.replaceChildren();
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json'},
                signal: controller.signal
            });
            if (!response.ok && response.status !== 429) throw new Error('Lookup failed');
            const data = await response.json();
            if (typeof data.html !== 'string') throw new Error('Invalid response');
            if (form.elements[data.token]) form.elements[data.token].value = data.csrf;
            result.innerHTML = data.html;
        } catch {
            const message = document.createElement('section');
            message.className = 'smb-public-card';
            message.textContent = 'We couldn’t check your parcel. Check your connection and try again.';
            result.append(message);
        } finally {
            clearTimeout(timeout);
            button.disabled = false;
            button.removeAttribute('aria-busy');
            button.removeAttribute('aria-label');
            reference.readOnly = false;
            result.removeAttribute('aria-busy');
        }
    });
})();
