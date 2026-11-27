@once
<style>
    .sf-support-widget {
        position: relative;
        width: 100%;
        z-index: 1050;
        font-family: inherit;
    }
    .sf-support-toggle {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        width: 100%;
        min-height: 44px;
        padding: 10px 14px;
        border: 1px solid rgba(255, 255, 255, .25);
        border-radius: 12px;
        background: linear-gradient(135deg, #0d9488, #047857);
        color: #fff;
        box-shadow: 0 4px 16px rgba(4, 120, 87, .22);
        font-size: 13.5px;
        font-weight: 600;
        cursor: pointer;
        list-style: none;
        transition: box-shadow .2s, transform .2s;
    }
    .sf-support-toggle::-webkit-details-marker { display: none; }
    .sf-support-toggle:hover { transform: translateY(-1px); box-shadow: 0 6px 22px rgba(4, 120, 87, .32); }
    .sf-support-widget :is(summary, a):focus-visible { outline: 3px solid #38bdf8; outline-offset: 3px; }
    .sf-support-toggle svg { width: 20px; height: 20px; flex-shrink: 0; }
    .sf-support-panel {
        position: fixed;
        bottom: 76px;
        left: 14px;
        width: 300px;
        max-width: calc(100vw - 28px);
        padding: 20px;
        border: 1px solid var(--bs-border-color, #e2e8f0);
        border-radius: 18px;
        background: var(--bs-body-bg, #fff);
        color: var(--bs-body-color, #1e293b);
        box-shadow: 0 14px 42px rgba(15, 23, 42, .24);
        z-index: 1065;
    }
    html[data-bs-theme="dark"] .sf-support-panel {
        background: #0f172a;
        border-color: #1e293b;
        color: #f8fafc;
        box-shadow: 0 16px 48px rgba(0, 0, 0, .55);
    }
    .sf-support-panel strong { display: block; font-size: 16px; margin-bottom: 6px; }
    .sf-support-panel p { margin: 0 0 14px; color: var(--bs-secondary-color, #64748b); font-size: 13px; line-height: 1.55; }
    .sf-support-phone {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 11px 14px;
        margin-top: 8px;
        border-radius: 12px;
        background: rgba(13, 148, 136, .09);
        color: var(--bs-body-color, #1e293b);
        text-decoration: none;
        font-size: 15px;
        font-weight: 600;
        letter-spacing: .3px;
    }
    .sf-support-phone:hover { background: rgba(13, 148, 136, .17); color: var(--bs-body-color, #1e293b); }
    .sf-support-phone svg { width: 20px; height: 20px; color: #0d9488; flex-shrink: 0; }
    .sf-support-phone span { display: flex; flex: 1; flex-direction: column; gap: 2px; letter-spacing: 0; }
    .sf-support-phone small { font-size: 12px; font-weight: 400; letter-spacing: .4px; opacity: .85; }
    .sf-support-whatsapp { background: #15803d; color: #fff; }
    .sf-support-whatsapp:hover { background: #166534; color: #fff; }
    .sf-support-whatsapp svg { color: #fff; }
    .sf-support-phone .sf-support-arrow { width: 16px; height: 16px; opacity: .7; }
    body.sf-collapsed .sf-support-toggle {
        padding: 10px 0;
        border-radius: 10px;
    }
    body.sf-collapsed .sf-support-toggle span {
        display: none;
    }
    @media (max-width: 991.98px) {
        body.sf-collapsed .sf-support-toggle {
            padding: 10px 14px;
        }
        body.sf-collapsed .sf-support-toggle span {
            display: inline;
        }
    }
    @media print {
        .sf-support-widget, .sf-sidebar-footer { display: none !important; }
    }
    @media (prefers-reduced-motion: reduce) {
        .sf-support-toggle { transition: none; }
        .sf-support-toggle:hover { transform: none; }
    }
</style>

<details class="sf-support-widget" id="sfSupportWidget">
    <summary class="sf-support-toggle" aria-label="{{ __('messages.need_help') }}" aria-controls="sfSupportPanel" title="{{ __('messages.need_help') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M4 14v-3a8 8 0 0 1 16 0v3M4 11H3a1 1 0 0 0-1 1v4a1 1 0 0 0 1 1h3v-6H4Zm16 0h1a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-3v-6h2Zm0 6v1a3 3 0 0 1-3 3h-3"/>
            <path d="M11 20h3v2h-3z"/>
        </svg>
        <span>{{ __('messages.need_help') }}</span>
    </summary>
    <div class="sf-support-panel" id="sfSupportPanel">
        <strong>{{ __('messages.contact_support') }}</strong>
        <p>{{ __('messages.contact_support_desc') }}</p>
        <a class="sf-support-phone sf-support-whatsapp" href="https://wa.me/255676853492" target="_blank" rel="noopener noreferrer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 11.5a9 9 0 0 1-13.4 7.9L3 21l1.6-4.6A9 9 0 1 1 21 11.5Z"/>
                <path d="m8 7 2 3-1 1a9 9 0 0 0 4 4l1-1 3 2c-1 3-4 1-6-1s-5-5-3-8Z"/>
            </svg>
            <span>WhatsApp<small>0676853492</small></span>
            <svg class="sf-support-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg>
        </a>
        <a class="sf-support-phone" href="tel:0622080947">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m7 3 3 5-2 2a15 15 0 0 0 6 6l2-2 5 3v3a1 1 0 0 1-1 1C10.6 21 3 13.4 3 4a1 1 0 0 1 1-1h3Z"/>
            </svg>
            <span>{{ __('messages.call_support') }}<small>0622080947</small></span>
        </a>
    </div>
</details>
<script>
    (() => {
        const widget = document.getElementById('sfSupportWidget');
        document.addEventListener('click', (event) => {
            if (widget.open && !widget.contains(event.target)) widget.open = false;
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && widget.open) {
                widget.open = false;
                widget.querySelector('summary').focus();
            }
        });
    })();
</script>
@endonce
