(function (window) {
    'use strict';

    // USB/Bluetooth scanners in keyboard mode send the code followed by Enter or Tab.
    window.initPosBarcodeScanner = function (options) {
        const search = document.getElementById('pos-search');
        if (!search) return;

        let buffer = '';
        let lastKeyAt = 0;
        const normalize = value => String(value || '').trim().toLowerCase();
        const reset = () => { buffer = ''; lastKeyAt = 0; };

        function scan(code) {
            const normalized = normalize(code);
            if (!normalized) return;

            const cards = Array.from(document.querySelectorAll('.pos-card'))
                .filter(card => card.getAttribute('data-type') !== 'service');
            const devices = [];
            cards.forEach(card => {
                let units = [];
                try { units = JSON.parse(card.getAttribute('data-device-identifiers') || '[]'); } catch (_) {}
                units.forEach(device => {
                    if (device.identifiers.some(identifier => normalize(identifier) === normalized)) devices.push({card, device});
                });
            });
            if (devices.length === 1) {
                options.addProduct(devices[0].card, {...devices[0].device, scannedIdentifier: code.trim()});
                search.value = '';
                options.filterProducts('');
                search.focus();
                return;
            }
            // Read attributes as strings so leading zeroes and long numeric codes survive.
            let matches = cards.filter(card => normalize(card.getAttribute('data-barcode')) === normalized);
            if (!matches.length) {
                matches = cards.filter(card => normalize(card.getAttribute('data-sku')) === normalized);
            }

            if (matches.length === 1) {
                options.addProduct(matches[0]);
                search.value = '';
                options.filterProducts('');
                search.focus();
            } else {
                window.alert(matches.length > 1
                    ? `More than one product uses barcode/SKU/device ID: ${code}`
                    : `No available product found for barcode/SKU/device ID: ${code}`);
                search.value = code;
                options.filterProducts(code);
                search.focus();
                search.select();
            }
        }

        document.addEventListener('focusin', reset);
        document.addEventListener('keydown', function (event) {
            if (event.isComposing || event.repeat || event.ctrlKey || event.altKey || event.metaKey ||
                document.querySelector('.modal.show, #payment-overlay:not(.modal):not(.d-none)')) {
                reset();
                return;
            }

            const inSearch = event.target === search;
            // Do not interpret customer, quantity, payment or other editable fields as scans.
            if (!inSearch && event.target.closest('input, textarea, select, [contenteditable]:not([contenteditable="false"])')) {
                reset();
                return;
            }

            const now = Date.now();
            if (event.key === 'Enter' || event.key === 'Tab') {
                const code = inSearch ? search.value.trim() : buffer;
                const isScan = inSearch ? code.length > 0 : buffer.length >= 3 && now - lastKeyAt <= 250;
                reset();
                if (!isScan) return;

                // Capture before card shortcuts or form submission can consume the suffix.
                event.preventDefault();
                event.stopImmediatePropagation();
                scan(code);
                return;
            }

            if (event.key.length !== 1) {
                if (event.key !== 'Shift') reset();
                return;
            }
            if (now - lastKeyAt > 100) buffer = '';
            buffer += event.key;
            lastKeyAt = now;
        }, true);
    };
})(window);
