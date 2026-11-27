<style>

    .inventory-page .inventory-page-header h3 { font-size: 24px !important; }
    .inventory-page .inventory-page-actions .btn { min-height: 38px; padding: 8px 16px !important; font-size: 13px !important; }
    .inventory-page .inventory-summary .card { height: 100%; border-radius: 12px !important; }
    .inventory-page .inventory-summary .card-body { padding: 16px !important; gap: 12px !important; }
    .inventory-page .inventory-summary .rounded-circle { width: 44px !important; height: 44px !important; }
    .inventory-page .inventory-summary .rounded-circle i { font-size: 22px !important; }
    .inventory-page .inventory-summary h3 { font-size: 23px !important; overflow-wrap: anywhere; }
    .inventory-page .inventory-filter-card { border-radius: 12px !important; }
    .inventory-page .inventory-filter-card .card-body { padding: 12px 16px !important; }
    .inventory-page .inventory-filter-form { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: end; gap: 16px; }
    .inventory-page .inventory-filter-fields { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(200px, 1fr); gap: 16px; }
    .inventory-page .inventory-filter-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
    .inventory-page .inventory-filter-field > span { font-size: 12px !important; }
    .inventory-page .inventory-filter-field .input-group,
    .inventory-page .inventory-category-field > div { width: 100%; }
    .inventory-page .inventory-filter-actions .btn { padding-inline: 16px !important; white-space: nowrap; }
    .inventory-page .inventory-list-toolbar { padding: 14px 16px; }
    .inventory-page .inventory-list-toolbar h5 { font-size: 17px; }
    .inventory-page .inventory-list-toolbar .btn { min-height: 32px; font-size: 12px; }
    .inventory-page .inventory-list-card .table thead th { padding-top: 12px !important; padding-bottom: 12px !important; }
    .inventory-page .inventory-list-card .table tfoot td { padding-top: 12px !important; padding-bottom: 12px !important; }
    @media (max-width: 991.98px) {
        .inventory-page .inventory-filter-form { grid-template-columns: minmax(0, 1fr); gap: 12px; }
        .inventory-page .inventory-filter-actions { justify-content: flex-end; }
    }
    @media (max-width: 575.98px) {
        .inventory-page .inventory-page-actions { width: 100%; }
        .inventory-page .inventory-page-actions > * { flex: 1; }
        .inventory-page .inventory-page-actions .btn { width: 100%; justify-content: center; }
        .inventory-page .inventory-filter-fields { grid-template-columns: minmax(0, 1fr); gap: 10px; }
        .inventory-page .inventory-filter-actions .btn { flex: 1; justify-content: center; }
        .inventory-page .inventory-list-toolbar > div { width: 100%; }
        .inventory-page .inventory-summary .card-body { padding: 12px 14px !important; }
    }

    html[data-bs-theme="dark"] .inventory-page {
        --inventory-surface: #101b30;
        --inventory-raised: #17253d;
        --inventory-border: #2b3b55;
        --inventory-text: #e5edf7;
        --inventory-muted: #a7b8ce;
    }
    html[data-bs-theme="dark"] .inventory-page .card,
    html[data-bs-theme="dark"] .inventory-page .modal-content {
        background: var(--inventory-surface) !important;
        border-color: var(--inventory-border) !important;
        box-shadow: none !important;
    }
    html[data-bs-theme="dark"] .inventory-page .card-header,
    html[data-bs-theme="dark"] .inventory-page .card-footer,
    html[data-bs-theme="dark"] .inventory-page .modal-header,
    html[data-bs-theme="dark"] .inventory-page .modal-footer,
    html[data-bs-theme="dark"] .inventory-page .border,
    html[data-bs-theme="dark"] .inventory-page .border-bottom,
    html[data-bs-theme="dark"] .inventory-page .border-top,
    html[data-bs-theme="dark"] .inventory-page .dropdown-menu {
        border-color: var(--inventory-border) !important;
    }
    html[data-bs-theme="dark"] .inventory-page .table {
        --bs-table-color: var(--inventory-text);
        --bs-table-border-color: var(--inventory-border) !important;
        --bs-table-hover-bg: var(--inventory-raised) !important;
        --bs-table-hover-color: var(--inventory-text);
    }
    html[data-bs-theme="dark"] .inventory-page .table thead,
    html[data-bs-theme="dark"] .inventory-page .table thead th,
    html[data-bs-theme="dark"] .inventory-page .table tfoot,
    html[data-bs-theme="dark"] .inventory-page .table tfoot td {
        background: var(--inventory-raised) !important;
        border-color: var(--inventory-border) !important;
    }
    html[data-bs-theme="dark"] .inventory-page .table thead th {
        color: #c4d2e5 !important;
    }
    html[data-bs-theme="dark"] .inventory-page .table tbody tr,
    html[data-bs-theme="dark"] .inventory-page .table tbody td {
        color: var(--inventory-text);
        border-color: var(--inventory-border) !important;
    }
    html[data-bs-theme="dark"] .inventory-page .table tbody tr:hover {
        background: var(--inventory-raised) !important;
    }
    html[data-bs-theme="dark"] .inventory-page .text-muted { color: var(--inventory-muted) !important; }
    html[data-bs-theme="dark"] .inventory-page .text-secondary { color: #c4d2e5 !important; }
    html[data-bs-theme="dark"] .inventory-page .text-primary { color: #93c5fd !important; }
    html[data-bs-theme="dark"] .inventory-page .text-success { color: #6ee7b7 !important; }
    html[data-bs-theme="dark"] .inventory-page .text-danger { color: #fda4af !important; }
    html[data-bs-theme="dark"] .inventory-page .text-info { color: #7dd3fc !important; }
    html[data-bs-theme="dark"] .inventory-page .text-warning { color: #fcd34d !important; }
    html[data-bs-theme="dark"] .inventory-page .bg-light,
    html[data-bs-theme="dark"] .inventory-page .img-thumbnail {
        background: var(--inventory-raised) !important;
        border-color: var(--inventory-border) !important;
    }
    html[data-bs-theme="dark"] .inventory-page .inventory-state--success {
        background: #153b36 !important;
        color: #6ee7b7 !important;
    }
    html[data-bs-theme="dark"] .inventory-page .inventory-state--danger {
        background: #422433 !important;
        color: #fda4af !important;
    }
    html[data-bs-theme="dark"] .inventory-page .inventory-state--neutral {
        background: #28364b !important;
        color: #c4d2e5 !important;
    }
    html[data-bs-theme="dark"] .inventory-page .inventory-summary-icon--products { background: #1e3357 !important; color: #93c5fd !important; }
    html[data-bs-theme="dark"] .inventory-page .inventory-summary-icon--low { background: #3c2b20 !important; color: #fdba74 !important; }
    html[data-bs-theme="dark"] .inventory-page .inventory-summary-icon--value { background: #153b36 !important; color: #6ee7b7 !important; }
    html[data-bs-theme="dark"] .inventory-page .btn.bg-white {
        background: var(--inventory-surface) !important;
        color: var(--inventory-text) !important;
        border-color: var(--inventory-border) !important;
    }
    html[data-bs-theme="dark"] .inventory-page .btn.bg-white:hover {
        background: var(--inventory-raised) !important;
        border-color: #6683a8 !important;
    }
    html[data-bs-theme="dark"] .inventory-page .btn-outline-primary { color: #93c5fd !important; border-color: #6088be !important; }
    html[data-bs-theme="dark"] .inventory-page .btn-outline-success { color: #6ee7b7 !important; border-color: #438b78 !important; }
    html[data-bs-theme="dark"] .inventory-page .btn-outline-danger { color: #fda4af !important; border-color: #b45c71 !important; }
    html[data-bs-theme="dark"] .inventory-page .btn-outline-primary:hover { color: #fff !important; background: #1d4ed8 !important; }
    html[data-bs-theme="dark"] .inventory-page .btn-outline-success:hover { color: #fff !important; background: #16634d !important; }
    html[data-bs-theme="dark"] .inventory-page .btn-outline-danger:hover { color: #fff !important; background: #9f2945 !important; }
    html[data-bs-theme="dark"] .inventory-page .form-control,
    html[data-bs-theme="dark"] .inventory-page .form-select,
    html[data-bs-theme="dark"] .inventory-page .input-group-text,
    html[data-bs-theme="dark"] .inventory-page .form-check-input {
        background-color: #0b1426 !important;
        border-color: #435b7c !important;
        color: var(--inventory-text) !important;
    }
    html[data-bs-theme="dark"] .inventory-page .form-control::placeholder { color: var(--inventory-muted) !important; }
    html[data-bs-theme="dark"] .inventory-page .form-control:focus,
    html[data-bs-theme="dark"] .inventory-page .form-select:focus {
        border-color: #93c5fd !important;
        box-shadow: 0 0 0 3px rgba(147, 197, 253, .15) !important;
    }
    html[data-bs-theme="dark"] .inventory-page .form-check-input:checked { background-color: #2563eb !important; }
</style>
