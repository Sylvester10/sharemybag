(function () {
    'use strict';
    var root = document.querySelector('[data-parcel-photo]');
    var form = root && root.querySelector('[data-photo-form]');
    if (!form) return;
    function part(name) { return root.querySelector('[data-photo-' + name + ']'); }
    var video = part('video'), shot = part('shot'), snap = part('snap'), submit = part('submit');
    var stream = null, photo = null, starting = false, sending = false;

    var boxes = [].slice.call(form.querySelectorAll('.pp-items input'));
    function chosen() { return boxes.filter(function (box) { return box.checked; }); }

    // start, live, review or nocam
    function show(state) {
        ['start', 'live', 'review', 'nocam'].forEach(function (name) { part(name).hidden = name !== state; });
        [].forEach.call(root.querySelectorAll('[data-photo-pick]'), function (el) { el.hidden = state !== 'start'; });
        part('chosen').hidden = state === 'start';
        part('title').textContent = { start: 'What has arrived?', review: 'Check your photo' }[state] || 'Take a photo';
        part('names').textContent = 'This photo is for: ' + chosen().map(function (box) { return box.dataset.name; }).join(', ') + '.';
        part('camera').hidden = state !== 'live' && state !== 'review';
        video.hidden = state === 'review';
        shot.hidden = state !== 'review';
    }
    function stopCamera() {
        if (stream) stream.getTracks().forEach(function (track) { track.stop(); });
        stream = null;
        video.srcObject = null;
    }
    function startCamera() {
        if (starting) return;
        photo = null;
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { show('nocam'); return; }
        starting = true;
        snap.disabled = true;
        show('live');
        navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1600 }, height: { ideal: 1200 } }, audio: false })
            .then(function (result) {
                stream = result;
                video.srcObject = result;
                return video.play();
            })
            .then(function () { snap.disabled = false; })
            .catch(function () { stopCamera(); show('nocam'); })
            .then(function () { starting = false; });
    }
    part('open').addEventListener('click', function () {
        if (!chosen().length) { toastr.error('Choose what has arrived first.'); return; }
        startCamera();
    });
    part('change').addEventListener('click', function () {
        if (sending || starting) return;
        stopCamera();
        photo = null;
        show('start');
    });
    part('another').addEventListener('click', function () {
        part('done').hidden = true;
        form.hidden = false;
        window.scrollTo(0, 0);
    });
    part('retry').addEventListener('click', startCamera);
    part('retake').addEventListener('click', function () { if (!sending) startCamera(); });

    snap.addEventListener('click', function () {
        if (!stream || !video.videoWidth) return;
        var scale = Math.min(1, 1600 / Math.max(video.videoWidth, video.videoHeight));
        var canvas = document.createElement('canvas');
        canvas.width = Math.round(video.videoWidth * scale);
        canvas.height = Math.round(video.videoHeight * scale);
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
        canvas.toBlob(function (blob) {
            if (!blob) { toastr.error('That didn’t work. Please take the photo again.'); return; }
            photo = blob;
            if (shot.src) URL.revokeObjectURL(shot.src);
            shot.src = URL.createObjectURL(blob);
            stopCamera();
            show('review');
        }, 'image/jpeg', 0.85);
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (sending || !photo) return;
        var body = new FormData();
        body.append(window.appCsrf.name, window.appCsrf.hash);
        body.append('photo', photo, 'parcel.jpg');
        chosen().forEach(function (box) { body.append('items[]', box.value); });
        sending = true;
        submit.disabled = true;
        submit.setAttribute('aria-busy', 'true');
        submit.textContent = 'Submitting…';
        fetch(form.action, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (response) { return response.json(); })
            .then(function (result) {
                if (result.csrf_hash) window.appCsrf.hash = result.csrf_hash;
                if (!result.status) { toastr.error(result.msg); return; }
                photo = null;
                boxes.forEach(function (box) {
                    var line = form.querySelector('[data-received="' + box.value + '"]');
                    line.textContent = result.received[box.value] || '';
                    line.hidden = !line.textContent;
                    box.checked = boxes.length === 1;
                });
                show('start');
                form.hidden = true;
                part('done').hidden = false;
                window.scrollTo(0, 0);
                part('done').querySelector('h1').focus();
            })
            .catch(function () { toastr.error('The photo wasn’t sent. Check your connection and try again.'); })
            .then(function () {
                sending = false;
                submit.disabled = false;
                submit.removeAttribute('aria-busy');
                submit.textContent = 'Submit';
            });
    });
    window.addEventListener('pagehide', stopCamera);
})();
