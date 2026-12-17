(function () {
    'use strict';

    /* Dropzone: show the picked file + support drag & drop */
    var dropzone = document.getElementById('dropzone');
    var fileInput = document.getElementById('file-input');
    var filePicked = document.getElementById('file-picked');
    var dropTitle = document.getElementById('dropzone-title');

    function formatSize(bytes) {
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
        if (bytes >= 1024) return Math.round(bytes / 1024) + ' KB';
        return bytes + ' B';
    }

    function showPickedFile() {
        if (!fileInput || !filePicked || !dropzone) return;

        var file = fileInput.files && fileInput.files[0];

        if (!file) {
            filePicked.hidden = true;
            filePicked.textContent = '';
            dropzone.classList.remove('has-file');
            if (dropTitle) dropTitle.textContent = 'Click to choose a file, or drag & drop it here';
            return;
        }

        filePicked.textContent = file.name + ' · ' + formatSize(file.size);
        filePicked.hidden = false;
        dropzone.classList.add('has-file');
        if (dropTitle) dropTitle.textContent = 'File selected — click to change it';
    }

    if (dropzone && fileInput) {
        fileInput.addEventListener('change', showPickedFile);

        ['dragenter', 'dragover'].forEach(function (type) {
            dropzone.addEventListener(type, function (event) {
                event.preventDefault();
                dropzone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach(function (type) {
            dropzone.addEventListener(type, function (event) {
                event.preventDefault();
                dropzone.classList.remove('is-dragover');
            });
        });

        dropzone.addEventListener('drop', function (event) {
            if (event.dataTransfer && event.dataTransfer.files.length) {
                fileInput.files = event.dataTransfer.files;
                showPickedFile();
            }
        });
    }

    /* Copy to clipboard (from an input by selector, or from a data attribute) */
    function copyText(text, button) {
        var done = function () {
            if (!button) return;

            var original = button.dataset.originalLabel || button.textContent;
            button.dataset.originalLabel = original;
            button.textContent = 'Copied!';
            button.classList.add('is-copied');

            window.setTimeout(function () {
                button.textContent = original;
                button.classList.remove('is-copied');
            }, 2000);
        };

        var fallback = function () {
            var area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();
            try {
                document.execCommand('copy');
                done();
            } catch (error) {
                /* copying is not available */
            }
            document.body.removeChild(area);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done).catch(fallback);
        } else {
            fallback();
        }
    }

    document.querySelectorAll('[data-copy]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.querySelector(button.dataset.copy);
            if (input) copyText(input.value, button);
        });
    });

    document.querySelectorAll('[data-copy-value]').forEach(function (button) {
        button.addEventListener('click', function () {
            copyText(button.dataset.copyValue, button);
        });
    });

    /* Show / hide password fields */
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.querySelector(button.dataset.togglePassword);
            if (!input) return;

            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Hide' : 'Show';
        });
    });

    /* Confirm before destructive actions */
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    /* Live countdown timers */
    document.querySelectorAll('[data-countdown]').forEach(function (element) {
        var target = new Date(element.dataset.countdown).getTime();
        if (isNaN(target)) return;

        var tick = function () {
            var diff = target - Date.now();

            if (diff <= 0) {
                element.textContent = 'Expired';
                return;
            }

            var days = Math.floor(diff / 86400000);
            diff -= days * 86400000;
            var hours = Math.floor(diff / 3600000);
            diff -= hours * 3600000;
            var minutes = Math.floor(diff / 60000);
            diff -= minutes * 60000;
            var seconds = Math.floor(diff / 1000);

            var parts = [];
            if (days > 0) parts.push(days + 'd');
            if (days > 0 || hours > 0) parts.push(hours + 'h');
            parts.push(minutes + 'm');
            if (days === 0) parts.push(seconds + 's');

            element.textContent = parts.join(' ');
        };

        tick();
        window.setInterval(tick, 1000);
    });
})();
