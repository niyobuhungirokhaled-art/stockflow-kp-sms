<script src="{{ asset('js/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
    (() => {
        const body = document.body;
        const toggle = document.getElementById('sidebarToggle');
        const overlay = document.getElementById('sellerOverlay');
        const search = document.getElementById('globalSearch');
        const theme = document.getElementById('themeToggle');

        if (localStorage.getItem('seller-sidebar') === 'collapsed' && window.innerWidth >= 992) {
            body.classList.add('sf-collapsed');
        }

        toggle?.addEventListener('click', () => {
            if (window.innerWidth < 992) {
                body.classList.toggle('sf-mobile-open');
            } else {
                body.classList.toggle('sf-collapsed');
                localStorage.setItem('seller-sidebar', body.classList.contains('sf-collapsed') ? 'collapsed' : 'open');
            }
        });

        overlay?.addEventListener('click', () => body.classList.remove('sf-mobile-open'));
        document.addEventListener('keydown', event => {
            if (event.ctrlKey && event.key === '/') {
                event.preventDefault();
                search?.focus();
            }
            if (event.key === 'Escape') body.classList.remove('sf-mobile-open');
        });

        // Initialize theme toggle icon on load
        const currentTheme = document.documentElement.getAttribute('data-bs-theme') || 'light';
        const themeIcon = theme?.querySelector('i');
        if (themeIcon) {
            themeIcon.className = currentTheme === 'dark' ? 'bi bi-moon-stars' : 'bi bi-sun';
        }

        theme?.addEventListener('click', () => {
            const icon = theme.querySelector('i');
            const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
            const newTheme = isDark ? 'light' : 'dark';
            document.documentElement.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('sf-theme', newTheme);
            if (icon) {
                icon.className = newTheme === 'dark' ? 'bi bi-moon-stars' : 'bi bi-sun';
            }
        });
    })();
</script>

<script src="https://cdn.jsdelivr.net/npm/pusher-js@8.4.0-rc2/dist/web/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>
<script src="https://unpkg.com/livekit-client/dist/livekit-client.umd.min.js" async></script>

