// Verify your ID: intro → ID → (address) → social → selfie → submitted.
(function ($) {
    'use strict';
    var root = document.querySelector('[data-kyc]');
    var form = document.getElementById('kycForm');
    if (!root || !form) return;

    var MAX = 5 * 1024 * 1024;
    var steps = JSON.parse(root.getAttribute('data-steps'));
    var order = ['intro'].concat(steps);
    var current = 'intro';
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var labels = {};
    root.querySelectorAll('[data-kyc-dot]').forEach(function (li) {
        labels[li.getAttribute('data-kyc-dot')] = li.textContent.trim().replace(/^\d+/, '');
    });

    function section(name) { return root.querySelector('[data-kyc-step="' + name + '"]'); }

    function show(name, focus) {
        if (name === current) return;
        var prev = current;
        section(prev).hidden = true;
        var next = section(name);
        next.hidden = false;
        current = name;
        if (!reduced) {
            next.classList.remove('is-entering');
            void next.offsetWidth;
            next.classList.add('is-entering');
        }
        renderBar();
        window.scrollTo(0, 0);
        if (focus !== false) {
            var heading = next.querySelector('h1');
            if (heading) { heading.setAttribute('tabindex', '-1'); heading.focus({preventScroll: true}); }
        }
        if (name === 'selfie') { startCamera(); loadDetector().catch(function () {}); } else if (prev === 'selfie') stopCamera();
    }

    function renderBar() {
        var index = steps.indexOf(current);
        var inFlow = index !== -1;
        root.querySelector('[data-kyc-close]').hidden = inFlow;
        root.querySelector('[data-kyc-back]').hidden = !inFlow;
        root.querySelector('[data-kyc-stepper]').hidden = !inFlow;
        root.querySelector('[data-kyc-mobile-step]').hidden = !inFlow;
        root.querySelector('[data-kyc-progress]').hidden = !inFlow;
        if (!inFlow) return;
        root.querySelectorAll('[data-kyc-dot]').forEach(function (li, i) {
            li.classList.toggle('is-done', i < index);
            li.classList.toggle('is-now', i === index);
            if (i === index) li.setAttribute('aria-current', 'step'); else li.removeAttribute('aria-current');
        });
        root.querySelector('[data-kyc-mobile-step]').textContent = 'Step ' + (index + 1) + ' of ' + steps.length + ' · ' + labels[current];
        root.querySelector('[data-kyc-progress]').style.setProperty('--kyc-progress', Math.round((index + 1) / steps.length * 100) + '%');
    }

    function validStep(name) {
        var el = section(name);
        if (name === 'social') return /\S/.test(root.querySelector('[data-kyc-handle]').value.replace(/^@+/, ''));
        var file = el.querySelector('.kyc-file-input[required]');
        return !file || file.files.length === 1;
    }
    function refresh(name) {
        var button = section(name).querySelector('[data-kyc-next]');
        if (button) button.disabled = !validStep(name);
    }

    $(root).on('click', '[data-kyc-next]', function () {
        if (!validStep(current)) return;
        show(order[order.indexOf(current) + 1]);
    });
    root.querySelector('[data-kyc-back]').addEventListener('click', function () {
        show(order[order.indexOf(current) - 1]);
    });

    // File uploads with preview, replace and remove
    function sizeLabel(bytes) {
        return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }
    root.querySelectorAll('[data-kyc-file]').forEach(function (wrap) {
        var input = wrap.querySelector('.kyc-file-input');
        var drop = wrap.querySelector('[data-kyc-drop]');
        var done = wrap.querySelector('[data-kyc-uploaded]');
        var thumb = wrap.querySelector('[data-kyc-thumb]');
        var step = wrap.closest('[data-kyc-step]').getAttribute('data-kyc-step');
        var allowed = input.getAttribute('accept').split(',').filter(function (t) { return t.indexOf('/') !== -1; });
        var url = null;

        function render() {
            var file = input.files[0];
            if (url) { URL.revokeObjectURL(url); url = null; }
            drop.hidden = !!file;
            done.hidden = !file;
            if (file) {
                var pdf = file.type === 'application/pdf';
                wrap.querySelector('[data-kyc-name]').textContent = file.name;
                wrap.querySelector('[data-kyc-size]').textContent = sizeLabel(file.size) + ' · ' + (pdf ? 'PDF' : file.type === 'image/png' ? 'PNG' : 'JPG');
                thumb.classList.toggle('is-pdf', pdf);
                thumb.innerHTML = pdf ? '<i class="ti ti-file-text" aria-hidden="true"></i>' : '';
                if (!pdf) { url = URL.createObjectURL(file); thumb.style.backgroundImage = 'url("' + url + '")'; } else thumb.style.backgroundImage = '';
            }
            refresh(step);
        }
        function accept(files) {
            var file = files && files[0];
            if (!file) return false;
            if (allowed.indexOf(file.type) === -1) {
                toastr.error(allowed.indexOf('application/pdf') !== -1 ? 'Upload a JPG, PNG or PDF file.' : 'Upload a JPG or PNG image.', 'Wrong file type');
                return false;
            }
            if (file.size > MAX) { toastr.error('Files must be 5 MB or less.', 'File too large'); return false; }
            return true;
        }
        var last = null;
        input.addEventListener('change', function () {
            if (input.files.length && !accept(input.files)) {
                if (last) { var keep = new DataTransfer(); keep.items.add(last); input.files = keep.files; } else input.value = '';
            }
            last = input.files[0] || null;
            render();
        });
        wrap.querySelector('[data-kyc-remove]').addEventListener('click', function () {
            input.value = '';
            last = null;
            render();
            drop.focus();
        });
        ['dragenter', 'dragover'].forEach(function (type) {
            drop.addEventListener(type, function (event) { event.preventDefault(); drop.classList.add('is-over'); });
        });
        ['dragleave', 'drop'].forEach(function (type) {
            drop.addEventListener(type, function () { drop.classList.remove('is-over'); });
        });
        drop.addEventListener('drop', function (event) {
            event.preventDefault();
            if (!accept(event.dataTransfer.files)) return;
            var transfer = new DataTransfer();
            transfer.items.add(event.dataTransfer.files[0]);
            input.files = transfer.files;
            input.dispatchEvent(new Event('change'));
        });
    });

    // Social handle follows the chosen platform
    var handle = root.querySelector('[data-kyc-handle]');
    var socials = root.querySelector('[data-kyc-socials]');
    var handleLabel = root.querySelector('[data-kyc-handle-label]');
    $(root).on('change', '[name=platform]', function () {
        handleLabel.textContent = this.getAttribute('data-label').replace(/ \(.*\)$/, '') + ' handle';
        handle.focus();
    });
    handle.addEventListener('input', function () {
        handle.value = handle.value.replace(/^@+/, '').replace(/\s/g, '');
        socials.value = handle.value ? '@' + handle.value : '';
        refresh('social');
    });

    // Selfie
    var camera = root.querySelector('[data-kyc-camera]');
    var video = root.querySelector('[data-kyc-video]');
    var shot = root.querySelector('[data-kyc-shot]');
    var tag = root.querySelector('[data-kyc-camera-tag]');
    var snap = root.querySelector('[data-kyc-snap]');
    var live = root.querySelector('[data-kyc-live]');
    var review = root.querySelector('[data-kyc-review]');
    var noCam = root.querySelector('[data-kyc-nocam]');
    var stream = null, selfie = null;

    // Face check: the photo is only accepted when one face sits inside the oval.
    var submit = review.querySelector('[data-kyc-submit]');
    var selfieOk = false, checkRun = 0, detectorPromise = null;
    var VISION = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14';
    var MODEL = 'https://storage.googleapis.com/mediapipe-models/face_detector/blaze_face_short_range/float16/1/blaze_face_short_range.tflite';

    function loadDetector() {
        if (!detectorPromise) {
            detectorPromise = import(VISION + '/vision_bundle.mjs').then(function (vision) {
                return vision.FilesetResolver.forVisionTasks(VISION + '/wasm').then(function (files) {
                    return vision.FaceDetector.createFromOptions(files, {
                        baseOptions: {modelAssetPath: MODEL},
                        runningMode: 'IMAGE',
                        minDetectionConfidence: 0.5,
                    });
                });
            });
            detectorPromise.catch(function () { detectorPromise = null; });
        }
        return detectorPromise;
    }

    function setCheck(state, text) {
        selfieOk = state === 'good' || state === 'unknown';
        camera.classList.toggle('is-checking', state === 'checking');
        camera.classList.toggle('is-good', state === 'good');
        camera.classList.toggle('is-off', state === 'off');
        tag.innerHTML = (state === 'good' ? '<i class="ti ti-check" aria-hidden="true"></i>' : state === 'off' ? '<i class="ti ti-alert-circle" aria-hidden="true"></i>' : '') + text;
        submit.disabled = !selfieOk;
    }

    // Where the on-screen oval falls in the photo (the photo fills the frame like object-fit: cover).
    function faceInOval(faces, width, height) {
        if (faces.length !== 1) return faces.length ? 'Only your face should be in the photo' : 'We couldn’t see your face. Put it inside the oval';
        var box = faces[0].boundingBox;
        var oval = camera.querySelector('.kyc-oval').getBoundingClientRect();
        var frame = camera.getBoundingClientRect();
        var scale = Math.max(frame.width / width, frame.height / height);
        var rx = oval.width / 2 / scale, ry = oval.height / 2 / scale;
        var dx = (box.originX + box.width / 2 - width / 2) / rx;
        var dy = (box.originY + box.height / 2 - height / 2) / ry;
        if (dx * dx + dy * dy > 0.25) return 'Put your face inside the oval';
        if (box.width < rx * 0.7) return 'Move closer so your face fills the oval';
        if (box.width > rx * 2.2) return 'Move back so your face fits the oval';
        return '';
    }

    function checkSelfie() {
        var run = ++checkRun;
        setCheck('checking', 'Checking your photo…');
        var ready = shot.complete && shot.naturalWidth ? Promise.resolve() : new Promise(function (done) { shot.onload = done; });
        Promise.all([loadDetector(), ready]).then(function (results) {
            if (run !== checkRun) return;
            var problem = faceInOval(results[0].detect(shot).detections, shot.naturalWidth, shot.naturalHeight);
            setCheck(problem ? 'off' : 'good', problem || 'Looks good');
            if (problem) review.querySelector('[data-kyc-retake]').focus(); else submit.focus();
        }).catch(function () {
            // The checker could not load (e.g. offline). Let the review team check the photo instead.
            if (run === checkRun) setCheck('unknown', 'Make sure your face is inside the oval');
        });
    }

    function setTaken(blob) {
        selfie = blob;
        var taken = !!blob;
        camera.classList.toggle('is-taken', taken);
        shot.hidden = !taken;
        video.hidden = taken;
        live.hidden = taken;
        review.hidden = !taken;
        if (!taken) {
            checkRun++;
            selfieOk = false;
            camera.classList.remove('is-checking', 'is-good', 'is-off');
            tag.textContent = stream ? 'Fit your face in the oval' : tag.textContent;
            return;
        }
        if (shot.src) URL.revokeObjectURL(shot.src);
        shot.src = URL.createObjectURL(blob);
        stopCamera();
        checkSelfie();
    }
    function startCamera() {
        if (selfie || stream) return;
        noCam.hidden = true;
        live.hidden = false;
        snap.disabled = true;
        tag.textContent = 'Starting camera…';
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { noCamera(); return; }
        navigator.mediaDevices.getUserMedia({video: {facingMode: 'user', width: {ideal: 1280}, height: {ideal: 960}}, audio: false})
            .then(function (s) {
                if (current !== 'selfie' || selfie) { s.getTracks().forEach(function (t) { t.stop(); }); return; }
                stream = s;
                video.srcObject = s;
                video.play();
                snap.disabled = false;
                tag.textContent = 'Fit your face in the oval';
            })
            .catch(noCamera);
    }
    function noCamera() {
        tag.textContent = 'Camera not available';
        snap.disabled = true;
        live.hidden = true;
        noCam.hidden = false;
    }
    function stopCamera() {
        if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
        stream = null;
        video.srcObject = null;
    }
    snap.addEventListener('click', function () {
        if (!stream || !video.videoWidth) return;
        var canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        var ctx = canvas.getContext('2d');
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0);
        canvas.toBlob(function (blob) { if (blob) setTaken(blob); }, 'image/jpeg', 0.9);
    });
    root.querySelector('[data-kyc-retake]').addEventListener('click', function () {
        setTaken(null);
        startCamera();
    });
    root.querySelector('[data-kyc-retry]').addEventListener('click', startCamera);
    window.addEventListener('pagehide', stopCamera);

    // Submit
    var sending = false;
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (sending) return;
        for (var i = 0; i < steps.length - 1; i++) {
            if (!validStep(steps[i])) { show(steps[i]); return; }
        }
        if (!selfie) { toastr.error('Take a selfie to continue.'); return; }
        if (!selfieOk) { toastr.error('Retake your selfie with your face inside the oval.', 'Selfie'); return; }
        var button = submit;
        var body = new FormData(form);
        body.append('selfie', selfie, selfie.type === 'image/png' ? 'selfie.png' : 'selfie.jpg');
        appendGlobalCsrfToFormData(body);
        sending = true;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.textContent = 'Submitting…';
        $.ajax({
            url: form.action,
            type: 'POST', data: body, dataType: 'json', processData: false, contentType: false,
            success: function (res) {
                if (res && res.csrf_hash) updateGlobalCsrfHash(res.csrf_hash);
                if (res && res.status) {
                    root.setAttribute('data-state', 'pending');
                    form.hidden = true;
                    root.querySelector('[data-kyc-back]').hidden = true;
                    root.querySelector('[data-kyc-close]').hidden = false;
                    ['[data-kyc-stepper]', '[data-kyc-mobile-step]', '[data-kyc-progress]'].forEach(function (s) { root.querySelector(s).hidden = true; });
                    var done = section('done');
                    done.hidden = false;
                    window.scrollTo(0, 0);
                    done.querySelector('h1').focus();
                    return;
                }
                if (res && res.redirect) { window.location.href = res.redirect; return; }
                toastr.error((res && res.msg) || 'We could not submit your documents. Please try again.', (res && res.title) || 'Verification');
                var stepNumber = res && res.error_steps && res.error_steps[0];
                if (stepNumber && steps[stepNumber - 1] && steps[stepNumber - 1] !== 'selfie') show(steps[stepNumber - 1]);
            },
            error: function (xhr) {
                toastr.error(getAjaxErrorMessage(xhr, 'We could not submit your documents. Please try again.').message);
            },
            complete: function () {
                sending = false;
                button.disabled = !selfieOk;
                button.removeAttribute('aria-busy');
                button.textContent = 'Submit';
            },
        });
    });

    renderBar();
})(jQuery);
