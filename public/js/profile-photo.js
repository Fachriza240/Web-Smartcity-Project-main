(function () {
    'use strict';

    function init(root) {
        var input = root.querySelector('[data-photo-file]');
        var preview = root.querySelector('[data-photo-preview]');
        var initial = root.querySelector('[data-photo-initial]');
        var edit = root.querySelector('[data-photo-edit]');
        var dialog = root.querySelector('[data-photo-dialog]');
        var canvas = root.querySelector('[data-photo-canvas]');
        var ctx = canvas.getContext('2d');
        var zoom = root.querySelector('[data-photo-zoom]');
        var apply = root.querySelector('[data-photo-apply]');
        var originalUrl = preview.getAttribute('src');
        var sourceFile = null;
        var acceptedFile = null;
        var pendingFile = null;
        var previewUrl = null;
        var image = null;
        var baseScale = 1;
        var scale = 1;
        var x = 0;
        var y = 0;
        var drag = null;
        var serial = 0;
        var busy = false;
        var applying = false;
        var returnFocus = null;

        if (!ctx || typeof dialog.showModal !== 'function' || typeof DataTransfer === 'undefined') {
            root.querySelector('[data-photo-error]').textContent = 'Browser ini belum mendukung pemangkasan. Foto tetap dapat diunggah seperti biasa.';
            return;
        }

        function error(message) {
            root.querySelector('[data-photo-error]').textContent = message;
            root.querySelector('[data-crop-error]').textContent = message;
        }

        function assign(file) {
            var transfer = new DataTransfer();
            if (file) { transfer.items.add(file); }
            input.files = transfer.files;
        }

        function draw() {
            if (!image) { return; }
            x = Math.min(0, Math.max(640 - image.naturalWidth * scale, x));
            y = Math.min(0, Math.max(640 - image.naturalHeight * scale, y));
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, 640, 640);
            ctx.drawImage(image, x, y, image.naturalWidth * scale, image.naturalHeight * scale);
        }

        function resetPosition() {
            zoom.value = '1';
            scale = baseScale;
            x = (640 - image.naturalWidth * scale) / 2;
            y = (640 - image.naturalHeight * scale) / 2;
            draw();
        }

        function close() {
            serial++;
            busy = false;
            apply.disabled = false;
            drag = null;
            if (dialog.open) { dialog.close(); }
            if (returnFocus) { returnFocus.focus({preventScroll: true}); }
        }

        function cancel() {
            if (busy) { return; }
            assign(acceptedFile);
            close();
        }

        function open(file) {
            var request = ++serial;
            var url = file ? URL.createObjectURL(file) : originalUrl;
            if (!url) { return; }
            pendingFile = file;
            returnFocus = document.activeElement;
            error('');
            image = null;
            busy = true;
            edit.disabled = true;
            var next = new Image();
            next.crossOrigin = 'anonymous';
            function release() { if (file) { URL.revokeObjectURL(url); } }
            next.onload = function () {
                release();
                if (request !== serial) { return; }
                busy = false;
                edit.disabled = false;
                if (!next.naturalWidth || !next.naturalHeight || next.naturalWidth * next.naturalHeight > 40000000) {
                    assign(acceptedFile);
                    error('Resolusi foto terlalu besar. Pilih gambar dengan maksimal 40 megapiksel.');
                    return;
                }
                image = next;
                baseScale = Math.max(640 / image.naturalWidth, 640 / image.naturalHeight);
                resetPosition();
                dialog.showModal();
            };
            next.onerror = function () {
                release();
                if (request !== serial) { return; }
                busy = false;
                edit.disabled = false;
                assign(acceptedFile);
                error('Foto tidak dapat dibuka untuk dipangkas. Pilih ulang foto dari perangkat Anda.');
            };
            next.src = url;
        }

        edit.hidden = !originalUrl;
        edit.addEventListener('click', function () { open(sourceFile); });
        input.addEventListener('change', function () {
            if (applying) { return; }
            var file = input.files[0];
            if (!file) { assign(acceptedFile); return; }
            if (!/^image\/(jpeg|png|webp|gif|bmp|x-ms-bmp)$/.test(file.type) || file.size > 4 * 1024 * 1024) {
                assign(acceptedFile);
                error('Pilih gambar yang didukung dengan ukuran maksimal 4 MB.');
                return;
            }
            open(file);
        });

        zoom.addEventListener('input', function () {
            if (!image) { return; }
            var nextScale = baseScale * Number(zoom.value);
            var factor = nextScale / scale;
            x = 320 - (320 - x) * factor;
            y = 320 - (320 - y) * factor;
            scale = nextScale;
            draw();
        });
        canvas.addEventListener('pointerdown', function (event) {
            if (!image || busy || (event.pointerType === 'mouse' && event.button !== 0)) { return; }
            drag = {id: event.pointerId, x: event.clientX, y: event.clientY};
            canvas.setPointerCapture(event.pointerId);
        });
        canvas.addEventListener('pointermove', function (event) {
            if (!drag || drag.id !== event.pointerId) { return; }
            var ratio = 640 / canvas.getBoundingClientRect().width;
            x += (event.clientX - drag.x) * ratio;
            y += (event.clientY - drag.y) * ratio;
            drag.x = event.clientX;
            drag.y = event.clientY;
            draw();
        });
        ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (name) {
            canvas.addEventListener(name, function () { drag = null; });
        });
        canvas.addEventListener('keydown', function (event) {
            if (!image || busy) { return; }
            var amount = event.shiftKey ? 32 : 12;
            if (event.key === 'ArrowLeft') { x -= amount; }
            else if (event.key === 'ArrowRight') { x += amount; }
            else if (event.key === 'ArrowUp') { y -= amount; }
            else if (event.key === 'ArrowDown') { y += amount; }
            else { return; }
            event.preventDefault();
            draw();
        });
        root.querySelector('[data-photo-reset]').addEventListener('click', function () { if (image && !busy) { resetPosition(); } });
        root.querySelectorAll('[data-photo-cancel]').forEach(function (button) { button.addEventListener('click', cancel); });
        dialog.addEventListener('cancel', function (event) { event.preventDefault(); cancel(); });

        apply.addEventListener('click', function () {
            if (!image || busy) { return; }
            busy = true;
            apply.disabled = true;
            var output = document.createElement('canvas');
            output.width = output.height = 1024;
            var out = output.getContext('2d');
            out.fillStyle = '#fff';
            out.fillRect(0, 0, 1024, 1024);
            out.drawImage(image, -x / scale, -y / scale, 640 / scale, 640 / scale, 0, 0, 1024, 1024);
            try {
                output.toBlob(function (blob) {
                    busy = false;
                    apply.disabled = false;
                    if (!blob || blob.size > 4 * 1024 * 1024) {
                        error('Hasil pangkas belum dapat disimpan. Coba foto lain.');
                        return;
                    }
                    var file = new File([blob], 'foto-profil.jpg', {type: 'image/jpeg', lastModified: Date.now()});
                    try { assign(file); } catch (exception) {
                        error('Browser tidak dapat menyiapkan hasil pangkas. Coba browser terbaru.');
                        return;
                    }
                    acceptedFile = file;
                    sourceFile = pendingFile;
                    if (previewUrl) { URL.revokeObjectURL(previewUrl); }
                    previewUrl = URL.createObjectURL(blob);
                    preview.src = previewUrl;
                    preview.hidden = false;
                    initial.hidden = true;
                    edit.hidden = false;
                    error('');
                    applying = true;
                    input.dispatchEvent(new Event('change', {bubbles: true}));
                    applying = false;
                    close();
                }, 'image/jpeg', 0.9);
            } catch (exception) {
                busy = false;
                apply.disabled = false;
                error('Foto ini tidak dapat dipangkas. Pilih foto dari perangkat Anda.');
            }
        });

        var form = input.closest('form');
        if (form) {
            form.addEventListener('submit', function (event) {
                if (busy || dialog.open) { event.preventDefault(); event.stopImmediatePropagation(); }
            }, true);
            form.addEventListener('reset', function () {
                close();
                edit.disabled = false;
                acceptedFile = sourceFile = pendingFile = null;
                if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = null; }
                preview.src = originalUrl;
                preview.hidden = !originalUrl;
                initial.hidden = !!originalUrl;
                edit.hidden = !originalUrl;
                error('');
            });
        }
    }

    function ready() { document.querySelectorAll('[data-photo-picker]').forEach(init); }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', ready); }
    else { ready(); }
})();
