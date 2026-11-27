<style>
    :root {
        --sf-primary: #1264f4;
        --sf-primary-soft: #edf4ff;
        --sf-success: #08a66c;
        --sf-text: #101828;
        --sf-muted: #667085;
        --sf-line: #e6ebf2;
        --sf-page: #f8fafc;
        --sf-sidebar: 240px;
        --sf-topbar: 72px;
    }

    * { box-sizing: border-box; }
    body {
        margin: 0;
        min-height: 100vh;
        overflow-x: hidden;
        color: var(--sf-text);
        background: var(--sf-page);
        font-family: Inter, system-ui, -apple-system, sans-serif;
        font-size: 14px;
    }

    a { color: inherit; }
    .sf-shell { min-height: 100vh; }

    .sf-sidebar {
        position: fixed;
        inset: 0 auto 0 0;
        z-index: 1040;
        width: var(--sf-sidebar);
        display: flex;
        flex-direction: column;
        background: #fff;
        border-right: 1px solid var(--sf-line);
        transition: width .25s ease, transform .25s ease;
    }

    .sf-brand {
        height: var(--sf-topbar);
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 0 22px;
        text-decoration: none;
        border-bottom: 1px solid var(--sf-line);
        white-space: nowrap;
        overflow: hidden;
    }

    .sf-brand-mark {
        flex: 0 0 38px;
        width: 38px;
        height: 38px;
        display: grid;
        place-items: center;
        border-radius: 10px;
        color: #00a978;
        background: #e8faf5;
        font-size: 21px;
    }

    .sf-brand-name { font-size: 18px; font-weight: 800; letter-spacing: -.7px; }
    .sf-brand-name span { color: var(--sf-success); }

    .sf-nav { flex: 1; overflow-y: auto; overflow-x: hidden; padding: 14px 12px 24px; }
    .sf-nav::-webkit-scrollbar { width: 5px; height: 0; }
    .sf-nav::-webkit-scrollbar-thumb { background: #dbe3ee; border-radius: 10px; }
    .sf-nav-label {
        padding: 16px 11px 7px;
        color: #98a2b3;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .09em;
        text-transform: uppercase;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .sf-nav-link {
        min-height: 40px;
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 3px;
        padding: 8px 11px;
        color: #475467;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 500;
        white-space: nowrap;
        overflow: hidden;
        transition: .18s ease;
    }

    .sf-nav-link > span {
        flex: 1;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .sf-nav-link i { flex: 0 0 20px; width: 20px; text-align: center; font-size: 17px; }
    .sf-nav-link:hover { color: var(--sf-primary); background: #f5f8ff; }
    .sf-nav-link.active { color: var(--sf-primary); background: var(--sf-primary-soft); font-weight: 700; }
    .sf-nav-badge { flex-shrink: 0; margin-left: auto; padding: 3px 7px; border-radius: 999px; color: #7447ea; background: #f1ecff; font-size: 9px; font-weight: 800; }
    .sf-nav-badge.sf-badge-danger { color: #ffffff !important; background: #ef4444 !important; box-shadow: 0 0 8px rgba(239, 68, 68, 0.35); }
    .sf-nav-badge.sf-badge-warning { color: #ffffff !important; background: #f59e0b !important; }
    #guest-qr-nav-badge { color: #ffffff; background: #ef4444; box-shadow: 0 0 10px rgba(239, 68, 68, 0.45); }

    .sf-nav-submenu {
        position: relative;
        padding-left: 10px;
        margin: 4px 0 8px 20px;
        border-left: 1.5px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        gap: 3px;
        transition: all 0.25s ease;
    }
    .sf-nav-submenu .sf-nav-link {
        position: relative;
        min-height: 36px;
        padding: 6px 10px;
        font-size: 13px;
        font-weight: 500;
        border-radius: 8px;
        margin-bottom: 0;
        color: #64748b;
        overflow: visible;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .sf-nav-section-header {
        padding: 10px 8px 3px 6px;
        font-size: 9px;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #94a3b8;
        display: flex;
        align-items: center;
        gap: 6px;
        user-select: none;
        pointer-events: none;
    }
    .sf-nav-section-header::after {
        content: '';
        flex: 1;
        height: 1px;
        background: #e2e8f0;
    }
    body.sf-collapsed .sf-nav-section-header {
        display: none !important;
    }
    .sf-nav-submenu .sf-nav-link::before {
        content: '';
        position: absolute;
        left: -11.5px;
        top: 50%;
        transform: translateY(-50%) scaleY(0);
        width: 2.5px;
        height: 18px;
        border-radius: 99px;
        background: var(--sf-primary);
        transition: transform 0.2s ease;
    }
    .sf-nav-submenu .sf-nav-link i {
        font-size: 14px;
        flex: 0 0 18px;
        width: 18px;
        color: #94a3b8;
        transition: color 0.2s ease;
    }
    .sf-nav-submenu .sf-nav-link:hover {
        color: #0f172a;
        background: #f8fafc;
    }
    .sf-nav-submenu .sf-nav-link:hover i {
        color: var(--sf-primary);
    }
    .sf-nav-submenu .sf-nav-link.active {
        color: var(--sf-primary);
        background: var(--sf-primary-soft);
        font-weight: 600;
    }
    .sf-nav-submenu .sf-nav-link.active i {
        color: var(--sf-primary);
    }
    .sf-nav-submenu .sf-nav-link.active::before {
        transform: translateY(-50%) scaleY(1);
    }
    .sf-nav-link[data-bs-toggle="collapse"] {
        cursor: pointer;
    }
    .sf-nav-link[data-bs-toggle="collapse"].active {
        color: #0f172a;
        background: #f8fafc;
        font-weight: 700;
    }
    .sf-nav-link[data-bs-toggle="collapse"].active > i:first-child {
        color: var(--sf-primary);
    }
    .sf-nav-link[data-bs-toggle="collapse"] .chevron-icon {
        margin-left: auto;
        flex: 0 0 16px;
        width: 16px;
        transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        font-size: 11px;
        color: #94a3b8;
    }
    .sf-nav-link[data-bs-toggle="collapse"][aria-expanded="true"] .chevron-icon {
        transform: rotate(90deg);
        color: var(--sf-primary);
    }
    
    /* Smooth Cascade Slide-in animation when expanded */
    .collapse.show .sf-nav-submenu .sf-nav-link {
        animation: sfSubmenuSlideIn 0.25s cubic-bezier(0.16, 1, 0.3, 1) both;
    }
    
    @keyframes sfSubmenuSlideIn {
        from {
            opacity: 0;
            transform: translateX(-6px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    
    .collapse.show .sf-nav-submenu .sf-nav-link:nth-child(1) { animation-delay: 0.03s; }
    .collapse.show .sf-nav-submenu .sf-nav-link:nth-child(2) { animation-delay: 0.06s; }
    .collapse.show .sf-nav-submenu .sf-nav-link:nth-child(3) { animation-delay: 0.09s; }
    .collapse.show .sf-nav-submenu .sf-nav-link:nth-child(4) { animation-delay: 0.12s; }
    .collapse.show .sf-nav-submenu .sf-nav-link:nth-child(5) { animation-delay: 0.15s; }
    
    body.sf-collapsed .sf-nav-link .chevron-icon {
        display: none;
    }
    body.sf-collapsed .sf-nav-submenu {
        display: none !important;
    }

    .sf-sidebar-footer { padding: 12px 14px; border-top: 1px solid var(--sf-line); flex-shrink: 0; }
    .sf-help-card { padding: 14px; border: 1px solid var(--sf-line); border-radius: 12px; background: #fbfcff; }
    .sf-help-card strong, .sf-help-card small { display: block; }
    .sf-help-card small { margin-top: 5px; color: var(--sf-muted); line-height: 1.5; }

    .sf-topbar {
        position: fixed;
        top: 0;
        right: 0;
        left: var(--sf-sidebar);
        z-index: 1030;
        height: var(--sf-topbar);
        display: flex;
        align-items: center;
        gap: 20px;
        padding: 0 28px;
        background: rgba(255,255,255,.96);
        border-bottom: 1px solid var(--sf-line);
        backdrop-filter: blur(12px);
        transition: left .25s ease;
    }

    .sf-icon-btn {
        flex: 0 0 40px;
        width: 40px;
        height: 40px;
        display: grid;
        place-items: center;
        padding: 0;
        color: #475467;
        background: transparent;
        border: 0;
        border-radius: 9px;
        font-size: 19px;
    }
    .sf-icon-btn:hover { color: var(--sf-primary); background: #f2f5f9; }

    .sf-search {
        width: min(500px, 43vw);
        height: 42px;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 0 13px;
        color: #98a2b3;
        background: #fff;
        border: 1px solid #dfe5ed;
        border-radius: 9px;
        box-shadow: 0 1px 3px rgba(16,24,40,.03);
    }
    .sf-search input { flex: 1; min-width: 0; border: 0; outline: 0; color: var(--sf-text); background: transparent; }
    .sf-search input::placeholder { color: #98a2b3; }
    .sf-search kbd { padding: 3px 7px; color: #667085; background: #f2f4f7; border: 1px solid #eaecf0; border-radius: 5px; box-shadow: none; font: 11px Inter; }

    .sf-top-actions { display: flex; align-items: center; gap: 8px; margin-left: auto; }
    .sf-notification { position: relative; }
    .sf-notification-count { position: absolute; top: 3px; right: 2px; min-width: 16px; height: 16px; display: grid; place-items: center; padding: 0 4px; color: #fff; background: #ef3340; border: 2px solid #fff; border-radius: 999px; font-size: 8px; font-weight: 800; }
    .sf-notification-menu { width: min(430px, 92vw); padding: 0; overflow: hidden; border-radius: 18px; }
    .sf-notification-head { padding: 14px 16px; border-bottom: 1px solid var(--sf-line); background: linear-gradient(180deg, #ffffff, #f8fafc); }
    .sf-notification-title { color: var(--sf-text); font-size: 14px; font-weight: 850; }
    .sf-notification-subtitle { color: var(--sf-muted); font-size: 11px; font-weight: 650; }
    .sf-notification-section { padding: 10px 12px 6px; color: var(--sf-muted); font-size: 10px; font-weight: 850; letter-spacing: .06em; text-transform: uppercase; }
    .sf-notification-list { max-height: 390px; overflow-y: auto; padding: 0 10px 10px; }
    .sf-low-stock-card { margin-bottom: 8px; padding: 11px; color: var(--sf-text); background: #fff7ed; border: 1px solid #fed7aa; border-radius: 14px; }
    .sf-low-stock-card:hover { background: #ffedd5; }
    .sf-low-stock-icon { width: 36px; height: 36px; display: grid; place-items: center; color: #c2410c; background: #fed7aa; border-radius: 11px; flex-shrink: 0; }
    .sf-low-stock-name { color: var(--sf-text); font-size: 13px; font-weight: 850; line-height: 1.2; }
    .sf-low-stock-meta { color: #9a3412; font-size: 11px; font-weight: 700; }
    .sf-stock-pill { padding: 3px 7px; color: #9a3412; background: #ffedd5; border: 1px solid #fdba74; border-radius: 999px; font-size: 10px; font-weight: 850; }
    .sf-notification-item { margin-bottom: 8px; padding: 11px; border: 1px solid var(--sf-line) !important; border-radius: 14px; }
    .sf-notification-footer { padding: 10px; border-top: 1px solid var(--sf-line); background: #f8fafc; }

    .sf-user-btn { display: flex; align-items: center; gap: 10px; padding: 5px 8px; color: var(--sf-text); background: transparent; border: 0; border-radius: 10px; text-align: left; }
    .sf-user-btn:hover { background: #f6f8fb; }
    .sf-avatar { width: 36px; height: 36px; display: grid; place-items: center; overflow: hidden; color: #fff; background: linear-gradient(135deg,#155eef,#53b1fd); border-radius: 50%; font-weight: 800; }
    .sf-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .sf-user-meta strong, .sf-user-meta small { display: block; max-width: 130px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .sf-user-meta strong { font-size: 12px; }
    .sf-user-meta small { margin-top: 2px; color: var(--sf-muted); font-size: 10px; }

    .sf-main { min-width: 0; min-height: 100vh; margin-left: var(--sf-sidebar); padding-top: var(--sf-topbar); transition: margin-left .25s ease; }
    .sf-content { width: 100%; min-width: 0; padding: 16px; }
    .dropdown-menu { padding: 8px; border: 1px solid var(--sf-line); border-radius: 11px; box-shadow: 0 14px 35px rgba(16,24,40,.12); }
    .dropdown-item { padding: 9px 11px; border-radius: 7px; font-size: 13px; }

    body.sf-collapsed { --sf-sidebar: 78px; }
    body.sf-collapsed .sf-brand { padding-inline: 20px; }
    body.sf-collapsed .sf-brand-name,
    body.sf-collapsed .sf-nav-label,
    body.sf-collapsed .sf-nav-link span { display: none; }
    body.sf-collapsed .sf-sidebar-footer { padding: 12px 10px; }
    body.sf-collapsed .sf-nav-link { justify-content: center; padding-inline: 0; }
    body.sf-collapsed .sf-nav-link i { flex-basis: auto; }

    .sf-overlay { display: none; }
    @media (max-width: 991.98px) {
        :root { --sf-sidebar: 250px; }
        .sf-sidebar { transform: translateX(-100%); box-shadow: 18px 0 45px rgba(16,24,40,.15); }
        .sf-topbar { left: 0; padding-inline: 16px; }
        .sf-main { margin-left: 0; }
        .sf-content { padding: 12px; }
        body.sf-mobile-open .sf-sidebar { transform: translateX(0); }
        body.sf-mobile-open .sf-overlay { position: fixed; inset: 0; z-index: 1035; display: block; background: rgba(16,24,40,.44); }
        body.sf-collapsed { --sf-sidebar: 250px; }
        body.sf-collapsed .sf-brand-name,
        body.sf-collapsed .sf-nav-label,
        body.sf-collapsed .sf-nav-link span,
        body.sf-collapsed .sf-sidebar-footer { display: block; }
        body.sf-collapsed .sf-nav-link { justify-content: flex-start; padding-inline: 12px; }
    }
    @media (max-width: 767.98px) {
        .sf-search { flex: 1; width: auto; }
        .sf-search kbd, .sf-user-meta, .sf-language { display: none !important; }
        .sf-topbar { gap: 8px; }
    }
    @media (max-width: 575.98px) {
        .sf-search { display: none; }
        .sf-user-btn { padding-inline: 3px; }
        .sf-topbar { padding-inline: 8px; gap: 4px; }
        .sf-top-actions { gap: 2px; min-width: 0; }
        .sf-content { padding-inline: 8px; }
        .sf-content img, .sf-content video, .sf-content iframe { max-width: 100%; }
        .sf-content .card, .sf-content .row > * { min-width: 0; }
        .sf-content .table-responsive { max-width: 100%; -webkit-overflow-scrolling: touch; }
        .modal-dialog { max-width: calc(100% - 1rem); margin-inline: auto; }
    }

    /* Global Smart & Professional Dark Mode Styles */
    html[data-bs-theme="dark"] {
        --sf-border-color: #1e293b;
        --sf-line: #1e293b;
        --sf-page: #060b16;
        --sf-text: #f8fafc;
        --sf-muted: #94a3b8;
    }

    html[data-bs-theme="dark"] body {
        background-color: #060b16 !important;
        color: #f8fafc !important;
    }

    /* Sidebar & Topbar */
    html[data-bs-theme="dark"] .sf-sidebar {
        background-color: #0b1329 !important;
        border-right-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .sf-brand {
        border-bottom-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .sf-brand-name {
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .sf-topbar {
        background: rgba(11, 19, 41, 0.96) !important;
        border-bottom-color: #1e293b !important;
    }

    /* Nav links & help card */
    html[data-bs-theme="dark"] .sf-nav-link {
        color: #94a3b8 !important;
    }
    html[data-bs-theme="dark"] .sf-nav-link:hover {
        color: #93c5fd !important;
        background-color: #0f1a36 !important;
    }
    html[data-bs-theme="dark"] .sf-nav-link.active {
        color: #93c5fd !important;
        background-color: rgba(18, 100, 244, 0.18) !important;
    }
    html[data-bs-theme="dark"] .sf-nav-link[data-bs-toggle="collapse"].active {
        color: #93c5fd !important;
        background-color: rgba(18, 100, 244, 0.18) !important;
        border: 1px solid rgba(59, 130, 246, 0.28) !important;
    }
    html[data-bs-theme="dark"] .sf-nav-submenu {
        border-left-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .sf-nav-submenu .sf-nav-link {
        color: #cbd5e1 !important;
    }
    html[data-bs-theme="dark"] .sf-nav-submenu .sf-nav-link:hover {
        color: #38bdf8 !important;
        background-color: #0f1a36 !important;
    }
    html[data-bs-theme="dark"] .sf-nav-submenu .sf-nav-link.active {
        color: #38bdf8 !important;
        background-color: rgba(56, 189, 248, 0.14) !important;
        font-weight: 600 !important;
    }
    html[data-bs-theme="dark"] .sf-nav-submenu .sf-nav-link.active i {
        color: #38bdf8 !important;
    }
    html[data-bs-theme="dark"] .sf-nav-section-header {
        color: #94a3b8 !important;
    }
    html[data-bs-theme="dark"] .sf-nav-section-header::after {
        background: rgba(255, 255, 255, 0.12) !important;
    }
    html[data-bs-theme="dark"] .offcanvas-backdrop.show {
        opacity: 0.22 !important;
        background-color: #030712 !important;
        backdrop-filter: blur(2px) !important;
    }
    html[data-bs-theme="dark"] .sf-help-card {
        background-color: #0e172e !important;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .sf-icon-btn:hover {
        background-color: #0f1a36 !important;
    }
    html[data-bs-theme="dark"] .sf-topbar .sf-icon-btn,
    html[data-bs-theme="dark"] .sf-topbar .text-secondary {
        color: #c4d2e5 !important;
    }

    /* Cards & containers */
    html[data-bs-theme="dark"] .card,
    html[data-bs-theme="dark"] .sr-card,
    html[data-bs-theme="dark"] .br-card,
    html[data-bs-theme="dark"] .sf-card,
    html[data-bs-theme="dark"] .customer-card,
    html[data-bs-theme="dark"] .supplier-card,
    html[data-bs-theme="dark"] .purchase-card,
    html[data-bs-theme="dark"] .expense-card,
    html[data-bs-theme="dark"] .inventory-card,
    html[data-bs-theme="dark"] .history-card,
    html[data-bs-theme="dark"] .settings-card,
    html[data-bs-theme="dark"] .dispatch-card,
    html[data-bs-theme="dark"] .sales-card,
    html[data-bs-theme="dark"] .service-card,
    html[data-bs-theme="dark"] .record-card,
    html[data-bs-theme="dark"] .sf-system-bar,
    html[data-bs-theme="dark"] .sf-stat-card,
    html[data-bs-theme="dark"] [class*="-card"],
    html[data-bs-theme="dark"] [class*="list-card"] {
        background-color: #0b1329 !important;
        background: #0b1329 !important;
        border: 1px solid #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .card-header,
    html[data-bs-theme="dark"] .card-footer {
        background-color: transparent !important;
        border-color: #1e293b !important;
    }

    /* Intercept inline light styles */
    html[data-bs-theme="dark"] [style*="background: #fff"],
    html[data-bs-theme="dark"] [style*="background:#fff"],
    html[data-bs-theme="dark"] [style*="background-color: #fff"],
    html[data-bs-theme="dark"] [style*="background-color:#fff"],
    html[data-bs-theme="dark"] [style*="background: white"],
    html[data-bs-theme="dark"] [style*="background-color: white"],
    html[data-bs-theme="dark"] [style*="background: #ffffff"],
    html[data-bs-theme="dark"] [style*="background-color: #ffffff"] {
        background-color: #0b1329 !important;
        background: #0b1329 !important;
    }

    /* Intercept soft colored badges/avatars and yellow warning alerts */
    html[data-bs-theme="dark"] [style*="background-color: #fffbeb"],
    html[data-bs-theme="dark"] [style*="background-color:#fffbeb"] {
        background-color: rgba(253, 126, 20, 0.12) !important;
        border-color: rgba(253, 126, 20, 0.25) !important;
    }
    html[data-bs-theme="dark"] [style*="background-color: #f0f6ff"],
    html[data-bs-theme="dark"] [style*="background-color:#f0f6ff"] {
        background-color: rgba(18, 100, 244, 0.15) !important;
    }
    html[data-bs-theme="dark"] [style*="background-color: #e8faf5"],
    html[data-bs-theme="dark"] [style*="background-color:#e8faf5"] {
        background-color: rgba(8, 166, 108, 0.15) !important;
    }
    html[data-bs-theme="dark"] [style*="background-color: #fff8eb"],
    html[data-bs-theme="dark"] [style*="background-color:#fff8eb"] {
        background-color: rgba(253, 126, 20, 0.15) !important;
    }
    html[data-bs-theme="dark"] [style*="background-color: #f1ecff"],
    html[data-bs-theme="dark"] [style*="background-color:#f1ecff"] {
        background-color: rgba(116, 71, 234, 0.15) !important;
    }
    html[data-bs-theme="dark"] [style*="background-color: #fdefef"],
    html[data-bs-theme="dark"] [style*="background-color:#fdefef"] {
        background-color: rgba(239, 51, 64, 0.15) !important;
    }
    html[data-bs-theme="dark"] [style*="background-color: #f8fafc"],
    html[data-bs-theme="dark"] [style*="background-color:#f8fafc"] {
        background-color: #0e172e !important;
    }
    html[data-bs-theme="dark"] [style*="background: #f8fafc"],
    html[data-bs-theme="dark"] [style*="background:#f8fafc"] {
        background: #0e172e !important;
    }

    /* Timeline and Progress bar */
    html[data-bs-theme="dark"] .sf-timeline-line {
        background: #1e293b !important;
    }
    html[data-bs-theme="dark"] .sf-timeline-dot {
        border-color: #0b1329 !important;
        box-shadow: 0 0 0 1px #1e293b !important;
    }
    html[data-bs-theme="dark"] .sf-system-icon {
        background: #0e172e !important;
    }
    html[data-bs-theme="dark"] .progress {
        background-color: #1e293b !important;
    }

    /* Text states */
    html[data-bs-theme="dark"] .text-dark,
    html[data-bs-theme="dark"] h1,
    html[data-bs-theme="dark"] h2,
    html[data-bs-theme="dark"] h3,
    html[data-bs-theme="dark"] h4,
    html[data-bs-theme="dark"] h5,
    html[data-bs-theme="dark"] h6,
    html[data-bs-theme="dark"] .fw-bold,
    html[data-bs-theme="dark"] .fw-extrabold,
    html[data-bs-theme="dark"] .sf-system-item strong {
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .text-muted,
    html[data-bs-theme="dark"] small.text-muted,
    html[data-bs-theme="dark"] .form-label.text-muted {
        color: #94a3b8 !important;
    }

    /* Tables & tables headers */
    html[data-bs-theme="dark"] .table {
        color: #cbd5e1 !important;
        --bs-table-bg: transparent !important;
        --bs-table-hover-bg: #0f1a36 !important;
        --bs-table-border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .table thead,
    html[data-bs-theme="dark"] .table thead th,
    html[data-bs-theme="dark"] .table-light,
    html[data-bs-theme="dark"] thead.table-light,
    html[data-bs-theme="dark"] thead.table-light th,
    html[data-bs-theme="dark"] .table thead.table-light th {
        background-color: #0e172e !important;
        color: #94a3b8 !important;
        border-bottom: 1px solid #1e293b !important;
        --bs-table-bg: #0e172e !important;
        --bs-table-color: #94a3b8 !important;
    }
    html[data-bs-theme="dark"] .table tbody tr {
        border-bottom-color: #1e293b !important;
        background-color: transparent !important;
    }
    html[data-bs-theme="dark"] .table tbody tr td {
        background-color: transparent !important;
    }

    /* Search input & form elements */
    html[data-bs-theme="dark"] .sf-search {
        background-color: #0e172e !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .sf-search input {
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .sf-search kbd {
        background-color: #1e293b !important;
        border-color: #334155 !important;
        color: #94a3b8 !important;
    }
    html[data-bs-theme="dark"] .form-control,
    html[data-bs-theme="dark"] .form-select,
    html[data-bs-theme="dark"] .input-group-text {
        background-color: #0e172e !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .form-control::placeholder {
        color: #64748b !important;
    }
    html[data-bs-theme="dark"] .form-control:focus,
    html[data-bs-theme="dark"] .form-select:focus {
        background-color: #0e172e !important;
        border-color: #1264f4 !important;
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .bg-light,
    html[data-bs-theme="dark"] .bg-light-subtle {
        background-color: #0e172e !important;
    }
    html[data-bs-theme="dark"] .bg-white {
        background-color: #0b1329 !important;
    }

    /* Dropdowns & buttons */
    html[data-bs-theme="dark"] .dropdown-menu {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .sf-notification-head,
    html[data-bs-theme="dark"] .sf-notification-footer {
        background: #0e172e !important;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .sf-low-stock-card {
        background: rgba(251, 146, 60, .12);
        border-color: rgba(251, 146, 60, .35);
    }
    html[data-bs-theme="dark"] .sf-low-stock-card:hover {
        background: rgba(251, 146, 60, .18);
    }
    html[data-bs-theme="dark"] .sf-low-stock-name {
        color: #fff7ed;
    }
    html[data-bs-theme="dark"] .sf-notification-item {
        background: #0e172e;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .dropdown-item {
        color: #cbd5e1 !important;
    }
    html[data-bs-theme="dark"] .dropdown-item:hover {
        background-color: #1e293b !important;
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .dropdown-divider {
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .sf-user-btn {
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .sf-user-btn:hover {
        background-color: #0f1a36 !important;
    }
    html[data-bs-theme="dark"] .btn-outline-secondary {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .btn-outline-secondary:hover {
        background-color: #1e293b !important;
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .btn-outline-primary {
        border-color: #1264f4 !important;
        color: #1264f4 !important;
    }
    html[data-bs-theme="dark"] .btn-outline-primary:hover {
        background-color: #1264f4 !important;
        color: #ffffff !important;
    }

    /* Modals */
    html[data-bs-theme="dark"] .modal-content {
        background-color: #0b1329 !important;
        color: #f8fafc !important;
        border: 1px solid #1e293b !important;
    }
    html[data-bs-theme="dark"] .modal-header,
    html[data-bs-theme="dark"] .modal-footer {
        border-color: #1e293b !important;
    }

    /* Badges & soft backgrounds */
    html[data-bs-theme="dark"] .bg-primary-soft { background-color: rgba(18, 100, 244, 0.15) !important; color: #3b82f6 !important; }
    html[data-bs-theme="dark"] .bg-success-soft { background-color: rgba(8, 166, 108, 0.15) !important; color: #10b981 !important; }
    html[data-bs-theme="dark"] .bg-warning-soft { background-color: rgba(253, 126, 20, 0.15) !important; color: #f59e0b !important; }
    html[data-bs-theme="dark"] .bg-danger-soft { background-color: rgba(239, 51, 64, 0.15) !important; color: #ef4444 !important; }
    html[data-bs-theme="dark"] .bg-info-soft { background-color: rgba(2, 132, 199, 0.15) !important; color: #0284c7 !important; }

    /* Specific Button Classes Override */
    html[data-bs-theme="dark"] .btn.bg-white,
    html[data-bs-theme="dark"] .btn.text-dark,
    html[data-bs-theme="dark"] .btn-outline-secondary.bg-white,
    html[data-bs-theme="dark"] .btn-outline-secondary.text-dark {
        background-color: #0b1329 !important;
        background: #0b1329 !important;
        color: #f8fafc !important;
        border-color: #1e293b !important;
    }

    /* Pagination styles */
    html[data-bs-theme="dark"] .page-link {
        background-color: #0e172e !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .page-item.active .page-link {
        background-color: #1264f4 !important;
        border-color: #1264f4 !important;
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .page-item.disabled .page-link {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #64748b !important;
    }

    /* Select2 Dark Mode Override */
    html[data-bs-theme="dark"] .select2-container--default .select2-selection,
    html[data-bs-theme="dark"] .select2-container--bootstrap-5 .select2-selection {
        background-color: #0e172e !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .select2-container--default .select2-selection__rendered,
    html[data-bs-theme="dark"] .select2-container--bootstrap-5 .select2-selection__rendered {
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .select2-dropdown {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .select2-results__option {
        color: #cbd5e1 !important;
        background-color: transparent !important;
    }
    html[data-bs-theme="dark"] .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
        color: #f8fafc !important;
    }

    html[data-bs-theme="dark"] .select2-container .select2-selection__placeholder,
    html[data-bs-theme="dark"] .select2-search__field::placeholder {
        color: #94a3b8 !important;
    }
    html[data-bs-theme="dark"] .select2-search__field {
        background-color: #0e172e !important;
        border-color: #334155 !important;
        color: #f8fafc !important;
        caret-color: #f8fafc;
    }
    html[data-bs-theme="dark"] .select2-results__option[aria-selected="true"] {
        background-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .select2-results__option--highlighted[aria-selected] {
        background-color: #1264f4 !important;
        color: #ffffff !important;
    }

    /* Pending Reservations Widget & Cards */
    pending-reservations-widget {
        background: #0f172a;
        border: 1px solid #273449;
        border-radius: 20px;
        padding: 24px;
        margin-bottom: 24px;
        box-shadow: 0 14px 40px rgba(0, 0, 0, 0.28);
    }

    .pending-widget-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 20px;
    }

    .pending-widget-title {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0 0 5px;
        color: #ffffff;
        font-size: 22px;
        font-weight: 700;
    }

    .pending-count {
        min-width: 28px;
        height: 28px;
        padding: 0 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        background: rgba(99, 102, 241, 0.16);
        border: 1px solid rgba(99, 102, 241, 0.4);
        color: #a5b4fc;
        font-size: 13px;
        font-weight: 700;
    }

    .pending-widget-subtitle {
        margin: 0;
        color: #94a3b8;
        font-size: 13px;
    }

    .view-all-reservations {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 17px;
        border: 1px solid #334155;
        border-radius: 12px;
        color: #e2e8f0;
        background: transparent;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        transition: 0.2s ease;
    }

    .view-all-reservations:hover {
        color: #ffffff;
        border-color: #6366f1;
        background: rgba(99, 102, 241, 0.08);
    }

    .reservation-card {
        position: relative;
        overflow: hidden;
        background: #111827;
        border: 1px solid #243244;
        border-radius: 18px;
        padding: 22px;
        animation: reservationFadeIn 0.3s ease;
    }

    .reservation-card + .reservation-card {
        margin-top: 14px;
    }

    .reservation-card::before {
        content: "";
        position: absolute;
        inset: 0 auto 0 0;
        width: 4px;
        background: #6366f1;
    }

    .reservation-card-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 20px;
    }

    .reservation-guest-area {
        display: flex;
        align-items: center;
        gap: 14px;
        min-width: 0;
    }

    .reservation-icon {
        width: 48px;
        height: 48px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 14px;
        background: rgba(99, 102, 241, 0.14);
        color: #818cf8;
        font-size: 21px;
    }

    .reservation-guest-name {
        margin: 0 0 5px;
        color: #ffffff;
        font-size: 19px;
        font-weight: 700;
    }

    .reservation-room {
        margin: 0;
        color: #94a3b8;
        font-size: 13px;
    }

    .reservation-room strong {
        color: #e2e8f0;
    }

    .booking-reference {
        text-align: right;
        flex-shrink: 0;
    }

    .booking-reference-label {
        display: block;
        margin-bottom: 4px;
        color: #64748b;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.08em;
    }

    .booking-reference-value {
        color: #f59e0b;
        font-size: 14px;
        font-weight: 700;
        font-family: monospace;
    }

    .reservation-badges {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 20px;
    }

    .reservation-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
    }

    .reservation-badge.new {
        background: rgba(16, 185, 129, 0.14);
        color: #34d399;
    }

    .reservation-badge.deposit {
        background: rgba(245, 158, 11, 0.14);
        color: #fbbf24;
    }

    .reservation-time {
        color: #64748b;
        font-size: 12px;
    }

    .reservation-details {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0;
        border-top: 1px solid #243244;
        border-bottom: 1px solid #243244;
        margin-bottom: 20px;
    }

    .reservation-detail-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 18px;
    }

    .reservation-detail-item:not(:last-child) {
        border-right: 1px solid #243244;
    }

    .reservation-detail-icon {
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 11px;
        background: #172033;
        color: #818cf8;
        font-size: 17px;
    }

    .reservation-detail-label {
        display: block;
        margin-bottom: 3px;
        color: #64748b;
        font-size: 11px;
    }

    .reservation-detail-value {
        display: block;
        color: #f8fafc;
        font-size: 14px;
        font-weight: 700;
    }

    .reservation-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
    }

    .reservation-payment-note {
        color: #94a3b8;
        font-size: 12px;
    }

    .reservation-payment-note strong {
        color: #34d399;
    }

    .reservation-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .reservation-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 42px;
        padding: 10px 17px;
        border-radius: 11px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 700;
        transition: 0.2s ease;
    }

    .reservation-btn-proof {
        border: 1px solid #334155;
        background: transparent;
        color: #cbd5e1;
    }

    .reservation-btn-proof:hover {
        color: #ffffff;
        border-color: #64748b;
        background: #172033;
    }

    .reservation-btn-confirm {
        border: 1px solid #6366f1;
        background: #6366f1;
        color: #ffffff;
        box-shadow: 0 8px 22px rgba(99, 102, 241, 0.22);
    }

    .reservation-btn-confirm:hover {
        color: #ffffff;
        background: #4f46e5;
        border-color: #4f46e5;
        transform: translateY(-1px);
    }

    @keyframes reservationFadeIn {
        from {
            opacity: 0;
            transform: translateY(-8px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @media (max-width: 768px) {
        .pending-reservations-widget {
            padding: 17px;
        }

        .reservation-card {
            padding: 18px;
        }

        .reservation-card-header {
            flex-direction: column;
        }

        .booking-reference {
            text-align: left;
        }

        .reservation-details {
            grid-template-columns: 1fr;
        }

        .reservation-detail-item:not(:last-child) {
            border-right: 0;
            border-bottom: 1px solid #243244;
        }

        .reservation-card-footer {
            align-items: stretch;
            flex-direction: column;
        }

        .reservation-actions {
            width: 100%;
        }

        .reservation-btn {
            flex: 1;
        }
    }

    @media (max-width: 480px) {
        .reservation-actions {
            flex-direction: column;
        }

        .reservation-btn {
            width: 100%;
        }
    }

    /* Persistent Smart Floating Chatbot FAB Button */
    .sf-floating-chatbot-wrapper {
        position: fixed;
        bottom: 28px;
        right: 28px;
        z-index: 9999;
        display: flex;
        align-items: center;
    }

    .sf-floating-chatbot-btn {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 10px 28px rgba(168, 85, 247, 0.45), 0 4px 10px rgba(0, 0, 0, 0.2);
        border: 2px solid rgba(255, 255, 255, 0.3);
        cursor: pointer;
        text-decoration: none !important;
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        position: relative;
    }

    .sf-floating-chatbot-btn:hover {
        transform: scale(1.12) translateY(-4px);
        box-shadow: 0 16px 36px rgba(168, 85, 247, 0.65), 0 6px 14px rgba(0, 0, 0, 0.35);
        color: #ffffff;
    }

    /* Pulse Glow Rings */
    .sf-floating-chatbot-btn::before {
        content: '';
        position: absolute;
        inset: -6px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(168, 85, 247, 0.4) 0%, transparent 70%);
        animation: fabGlowPulse 2.5s infinite ease-in-out;
        z-index: -1;
    }

    @keyframes fabGlowPulse {
        0%, 100% { transform: scale(0.95); opacity: 0.5; }
        50% { transform: scale(1.25); opacity: 0.9; }
    }

    /* Animated Bounce when new message arrives */
    .sf-floating-chatbot-btn.has-new-message {
        animation: fabBounceAnimation 0.8s ease infinite alternate !important;
        border-color: #38bdf8 !important;
        box-shadow: 0 0 30px rgba(56, 189, 248, 0.9) !important;
    }

    @keyframes fabBounceAnimation {
        0% { transform: translateY(0) scale(1); }
        100% { transform: translateY(-14px) scale(1.15); }
    }

    .sf-floating-badge {
        position: absolute;
        top: -4px;
        right: -4px;
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: #ffffff;
        font-size: 11px;
        font-weight: 800;
        min-width: 22px;
        height: 22px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #0f172a;
        box-shadow: 0 2px 8px rgba(0,0,0,0.4);
        padding: 0 5px;
        animation: badgePop 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    @keyframes badgePop {
        0% { transform: scale(0); }
        100% { transform: scale(1); }
    }

    /* Floating Tooltip Label */
    .sf-floating-label {
        position: absolute;
        right: 70px;
        background: #0f172a;
        color: #ffffff;
        border: 1px solid #1e293b;
        font-size: 12px;
        font-weight: 700;
        padding: 6px 14px;
        border-radius: 20px;
        white-space: nowrap;
        box-shadow: 0 6px 20px rgba(0,0,0,0.3);
        opacity: 0;
        pointer-events: none;
        transform: translateX(10px);
        transition: all 0.25s ease;
    }

    .sf-floating-chatbot-wrapper:hover .sf-floating-label {
        opacity: 1;
        transform: translateX(0);
    }
</style>
