(() => {
    const dialog = document.querySelector('#delivery-dialog');
    const form = dialog.querySelector('form');
    const file = form.elements.photo;
    const preview = form.querySelector('#delivery-preview');
    const label = form.querySelector('.delivery-file span');
    const submit = form.querySelector('[type=submit]');
    const error = form.querySelector('[role=alert]');
    let url;

    function reset(message = '') {
        if (url) URL.revokeObjectURL(url);
        url = null;
        file.value = '';
        preview.hidden = true;
        preview.querySelector('img').removeAttribute('src');
        error.textContent = message;
        submit.disabled = true;
        label.textContent = '＋ Choose delivery photo';
    }

    const opener = document.querySelector('#open-delivery');
    if (opener) opener.onclick = () => dialog.showModal();
    dialog.querySelectorAll('[data-close]').forEach(button => button.onclick = () => dialog.close());
    dialog.onclose = () => {
        form.elements.body.value = '';
        reset();
    };
    form.querySelector('#remove-delivery').onclick = () => reset();
    file.onchange = async () => {
        const photo = file.files[0];
        if (!photo) return reset();
        if (!['image/jpeg', 'image/png'].includes(photo.type) || photo.size > 5242880) {
            return reset('Choose a JPG or PNG up to 5 MB.');
        }
        if (url) URL.revokeObjectURL(url);
        submit.disabled = true;
        preview.hidden = true;
        error.textContent = '';
        const image = new Image();
        url = URL.createObjectURL(photo);
        image.src = url;
        try {
            await image.decode();
        } catch {
            if (image.src === url) reset('Unable to read this image.');
            return;
        }
        if (image.src !== url) return;
        if (image.width * image.height > 16000000 || Math.max(image.width, image.height) > 10000) {
            return reset('Choose a smaller image, up to 16 megapixels and 10,000 pixels per side.');
        }
        preview.querySelector('img').src = url;
        preview.hidden = false;
        label.textContent = 'Replace photo';
        submit.disabled = false;
    };
    if (opener) form.onsubmit = event => {
        if (submit.disabled) event.preventDefault();
        submit.disabled = true;
    };
})();
