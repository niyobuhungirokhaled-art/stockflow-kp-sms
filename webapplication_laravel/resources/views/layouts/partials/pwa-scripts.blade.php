<script>
    (function() {
        let deferredInstallPrompt = null;
        const installButtons = Array.from(document.querySelectorAll('[data-pwa-install]'));

        function isStandalone() {
            return window.matchMedia('(display-mode: standalone)').matches ||
                window.navigator.standalone === true;
        }

        function showInstallButtons() {
            if (isStandalone()) return;

            installButtons.forEach(function(button) {
                button.hidden = false;
                button.classList.remove('d-none');
            });
        }

        function hideInstallButtons() {
            installButtons.forEach(function(button) {
                button.hidden = true;
                button.classList.add('d-none');
            });
        }

        hideInstallButtons();

        window.addEventListener('beforeinstallprompt', function(event) {
            event.preventDefault();
            deferredInstallPrompt = event;
            showInstallButtons();
        });

        installButtons.forEach(function(button) {
            button.addEventListener('click', async function() {
                if (!deferredInstallPrompt) {
                    alert('Install option haijawa tayari bado. Tafadhali refresh page au tumia menu ya Chrome kisha chagua Install app.');
                    return;
                }

                deferredInstallPrompt.prompt();
                await deferredInstallPrompt.userChoice;
                deferredInstallPrompt = null;
                hideInstallButtons();
            });
        });

        window.addEventListener('appinstalled', hideInstallButtons);

        if (!('serviceWorker' in navigator)) return;

        const isSecureOrigin = window.location.protocol === 'https:' ||
            window.location.hostname === 'localhost' ||
            window.location.hostname === '127.0.0.1';

        if (!isSecureOrigin) return;

        window.addEventListener('load', function() {
            navigator.serviceWorker.register('{{ asset('service-worker.js') }}').catch(function(error) {
                console.warn('StockFlowKP service worker registration failed:', error);
            });
        });
    })();
</script>