<script>
    (function() {
        if (typeof Echo !== 'undefined' && typeof Pusher !== 'undefined') {
            window.Pusher = Pusher;
            const reverbHost = "{{ env('REVERB_HOST', '') }}";
            const reverbPort = {{ env('REVERB_PORT', 8085) }};
            const reverbScheme = "{{ env('REVERB_SCHEME', 'http') }}";
            const reverbAppKey = "{{ env('REVERB_APP_KEY', 'stockflowkp-key') }}";
            const currentHost = window.location.hostname;
            const targetHost = (reverbHost && reverbHost !== 'localhost' && reverbHost !== '127.0.0.1') ? reverbHost : currentHost;

            console.log('📡 [REVERB ECHO] Initializing Echo client connecting to:', targetHost + ':' + reverbPort);

            window.Echo = new Echo({
                broadcaster: 'reverb',
                key: reverbAppKey,
                wsHost: targetHost,
                wsPort: reverbPort,
                wssPort: reverbPort,
                forceTLS: reverbScheme === 'https',
                enabledTransports: ['ws', 'wss'],
            });

            const businessId = "{{ auth()->user()->business_id ?? '' }}";
            const channelName = businessId ? `hotel-reservations.${businessId}` : 'hotel-reservations';

            let unreadCount = 0;
            const updateBellBadge = () => {
                const bellBadge = document.getElementById('reverb-bell-badge');
                if (!bellBadge) return;

                const staticCount = Number.parseInt(bellBadge.dataset.staticCount || '0', 10) || 0;
                bellBadge.innerText = staticCount + unreadCount;
                bellBadge.style.display = 'inline-block';
            };
            const receivedBookings = new Set();
            const receivedRequests = new Set();

            const handleNewRoomServiceRequest = (data) => {
                const eventKey = data.id ? `rsr_${data.id}` : (data.request_number || null);
                if (eventKey && receivedRequests.has(eventKey)) {
                    console.log('⚠️ [REVERB ECHO] Duplicate room service request suppressed:', eventKey);
                    return;
                }
                if (eventKey) {
                    receivedRequests.add(eventKey);
                }

                console.log('🛎️ [REVERB ROOM SERVICE EVENT RECEIVED]', data);

                // 1. Play chime audio sound
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(659.25, ctx.currentTime);
                    osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.2);
                    gain.gain.setValueAtTime(0.35, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.45);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.45);
                } catch (e) { console.warn(e); }

                // 2. Increment Bell Badge & Floating Chatbot Badge
                unreadCount++;
                updateBellBadge();

                const chatFabBadge = document.getElementById('sf-chat-unread-badge');
                if (chatFabBadge) {
                    const current = Number.parseInt(chatFabBadge.innerText || '0', 10) || 0;
                    chatFabBadge.innerText = current + 1;
                    chatFabBadge.style.display = 'inline-flex';
                }

                if (typeof triggerFabMessageAnimation === 'function') {
                    triggerFabMessageAnimation();
                }

                // 5. Append to Dropdown Notifications Menu
                const notifList = document.getElementById('reverb-notif-list');
                const noNotifMsg = document.getElementById('reverb-no-notif-msg');
                if (noNotifMsg) noNotifMsg.style.display = 'none';
                if (notifList) {
                    const pClass = data.priority === 'urgent' ? 'danger' : (data.priority === 'high' ? 'warning' : 'primary');
                    const item = document.createElement('a');
                    item.href = data.url || '/tenant/room-service-requests';
                    item.className = 'list-group-item list-group-item-action border-0 py-2.5 px-3 d-flex align-items-start gap-2 text-decoration-none';
                    item.innerHTML = `
                        <div class="bg-${pClass} bg-opacity-20 text-${pClass} p-2 rounded-circle flex-shrink-0 mt-1">
                            <i class="bi bi-concierge-bell font-micro"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="small fw-bold text-white d-flex align-items-center gap-1 flex-wrap">
                                <span>Room ${data.room_number || 'N/A'}</span>
                                <span class="badge rounded-pill bg-${pClass} bg-opacity-25 text-${pClass} font-micro text-uppercase">${data.priority || 'normal'}</span>
                            </div>
                            <div class="font-micro text-secondary text-truncate">${data.service_title || 'Room Service Request'}</div>
                            <small class="font-micro text-warning">${data.request_number || 'New request'}</small>
                        </div>
                    `;
                    notifList.prepend(item);
                }
            };

            const receivedMessages = new Set();
            const handleNewChatMessage = (data) => {
                const msgId = data.id || (data.message ? data.message.id : null);
                if (msgId && receivedMessages.has(msgId)) {
                    return;
                }
                if (msgId) receivedMessages.add(msgId);

                console.log('💬 [REVERB CHAT EVENT RECEIVED]', data);

                // Play notification chime
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(523.25, ctx.currentTime);
                    osc.frequency.exponentialRampToValueAtTime(783.99, ctx.currentTime + 0.25);
                    gain.gain.setValueAtTime(0.3, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.4);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.4);
                } catch (e) { console.warn(e); }

                // Increment floating chat badge & sidebar badge
                const chatFabBadge = document.getElementById('sf-chat-unread-badge');
                if (chatFabBadge) {
                    const current = Number.parseInt(chatFabBadge.innerText || '0', 10) || 0;
                    chatFabBadge.innerText = current + 1;
                    chatFabBadge.style.display = 'inline-flex';
                }

                const chatFabBtn = document.querySelector('#sfFloatingChatbot .sf-floating-chatbot-btn');
                if (chatFabBtn) {
                    chatFabBtn.classList.add('has-new-message');
                    chatFabBtn.classList.add('animate__animated', 'animate__bounce');
                    setTimeout(() => chatFabBtn.classList.remove('animate__animated', 'animate__bounce'), 1000);
                }

                const sidebarBadge = document.getElementById('sf-chat-sidebar-badge');
                if (sidebarBadge) {
                    const current = Number.parseInt(sidebarBadge.innerText || '0', 10) || 0;
                    sidebarBadge.innerText = current + 1;
                    sidebarBadge.style.display = 'inline-block';
                }

                // Render Toast Popup
                const toastContainer = document.getElementById('reverb-toast-container');
                if (toastContainer) {
                    const senderName = data.sender_name || (data.message && data.message.sender_name) || 'Guest';
                    const rawMsg = data.message ? (typeof data.message === 'string' ? data.message : data.message.message) : '';
                    const msgSnippet = rawMsg ? (rawMsg.length > 50 ? rawMsg.substring(0, 50) + '...' : rawMsg) : 'New message received';
                    const convId = data.conversation_id || (data.message && data.message.conversation_id);

                    const toastEl = document.createElement('div');
                    toastEl.className = 'toast show border-0 shadow-lg mb-3 rounded-4 text-white overflow-hidden animate__animated animate__fadeInRight';
                    toastEl.style.background = 'linear-gradient(135deg, #312e81 0%, #0f172a 100%)';
                    toastEl.style.borderLeft = '5px solid #6366f1 !important';
                    toastEl.style.width = 'min(380px, 90vw)';
                    toastEl.style.boxShadow = '0 10px 30px rgba(0,0,0,0.5) !important';
                    
                    toastEl.innerHTML = `
                        <div class="toast-header bg-transparent text-white border-0 d-flex justify-content-between align-items-center p-3 pb-1">
                            <strong class="me-auto text-indigo d-flex align-items-center gap-2" style="color: #a5b4fc;">
                                <i class="bi bi-chat-dots-fill text-primary"></i> New Message
                            </strong>
                            <small class="text-secondary font-micro">Just now</small>
                            <button type="button" class="btn-close btn-close-white ms-2" onclick="this.closest('.toast').remove()"></button>
                        </div>
                        <div class="toast-body p-3 pt-1">
                            <div class="fw-bold text-white mb-1 fs-6">${senderName}</div>
                            <div class="small text-light opacity-90 mb-2">${msgSnippet}</div>
                            <div class="pt-2 border-top border-secondary border-opacity-20 d-flex justify-content-end align-items-center">
                                <a href="/tenant/chat-center${convId ? '?c=' + convId : ''}" class="btn btn-sm btn-primary rounded-pill px-3 font-micro fw-bold">Open Chat &rarr;</a>
                            </div>
                        </div>
                    `;
                    toastContainer.appendChild(toastEl);
                    setTimeout(() => {
                        if (toastEl.parentNode) toastEl.remove();
                    }, 12000);
                }

                // If Livewire is on page, refresh livewire chat component
                if (typeof Livewire !== 'undefined') {
                    try {
                        Livewire.dispatch('refreshChatCenter');
                    } catch (e) {}
                }
            };

            const handleNewReservation = (data) => {
                // Deduplication Check keyed by booking, status & proof presence
                const eventKey = data.booking_number ? `${data.booking_number}_${data.status}_${data.payment_proof_url ? 'proof' : 'noproof'}` : null;
                if (eventKey && receivedBookings.has(eventKey)) {
                    console.log('⚠️ [REVERB ECHO] Duplicate notification suppressed for event:', eventKey);
                    return;
                }
                if (eventKey) {
                    receivedBookings.add(eventKey);
                }

                console.log('🔔 [REVERB EVENT RECEIVED]', data);
                
                // 1. Play notification chime sound
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(587.33, ctx.currentTime);
                    osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.3);
                    gain.gain.setValueAtTime(0.3, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.5);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.5);
                } catch (e) { console.warn(e); }

                // 2. Increment Header Notification Count
                unreadCount++;
                updateBellBadge();

                // 3. Render Top Blade Alert Banner inside seller layout
                const topPinnedContainer = document.getElementById('reverb-top-pinned-notifications');
                if (topPinnedContainer) {
                    const alertEl = document.createElement('div');
                    alertEl.className = 'alert alert-warning border-warning border-opacity-50 shadow-lg rounded-4 p-3 mb-3 animate__animated animate__bounceInDown';
                    alertEl.style.background = 'linear-gradient(135deg, #1e1b4b 0%, #0f172a 100%)';
                    alertEl.style.color = '#ffffff';
                    
                    const isHolding = data.payment_option === 'holding';
                    const proofBtn = data.payment_proof_url 
                        ? `<button type="button" class="btn btn-sm btn-info rounded-pill px-3 font-micro fw-bold me-2" onclick="previewPaymentProof('${data.payment_proof_url}', '${data.booking_number}', '${data.guest_name || 'Guest'}', '${data.transaction_reference || 'N/A'}', '${data.formatted_amount || ''}')"><i class="bi bi-image"></i> View Proof</button>`
                        : '';

                    alertEl.innerHTML = `
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-circle p-2 bg-warning bg-opacity-20 text-warning d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm" style="width: 44px; height: 44px;">
                                    <i class="bi bi-bell-fill fs-5"></i>
                                </div>
                                <div>
                                    <div class="fw-bold fs-6 text-white d-flex align-items-center gap-2 flex-wrap">
                                        <span class="badge bg-warning text-dark font-micro text-uppercase">NEW RESERVATION</span>
                                        <span><strong class="text-warning">${data.guest_name || 'Guest'}</strong> reserved Room <span class="badge rounded-pill px-2.5 py-1" style="background: rgba(56, 189, 248, 0.2); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.4);">${data.room_number || 'N/A'}</span></span>
                                    </div>
                                    <div class="small text-secondary font-micro mt-1 d-flex align-items-center gap-2 flex-wrap">
                                        <span>Booking <strong class="text-warning">#${data.booking_number}</strong></span>
                                        <span>—</span>
                                        <strong class="text-emerald">${data.formatted_amount || ''}</strong> 
                                        ${isHolding ? '<span class="badge bg-warning text-dark font-micro ms-1">50% Holding Deposit</span>' : ''}
                                        ${data.transaction_reference ? `<span class="badge bg-info bg-opacity-20 text-info font-micro ms-1">Ref: ${data.transaction_reference}</span>` : ''}
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 ms-auto ms-sm-0">
                                ${proofBtn}
                                <a href="/tenant/reservations-hotel" class="btn btn-sm btn-primary rounded-pill px-4 font-micro fw-bold shadow-sm d-inline-flex align-items-center gap-1" style="background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); border: none;">
                                    Review & Verify <i class="bi bi-arrow-right"></i>
                                </a>
                                <button type="button" class="btn-close btn-close-white ms-2" onclick="this.closest('.alert').remove()"></button>
                            </div>
                        </div>
                    `;
                    topPinnedContainer.prepend(alertEl);
                    setTimeout(() => {
                        if (alertEl.parentNode) alertEl.remove();
                    }, 60000);

                    let widgetWrapper = document.getElementById('pending-reservations-widget');
                    if (!widgetWrapper) {
                        widgetWrapper = document.createElement('div');
                        widgetWrapper.id = 'pending-reservations-widget';
                        widgetWrapper.className = 'p-4 rounded-4 mb-4 position-relative overflow-hidden shadow-lg';
                        widgetWrapper.style.background = 'linear-gradient(135deg, #090e1a 0%, #0d1527 100%)';
                        widgetWrapper.style.border = '1px solid rgba(139, 92, 246, 0.25)';
                        widgetWrapper.innerHTML = `
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                                <div>
                                    <h4 class="fw-bold text-white mb-1 d-flex align-items-center gap-2">
                                        Pending Reservations <span class="badge rounded-pill fs-6 px-3" id="pending-res-count-badge" style="background: rgba(139, 92, 246, 0.25); color: #a78bfa; border: 1px solid rgba(139, 92, 246, 0.4);">${unreadCount}</span>
                                    </h4>
                                    <p class="text-secondary small mb-0">Recent reservations awaiting review and confirmation.</p>
                                </div>
                                <a href="/tenant/reservations-hotel" class="btn btn-outline-purple rounded-pill px-4 py-2 font-micro fw-bold text-decoration-none border border-primary border-opacity-40 text-primary">
                                    View All Reservations &rarr;
                                </a>
                            </div>
                            <div id="pending-reservations-list" class="d-flex flex-column gap-3"></div>
                        `;
                        topPinnedContainer.appendChild(widgetWrapper);
                    } else {
                        const countBadge = document.getElementById('pending-res-count-badge');
                        if (countBadge) countBadge.innerText = unreadCount;
                    }

                    // Check holding payment & proof image
                    const listContainer = document.getElementById('pending-reservations-list');
                    if (listContainer && !document.getElementById('res-card-' + data.booking_number)) {
                        const noRes = document.getElementById('reverb-no-reservations-msg');
                        if (noRes) noRes.remove();

                        const itemEl = document.createElement('div');
                        itemEl.id = 'res-card-' + data.booking_number;
                        itemEl.className = 'p-3 rounded-4 d-flex flex-column gap-2 position-relative overflow-hidden mb-3 animate__animated animate__fadeInDown';
                        itemEl.style.background = 'rgba(15, 23, 42, 0.95)';
                        itemEl.style.border = '1px solid rgba(139, 92, 246, 0.3)';
                        itemEl.style.borderLeft = '5px solid #8b5cf6';
                        itemEl.style.boxShadow = '0 10px 25px rgba(0, 0, 0, 0.4)';

                        itemEl.innerHTML = `
                            <!-- Top Row: Icon, Badges, Guest & Room info -->
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm" style="width: 44px; height: 44px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #ffffff;">
                                        <i class="bi bi-bell-fill fs-5"></i>
                                    </div>
                                    <div>
                                        <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                            <span class="badge rounded-pill px-2.5 py-1 font-micro fw-bold text-uppercase" style="background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4);">NEW</span>
                                            <span class="badge rounded-pill px-2.5 py-1 font-micro fw-bold text-uppercase" style="background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.35);"><i class="bi bi-hourglass-split me-1"></i> PENDING REVIEW</span>
                                            ${isHolding ? `<span class="badge rounded-pill px-2.5 py-1 font-micro fw-bold" style="background: rgba(234, 179, 8, 0.2); color: #facc15; border: 1px solid rgba(234, 179, 8, 0.4);">50% Deposit: ${data.formatted_holding_amount || ''}</span>` : ''}
                                            <span class="text-secondary font-micro ms-auto">Booked Just now</span>
                                        </div>
                                        <div class="fw-bold text-white fs-6">
                                            Guest: <span class="text-white">${data.guest_name || 'Guest'}</span>
                                            <span class="text-secondary mx-2">|</span>
                                            Room: <span class="badge rounded-pill px-2.5 py-1 font-micro fw-bold" style="background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.35); font-size: 13px;">${data.room_number || 'N/A'}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end flex-shrink-0 ms-auto ms-sm-0">
                                    <div class="small text-secondary font-micro">Booking ID</div>
                                    <div class="fw-bold font-mono text-warning fs-6" style="letter-spacing: 0.5px;">${data.booking_number}</div>
                                </div>
                            </div>

                            <!-- Middle Row: Booking Details Bar -->
                            <div class="d-flex flex-wrap align-items-center gap-4 text-secondary small py-2 px-3 rounded-3" style="background: rgba(30, 41, 59, 0.7); border: 1px solid rgba(255, 255, 255, 0.05);">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-calendar3 text-indigo"></i>
                                    <div>
                                        <small class="d-block font-micro opacity-75">Check-in</small>
                                        <strong class="text-white small">${data.check_in_date || 'N/A'}</strong>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-calendar3 text-indigo"></i>
                                    <div>
                                        <small class="d-block font-micro opacity-75">Check-out</small>
                                        <strong class="text-white small">${data.check_out_date || 'N/A'}</strong>
                                    </div>
                                </div>
                                ${data.transaction_reference ? `
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-receipt text-warning"></i>
                                    <div>
                                        <small class="d-block font-micro opacity-75">Trans Ref</small>
                                        <strong class="text-warning small font-mono">${data.transaction_reference}</strong>
                                    </div>
                                </div>` : ''}
                                <div class="d-flex align-items-center gap-2 ms-auto">
                                    <i class="bi bi-tag text-emerald"></i>
                                    <div>
                                        <small class="d-block font-micro opacity-75">Total Amount</small>
                                        <strong class="text-emerald fw-bold fs-6">${data.formatted_amount || ''}</strong>
                                    </div>
                                </div>
                            </div>

                            <!-- Bottom Row: Actions -->
                            <div class="d-flex align-items-center justify-content-end gap-2 pt-1">
                                ${proofBtn}
                                <a href="/tenant/reservations-hotel" class="btn btn-sm rounded-pill px-4 py-2 font-micro fw-bold text-white shadow-sm d-inline-flex align-items-center gap-2" style="background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); border: none;">
                                    Review & Confirm <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        `;
                        listContainer.prepend(itemEl);
                    }
                }

                // 4. Render Simple & Clean Toast Alert Popup
                const toastContainer = document.getElementById('reverb-toast-container');
                if (toastContainer) {
                    const isHolding = data.payment_option === 'holding';
                    const proofBtn = data.payment_proof_url 
                        ? `<button type="button" class="btn btn-sm btn-info rounded-pill px-3 font-micro fw-bold text-dark me-2" onclick="previewPaymentProof('${data.payment_proof_url}', '${data.booking_number}', '${data.guest_name || 'Guest'}', '${data.transaction_reference || 'N/A'}', '${data.formatted_amount || ''}')">
                            <i class="bi bi-image"></i> View Proof
                           </button>`
                        : '';

                    const toastEl = document.createElement('div');
                    toastEl.className = 'toast show border-0 shadow-lg mb-3 rounded-4 text-white overflow-hidden animate__animated animate__fadeInRight';
                    toastEl.style.background = 'linear-gradient(135deg, #1e1b4b 0%, #0f172a 100%)';
                    toastEl.style.borderLeft = '5px solid #10b981 !important';
                    toastEl.style.width = 'min(380px, 90vw)';
                    toastEl.style.boxShadow = '0 10px 30px rgba(0,0,0,0.5) !important';
                    
                    toastEl.innerHTML = `
                        <div class="toast-header bg-transparent text-white border-0 d-flex justify-content-between align-items-center p-3 pb-1">
                            <strong class="me-auto text-emerald d-flex align-items-center gap-2">
                                <i class="bi bi-bell-fill text-warning"></i> New Hotel Reservation!
                            </strong>
                            <small class="text-secondary font-micro">Just now</small>
                            <button type="button" class="btn-close btn-close-white ms-2" onclick="this.closest('.toast').remove()"></button>
                        </div>
                        <div class="toast-body p-3 pt-1">
                            <div class="fw-bold text-white mb-1 fs-6">Guest: ${data.guest_name || 'Guest'} ${isHolding ? '<span class="badge bg-warning text-dark font-micro">50% Deposit</span>' : ''}</div>
                            <div class="small text-secondary mb-1">Room: <strong class="text-info">${data.room_number || 'N/A'}</strong> | Booking: <strong class="text-warning">${data.booking_number}</strong></div>
                            ${data.transaction_reference ? `<div class="small text-warning font-micro mb-1"><i class="bi bi-receipt"></i> Ref: ${data.transaction_reference}</div>` : ''}
                            <div class="small text-emerald fw-bold mb-2">${data.formatted_amount || ''}</div>
                            <div class="pt-2 border-top border-secondary border-opacity-20 d-flex justify-content-end align-items-center">
                                ${proofBtn}
                                <a href="/tenant/reservations-hotel" class="btn btn-sm btn-primary rounded-pill px-3 font-micro fw-bold">View Reservation &rarr;</a>
                            </div>
                        </div>
                    `;
                    toastContainer.appendChild(toastEl);
                    setTimeout(() => {
                        if (toastEl.parentNode) toastEl.remove();
                    }, 60000);
                }

                // 5. Append to Dropdown Notifications Menu
                const notifList = document.getElementById('reverb-notif-list');
                const noNotifMsg = document.getElementById('reverb-no-notif-msg');
                if (noNotifMsg) noNotifMsg.style.display = 'none';
                if (notifList) {
                    const item = document.createElement('a');
                    item.href = '/tenant/reservations-hotel';
                    item.className = 'list-group-item list-group-item-action border-0 py-2.5 px-3 d-flex align-items-start gap-2 text-decoration-none';
                    item.innerHTML = `
                        <div class="bg-warning bg-opacity-20 text-warning p-2 rounded-circle flex-shrink-0 mt-1">
                            <i class="bi bi-calendar-event font-micro"></i>
                        </div>
                        <div>
                            <div class="small fw-bold text-white">${data.guest_name || 'Guest'} reserved Room ${data.room_number || 'N/A'}</div>
                            <div class="font-micro text-secondary">#${data.booking_number} — ${data.formatted_amount || ''}</div>
                            <small class="font-micro text-warning">Pending Review ${data.payment_proof_url ? '📸 Proof Attached' : ''}</small>
                        </div>
                    `;
                    notifList.prepend(item);
                }
            };

            const receivedOrders = new Set();
            const handleStorefrontOrderPlaced = (data) => {
                const orderKey = data.id ? `order_${data.id}` : (data.order_number ? `ord_${data.order_number}` : null);
                if (orderKey && receivedOrders.has(orderKey)) {
                    console.log('⚠️ [REVERB ORDER EVENT] Suppressed duplicate order notification:', orderKey);
                    return;
                }
                if (orderKey) {
                    receivedOrders.add(orderKey);
                }

                console.log('🛍️ [REVERB STOREFRONT ORDER EVENT RECEIVED]', data);

                // 1. Play Order Chime Audio Sound 🔔
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(523.25, ctx.currentTime);
                    osc.frequency.exponentialRampToValueAtTime(1046.50, ctx.currentTime + 0.35);
                    gain.gain.setValueAtTime(0.4, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.6);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.6);
                } catch (e) { console.warn(e); }

                // 2. Request Browser Desktop Notification if supported
                if ("Notification" in window && Notification.permission === "granted") {
                    try {
                        new Notification(`🛍️ Oda Mpya Yameingia! (#${data.order_number || data.id})`, {
                            body: `Oda kutoka kwa ${data.customer_name || 'Mteja'} — TZS ${data.formatted_amount || data.total_amount}`,
                            icon: '/favicon.ico'
                        });
                    } catch (e) {}
                } else if ("Notification" in window && Notification.permission !== "denied") {
                    Notification.requestPermission();
                }

                // 3. Update Bell Badge & Orders Sidebar Badge Counter
                unreadCount++;
                updateBellBadge();

                const orderBadge = document.getElementById('externalOrdersBadgeCount') || document.getElementById('sf-orders-sidebar-badge');
                if (orderBadge) {
                    const current = Number.parseInt(orderBadge.innerText || '0', 10) || 0;
                    orderBadge.innerText = current + 1;
                    orderBadge.style.display = 'inline-block';
                }

                // 4. Render Top Pinned Banner Alert across ALL pages
                const topPinnedContainer = document.getElementById('reverb-top-pinned-notifications') || document.querySelector('.sf-content') || document.body;
                if (topPinnedContainer) {
                    const alertEl = document.createElement('div');
                    alertEl.className = 'alert alert-success border-success border-opacity-50 shadow-lg rounded-4 p-3.5 mb-3 animate__animated animate__bounceInDown';
                    alertEl.style.background = 'linear-gradient(135deg, #064e3b 0%, #0f172a 100%)';
                    alertEl.style.color = '#ffffff';
                    alertEl.style.zIndex = '9999';

                    const formattedAmt = data.formatted_amount ? data.formatted_amount : 'TZS ' + Number(data.total_amount || 0).toLocaleString();

                    alertEl.innerHTML = `
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-circle p-2 bg-success bg-opacity-25 text-success d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm" style="width: 48px; height: 48px;">
                                    <i class="bi bi-bag-check-fill fs-4 text-emerald"></i>
                                </div>
                                <div>
                                    <div class="fw-bold fs-6 text-white d-flex align-items-center gap-2 flex-wrap">
                                        <span class="badge bg-emerald text-white font-micro text-uppercase me-1">ODA MPYA YA MTANDAONI</span>
                                        <span>Oda kutoka kwa <strong class="text-warning">${data.customer_name || 'Mteja'}</strong></span>
                                    </div>
                                    <div class="small text-secondary font-micro mt-1 d-flex align-items-center gap-2 flex-wrap">
                                        <span>Namba ya Oda: <strong class="text-white">#${data.order_number || data.id}</strong></span>
                                        <span>—</span>
                                        <strong class="text-emerald fs-6">${formattedAmt}</strong>
                                        ${data.customer_phone ? `<span class="badge bg-info bg-opacity-20 text-info font-micro ms-1">📞 ${data.customer_phone}</span>` : ''}
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 ms-auto ms-sm-0">
                                <a href="/tenant/orders" class="btn btn-sm btn-success rounded-pill px-4 font-micro fw-bold shadow-sm d-inline-flex align-items-center gap-1" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none;">
                                    Angalia Oda <i class="bi bi-arrow-right"></i>
                                </a>
                                <button type="button" class="btn-close btn-close-white ms-2" onclick="this.closest('.alert').remove()"></button>
                            </div>
                        </div>
                    `;
                    topPinnedContainer.prepend(alertEl);
                }

                // 5. Render Toast Popup in corner
                const toastContainer = document.getElementById('reverb-toast-container');
                if (toastContainer) {
                    const formattedAmt = data.formatted_amount ? data.formatted_amount : 'TZS ' + Number(data.total_amount || 0).toLocaleString();
                    const toastEl = document.createElement('div');
                    toastEl.className = 'toast show border-0 shadow-lg mb-3 rounded-4 text-white overflow-hidden animate__animated animate__fadeInRight';
                    toastEl.style.background = 'linear-gradient(135deg, #064e3b 0%, #0f172a 100%)';
                    toastEl.style.borderLeft = '5px solid #10b981 !important';
                    toastEl.style.width = 'min(380px, 90vw)';

                    toastEl.innerHTML = `
                        <div class="toast-header bg-transparent text-white border-0 d-flex justify-content-between align-items-center p-3 pb-1">
                            <strong class="me-auto text-emerald d-flex align-items-center gap-2" style="color: #6ee7b7;">
                                <i class="bi bi-bag-fill text-success"></i> New Online Order
                            </strong>
                            <small class="text-secondary font-micro">Just now</small>
                            <button type="button" class="btn-close btn-close-white ms-2" onclick="this.closest('.toast').remove()"></button>
                        </div>
                        <div class="toast-body p-3 pt-1">
                            <div class="fw-bold text-white mb-1 fs-6">${data.customer_name || 'Customer'}</div>
                            <div class="small text-light opacity-90 mb-2">Order #${data.order_number || data.id} — ${formattedAmt}</div>
                            <div class="pt-2 border-top border-secondary border-opacity-20 d-flex justify-content-end align-items-center">
                                <a href="/tenant/orders" class="btn btn-sm btn-success rounded-pill px-3 font-micro fw-bold">Open Orders &rarr;</a>
                            </div>
                        </div>
                    `;
                    toastContainer.appendChild(toastEl);
                    setTimeout(() => {
                        if (toastEl.parentNode) toastEl.remove();
                    }, 12000);
                }

                // 6. Append to Dropdown Notifications Menu
                const notifList = document.getElementById('reverb-notif-list');
                const noNotifMsg = document.getElementById('reverb-no-notif-msg');
                if (noNotifMsg) noNotifMsg.style.display = 'none';
                if (notifList) {
                    const formattedAmt = data.formatted_amount ? data.formatted_amount : 'TZS ' + Number(data.total_amount || 0).toLocaleString();
                    const item = document.createElement('a');
                    item.href = '/tenant/orders';
                    item.className = 'list-group-item list-group-item-action border-0 py-2.5 px-3 d-flex align-items-start gap-2 text-decoration-none';
                    item.innerHTML = `
                        <div class="bg-success bg-opacity-20 text-success p-2 rounded-circle flex-shrink-0 mt-1">
                            <i class="bi bi-bag-fill font-micro"></i>
                        </div>
                        <div>
                            <div class="small fw-bold text-white">${data.customer_name || 'Customer'} placed Order #${data.order_number || data.id}</div>
                            <div class="font-micro text-secondary">${formattedAmt}</div>
                            <small class="font-micro text-emerald">New Storefront Order</small>
                        </div>
                    `;
                    notifList.prepend(item);
                }
            };

            let globalRingtoneAudioCtx = null;
            let globalRingtoneInterval = null;

            const playIncomingRingtone = () => {
                if (globalRingtoneInterval) return;
                globalRingtoneInterval = setInterval(() => {
                    try {
                        const ctx = new (window.AudioContext || window.webkitAudioContext)();
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(800, ctx.currentTime);
                        osc.frequency.exponentialRampToValueAtTime(1200, ctx.currentTime + 0.3);
                        gain.gain.setValueAtTime(0.4, ctx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.45);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start();
                        osc.stop(ctx.currentTime + 0.45);
                    } catch (e) { console.warn(e); }
                }, 1000);
            };

            const stopIncomingRingtone = () => {
                if (globalRingtoneInterval) {
                    clearInterval(globalRingtoneInterval);
                    globalRingtoneInterval = null;
                }
            };

            const handleIncomingVoiceCall = (data) => {
                console.log('📞 [REVERB VOICE CALL RINGING]', data);
                playIncomingRingtone();

                // 1. Render Top Pinned Banner
                const topPinnedContainer = document.getElementById('reverb-top-pinned-notifications') || document.querySelector('.container-fluid');
                if (topPinnedContainer) {
                    let existingCallAlert = document.getElementById('reverb-incoming-call-alert');
                    if (!existingCallAlert) {
                        existingCallAlert = document.createElement('div');
                        existingCallAlert.id = 'reverb-incoming-call-alert';
                        existingCallAlert.className = 'alert alert-success border-success shadow-lg rounded-4 p-3 mb-3 animate__animated animate__pulse animate__infinite';
                        existingCallAlert.style.background = 'linear-gradient(135deg, #0f172a 0%, #064e3b 100%)';
                        existingCallAlert.style.color = '#ffffff';
                        existingCallAlert.style.borderLeft = '6px solid #10b981 !important';
                        existingCallAlert.style.zIndex = '9999';

                        topPinnedContainer.prepend(existingCallAlert);
                    }

                    existingCallAlert.innerHTML = `
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-circle p-2 bg-success bg-opacity-25 text-success d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm" style="width: 50px; height: 50px;">
                                    <i class="bi bi-telephone-inbound-fill fs-4 text-emerald animate__animated animate__tada animate__infinite"></i>
                                </div>
                                <div>
                                    <div class="fw-bold fs-5 text-white d-flex align-items-center gap-2 flex-wrap">
                                        <span class="badge bg-danger text-white font-micro text-uppercase me-1">INCOMING VOICE CALL</span>
                                        <span>Room <strong class="text-warning">${data.room_number || 'Guest'}</strong></span>
                                    </div>
                                    <div class="small text-secondary font-micro mt-1">
                                        Caller: <strong class="text-white">${data.caller_name || 'Room Guest'}</strong>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 ms-auto ms-sm-0">
                                <button type="button" class="btn btn-success btn-lg rounded-pill px-4 font-micro fw-bold shadow-lg d-inline-flex align-items-center gap-2" onclick="answerGlobalCall('${data.call_uuid}', '${data.room_number || 'Guest'}', '${data.caller_name || 'Guest'}')">
                                    <i class="bi bi-telephone-fill"></i> ANSWER CALL
                                </button>
                                <button type="button" class="btn btn-outline-danger btn-lg rounded-pill px-3 font-micro fw-bold text-white" onclick="declineGlobalCall('${data.call_uuid}')">
                                    <i class="bi bi-telephone-x-fill"></i> DECLINE
                                </button>
                            </div>
                        </div>
                    `;
                }
            };

            const handleVoiceCallEnd = (data) => {
                console.log('📞 [REVERB VOICE CALL ENDED/DECLINED]', data);
                stopIncomingRingtone();
                const existingCallAlert = document.getElementById('reverb-incoming-call-alert');
                if (existingCallAlert) existingCallAlert.remove();
                teardownGlobalCall();
            };

            const tenantVoiceCallBaseUrl = `${window.location.origin}/tenant/voice-calls`;

            window.declineGlobalCall = function(uuid) {
                stopIncomingRingtone();
                const existingCallAlert = document.getElementById('reverb-incoming-call-alert');
                if (existingCallAlert) existingCallAlert.remove();

                if (uuid) {
                    fetch(`${tenantVoiceCallBaseUrl}/${uuid}/decline`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        }
                    }).catch(err => console.error(err));
                }
            };

            let globalLiveKitRoom = null;
            let globalTimerInterval = null;

            window.answerGlobalCall = function(uuid, roomNumber, callerName) {
                stopIncomingRingtone();
                const alertEl = document.getElementById('reverb-incoming-call-alert');
                if (alertEl) alertEl.remove();

                if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                    navigator.mediaDevices.getUserMedia({ audio: true })
                        .then(tempStream => tempStream.getTracks().forEach(t => t.stop()))
                        .catch(err => console.warn('Microphone permission gesture:', err));
                }

                fetch(`${tenantVoiceCallBaseUrl}/${uuid}/answer`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }
                })
                .then(async res => {
                    const contentType = res.headers.get('content-type') || '';
                    const data = contentType.includes('application/json') ? await res.json() : {};
                    if (!res.ok) {
                        throw new Error(data.message || `Answer request failed with HTTP ${res.status}.`);
                    }
                    return data;
                })
                .then(data => {
                    if (data.token && data.livekit_url && data.livekit_room_name) {
                        connectGlobalLiveKitCall(uuid, roomNumber, data.token, data.livekit_url, data.livekit_room_name);
                    } else if (data.call || data.success) {
                        fetchTokenAndConnect(uuid, roomNumber);
                    } else if (data.message) {
                        alert(data.message);
                    }
                })
                .catch(err => {
                    console.error('Error answering call:', err);
                    alert(err.message || 'Unable to answer call.');
                });
            };

            function fetchTokenAndConnect(uuid, roomNumber) {
                fetch(`${tenantVoiceCallBaseUrl}/${uuid}/token`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }
                })
                .then(r => r.json())
                .then(data => {
                    if (data.token) {
                        connectGlobalLiveKitCall(uuid, roomNumber, data.token, data.livekit_url || 'ws://192.168.220.223:7880', data.livekit_room_name);
                    }
                })
                .catch(e => console.error(e));
            }

            function connectGlobalLiveKitCall(uuid, roomNumber, token, livekitUrl, roomName) {
                teardownGlobalCall();

                let modalEl = document.getElementById('global-active-call-modal');
                if (!modalEl) {
                    modalEl = document.createElement('div');
                    modalEl.id = 'global-active-call-modal';
                    modalEl.style.cssText = 'position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(9, 14, 26, 0.97); z-index: 99999; display: flex; align-items: center; justify-content: center; color: #ffffff; font-family: sans-serif;';
                    document.body.appendChild(modalEl);
                }

                modalEl.innerHTML = `
                    <div style="background: #0f172a; border: 1px solid #10b981; border-radius: 20px; padding: 30px; width: 90%; max-width: 360px; text-align: center; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);">
                        <div style="font-size: 0.72rem; color: #10b981; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 15px;">Active Voice Call</div>
                        <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-4" style="width: 90px; height: 90px; background: linear-gradient(135deg, #059669 0%, #10b981 100%); shadow: 0 0 20px rgba(16, 185, 129, 0.4);">
                            <i class="bi bi-telephone-fill text-white fs-1"></i>
                        </div>
                        <h4 class="fw-bold mb-1 text-white">Room ${roomNumber}</h4>
                        <p class="text-white-50 small mb-3">Voice Call Connected</p>
                        
                        <div id="globalCallTimer" style="font-size: 1.6rem; font-weight: 700; letter-spacing: 1px; color: #10b981; margin: 15px 0;">00:00</div>
                        
                        <div class="d-flex align-items-center justify-content-center gap-3">
                            <button type="button" id="globalMuteBtn" class="btn btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; border-color: rgba(255,255,255,0.2);">
                                <i id="globalMuteIcon" class="bi bi-mic-fill text-white fs-5"></i>
                            </button>
                            <button type="button" class="btn rounded-circle d-flex align-items-center justify-content-center" style="width: 54px; height: 54px; background: #ef4444; border: none; cursor: pointer;" onclick="endGlobalActiveCall('${uuid}')">
                                <i class="bi bi-telephone-x-fill text-white fs-4"></i>
                            </button>
                        </div>
                    </div>
                `;

                let seconds = 0;
                globalTimerInterval = setInterval(() => {
                    seconds++;
                    const timerEl = document.getElementById('globalCallTimer');
                    if (timerEl) {
                        const m = String(Math.floor(seconds / 60)).padStart(2, '0');
                        const s = String(seconds % 60).padStart(2, '0');
                        timerEl.innerText = `${m}:${s}`;
                    }
                }, 1000);

                let isGlobalMuted = false;
                const muteBtn = document.getElementById('globalMuteBtn');
                const muteIcon = document.getElementById('globalMuteIcon');
                if (muteBtn) {
                    muteBtn.addEventListener('click', () => {
                        isGlobalMuted = !isGlobalMuted;
                        if (globalLiveKitRoom && globalLiveKitRoom.localParticipant) {
                            globalLiveKitRoom.localParticipant.setMicrophoneEnabled(!isGlobalMuted);
                        }
                        if (isGlobalMuted) {
                            muteBtn.classList.add('btn-danger');
                            muteBtn.classList.remove('btn-outline-secondary');
                            if (muteIcon) muteIcon.className = 'bi bi-mic-mute-fill text-white fs-5';
                        } else {
                            muteBtn.classList.add('btn-outline-secondary');
                            muteBtn.classList.remove('btn-danger');
                            if (muteIcon) muteIcon.className = 'bi bi-mic-fill text-white fs-5';
                        }
                    });
                }

                if (typeof LiveKitClient !== 'undefined') {
                    try {
                        const room = new LiveKitClient.Room({ adaptiveStream: false, dynacast: false });
                        globalLiveKitRoom = room;

                        room.on(LiveKitClient.RoomEvent.TrackSubscribed, (track) => {
                            if (track.kind === 'audio') {
                                console.log('[LiveKit Global Staff] Remote audio subscribed');
                                const el = track.attach();
                                el.autoplay = true;
                                el.playsInline = true;
                                el.volume = 1;
                                document.body.appendChild(el);

                                if (window.AudioContext || window.webkitAudioContext) {
                                    const actx = new (window.AudioContext || window.webkitAudioContext)();
                                    if (actx.state === 'suspended') {
                                        actx.resume();
                                    }
                                }

                                el.play?.().catch((e) => console.warn('Audio play error:', e));
                            }
                        });

                        room.on(LiveKitClient.RoomEvent.Disconnected, () => {
                            teardownGlobalCall();
                        });

                        room.connect(livekitUrl, token).then(() => {
                            room.localParticipant.setMicrophoneEnabled(true).then((micPublication) => {
                                console.log('[LiveKit Global Staff] Microphone published:', Boolean(micPublication));
                            }).catch((micErr) => {
                                console.warn('[LiveKit Global Staff] Microphone enable warning:', micErr);
                            });
                        }).catch(err => {
                            console.error('LiveKit connection error:', err);
                            endGlobalCallOnServer(uuid);
                            teardownGlobalCall();
                            alert(`Unable to connect to LiveKit Audio Server (${livekitUrl}). Please ensure LIVEKIT_URL in .env points to an active LiveKit instance.`);
                        });
                    } catch (e) {
                        console.error('LiveKit error:', e);
                        endGlobalCallOnServer(uuid);
                        teardownGlobalCall();
                    }
                }
            }

            window.endGlobalActiveCall = function(uuid) {
                teardownGlobalCall();
                endGlobalCallOnServer(uuid);
            };

            function endGlobalCallOnServer(uuid) {
                if (uuid) {
                    fetch(`${tenantVoiceCallBaseUrl}/${uuid}/end`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        }
                    }).catch(e => console.error(e));
                }
            }

            function teardownGlobalCall() {
                if (globalTimerInterval) {
                    clearInterval(globalTimerInterval);
                    globalTimerInterval = null;
                }
                if (globalLiveKitRoom) {
                    try { globalLiveKitRoom.disconnect(); } catch (e) {}
                    globalLiveKitRoom = null;
                }
                const modalEl = document.getElementById('global-active-call-modal');
                if (modalEl) modalEl.remove();
            }

            const channelsToListen = ['hotel-reservations', 'hotel-room-service', 'storefront-orders'];
            if (businessId && businessId !== 'hotel-reservations') {
                channelsToListen.push(`hotel-reservations.${businessId}`);
                channelsToListen.push(`hotel-room-service.${businessId}`);
                channelsToListen.push(`storefront-orders.${businessId}`);
                channelsToListen.push(`business.${businessId}.voice-calls`);
                const branchId = "{{ auth()->user()->branch_id ?? '' }}";
                if (branchId) {
                    channelsToListen.push(`storefront-orders.${businessId}.${branchId}`);
                    channelsToListen.push(`business.${businessId}.branch.${branchId}.voice-calls`);
                }
            }

            channelsToListen.forEach(cName => {
                window.Echo.channel(cName)
                  .listen('.StorefrontOrderPlaced', handleStorefrontOrderPlaced)
                  .listen('StorefrontOrderPlaced', handleStorefrontOrderPlaced)
                  .listen('App\\Events\\StorefrontOrderPlaced', handleStorefrontOrderPlaced)
                  .listen('.App\\Events\\StorefrontOrderPlaced', handleStorefrontOrderPlaced)
                  .listen('.NewReservationEvent', handleNewReservation)
                  .listen('NewReservationEvent', handleNewReservation)
                  .listen('App\\Events\\NewReservationEvent', handleNewReservation)
                  .listen('.NewRoomServiceRequestEvent', handleNewRoomServiceRequest)
                  .listen('NewRoomServiceRequestEvent', handleNewRoomServiceRequest)
                  .listen('App\\Events\\NewRoomServiceRequestEvent', handleNewRoomServiceRequest)
                  .listen('.MessageSent', handleNewChatMessage)
                  .listen('MessageSent', handleNewChatMessage)
                  .listen('App\\Events\\Chat\\MessageSent', handleNewChatMessage)
                  .listen('.App\\Events\\Chat\\MessageSent', handleNewChatMessage)
                  .listen('.VoiceCallRinging', handleIncomingVoiceCall)
                  .listen('VoiceCallRinging', handleIncomingVoiceCall)
                  .listen('App\\Events\\VoiceCall\\VoiceCallRinging', handleIncomingVoiceCall)
                  .listen('.VoiceCallEnded', handleVoiceCallEnd)
                  .listen('VoiceCallEnded', handleVoiceCallEnd)
                  .listen('App\\Events\\VoiceCall\\VoiceCallEnded', handleVoiceCallEnd)
                  .listen('.VoiceCallDeclined', handleVoiceCallEnd)
                  .listen('VoiceCallDeclined', handleVoiceCallEnd)
                  .listen('App\\Events\\VoiceCall\\VoiceCallDeclined', handleVoiceCallEnd)
                  .listen('.VoiceCallCancelled', handleVoiceCallEnd)
                  .listen('VoiceCallCancelled', handleVoiceCallEnd)
                  .listen('App\\Events\\VoiceCall\\VoiceCallCancelled', handleVoiceCallEnd);
                console.log('✅ [REVERB ECHO] Listening on channel:', cName);
            });

            // Periodic auto-sync fallback polling for unread orders
            let lastSeenOrderId = null;
            function checkUnreadOrdersCount() {
                if (document.hidden) return;
                fetch('/tenant/orders/unread-count', {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                    .then(res => res.ok ? res.json() : null)
                    .then(data => {
                        if (data && typeof data.unread_count !== 'undefined') {
                            const count = data.unread_count;
                            const orderBadge = document.getElementById('externalOrdersBadgeCount') || document.getElementById('sf-orders-sidebar-badge');
                            if (orderBadge) {
                                orderBadge.innerText = count;
                                orderBadge.style.display = count > 0 ? 'inline-block' : 'none';
                            }

                            if (data.latest_order && data.latest_order.id) {
                                if (lastSeenOrderId !== null && lastSeenOrderId !== data.latest_order.id) {
                                    console.log('🛍️ [ORDER AUTO-SYNC POLLED NEW ORDER]', data.latest_order);
                                    handleStorefrontOrderPlaced(data.latest_order);
                                }
                                lastSeenOrderId = data.latest_order.id;
                            }
                        }
                    })
                    .catch(() => {});
            }
            setTimeout(() => {
                checkUnreadOrdersCount();
                setInterval(checkUnreadOrdersCount, 15000);
            }, 6000);

            // Periodic auto-sync fallback polling for unread chat count (only when chat UI exists)
            function checkUnreadChatCount() {
                if (document.hidden) return;
                const chatFabBadge = document.getElementById('sf-chat-unread-badge');
                const sidebarBadge = document.getElementById('sf-chat-sidebar-badge');
                if (!chatFabBadge && !sidebarBadge) return;

                fetch('/tenant/chat-center/unread-count', {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                    .then(res => res.ok ? res.json() : null)
                    .then(data => {
                        if (data && typeof data.unread_count !== 'undefined') {
                            const count = data.unread_count;
                            const chatFabBtn = document.querySelector('#sfFloatingChatbot .sf-floating-chatbot-btn');

                            if (chatFabBadge) {
                                chatFabBadge.innerText = count;
                                chatFabBadge.style.display = count > 0 ? 'inline-flex' : 'none';
                            }
                            if (sidebarBadge) {
                                sidebarBadge.innerText = count;
                                sidebarBadge.style.display = count > 0 ? 'inline-block' : 'none';
                            }
                            if (chatFabBtn) {
                                if (count > 0) {
                                    chatFabBtn.classList.add('has-new-message');
                                } else {
                                    chatFabBtn.classList.remove('has-new-message');
                                }
                            }
                        }
                    })
                    .catch(() => {});
            }
            if (document.getElementById('sf-chat-unread-badge') || document.getElementById('sf-chat-sidebar-badge')) {
                setTimeout(() => {
                    checkUnreadChatCount();
                    setInterval(checkUnreadChatCount, 15000);
                }, 7000);
            }
        }
    })();

    // Payment Proof Lightbox Modal Launcher
    window.previewPaymentProof = function(url, bookingNum, guestName, refCode, amount) {
        console.log('🔍 [PREVIEW PROOF]', { url, bookingNum, guestName, refCode, amount });
        const imgEl = document.getElementById('modalPaymentProofImg');
        const refEl = document.getElementById('modalPaymentProofBookingRef');
        const guestEl = document.getElementById('modalPaymentProofGuest');
        const transEl = document.getElementById('modalPaymentProofTransCode');
        const amountEl = document.getElementById('modalPaymentProofAmount');
        const linkEl = document.getElementById('modalPaymentProofDownload');

        if (imgEl) imgEl.src = url || '';
        if (refEl) refEl.innerText = bookingNum || 'N/A';
        if (guestEl) guestEl.innerText = guestName || 'Guest';
        if (transEl) transEl.innerText = refCode || 'N/A';
        if (amountEl) amountEl.innerText = amount || '';
        if (linkEl) linkEl.href = url || '#';

        const modalEl = document.getElementById('modalViewPaymentProof');
        if (!modalEl) {
            if (url) window.open(url, '_blank');
            return;
        }

        try {
            if (window.bootstrap && window.bootstrap.Modal) {
                const bsModal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
                bsModal.show();
            } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
                bsModal.show();
            } else if (typeof $ !== 'undefined' && $.fn && $.fn.modal) {
                $(modalEl).modal('show');
            } else if (url) {
                window.open(url, '_blank');
            }
        } catch (err) {
            console.error('Error showing payment proof modal:', err);
            if (url) window.open(url, '_blank');
        }
    };
</script>
