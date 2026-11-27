@include('tenant.accounting.years.styles')
@once
@push('styles')
<style>
    .journal-sync summary { cursor: pointer; list-style: none; }
    .journal-sync summary::-webkit-details-marker { display: none; }
    .journal-sync[open] summary > .bi-chevron-down { transform: rotate(180deg); }
    .journal-register-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; }
    .journal-register-heading h2 { margin: 0; font-size: 16px; font-weight: 700; }
    .journal-register-heading > span { color: var(--coa-muted); font-size: 13px; }
    .coa-page .journal-status-filter { width: auto; max-width: 190px; }
    .journal-register { width: 100%; min-width: 760px; border-collapse: collapse; color: var(--coa-text); font-size: 14px; }
    .journal-register th, .journal-register td { padding: 8px 16px; vertical-align: top; }
    .journal-register thead th { background: var(--coa-soft); border-block: 1px solid var(--coa-line); font-size: 13px; font-weight: 600; }
    .journal-register thead th span { color: var(--coa-muted); font-weight: 400; }
    .journal-register th:first-child { width: 140px; }
    .journal-register th:nth-child(2) { width: 105px; }
    .journal-register .journal-amount { width: 170px; text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .journal-voucher td { background: var(--coa-soft); border-top: 1px solid var(--coa-line); padding-block: 10px; }
    .journal-voucher-heading, .journal-voucher-meta { display: flex; align-items: center; flex-wrap: wrap; gap: 8px 12px; }
    .journal-voucher-heading { justify-content: space-between; }
    .journal-number { color: var(--coa-blue); font-weight: 700; text-decoration: none; }
    .journal-number:hover { text-decoration: underline; }
    .journal-voucher .coa-button { padding: 5px 8px; min-height: 30px; }
    .journal-reference { color: var(--coa-muted); font-size: 13px; margin-top: 4px; overflow-wrap: anywhere; }
    .journal-date { white-space: nowrap; color: var(--coa-muted); }
    .journal-code { font-family: ui-monospace, SFMono-Regular, Consolas, monospace; color: var(--coa-muted); }
    .journal-account { font-weight: 600; overflow-wrap: anywhere; }
    .journal-account-credit { padding-left: 24px; font-weight: 400; }
    .journal-memo { color: var(--coa-muted); font-size: 13px; margin-top: 3px; overflow-wrap: anywhere; }
    .journal-line:hover { background: var(--coa-hover); }
    .journal-total td { padding-bottom: 14px; }
    .journal-total .journal-amount { border-top: 1px solid var(--coa-line); border-bottom: 3px double var(--coa-line); font-weight: 700; vertical-align: bottom; }
    .journal-narration { font-style: italic; margin-bottom: 4px; overflow-wrap: anywhere; }
    .journal-list { min-width: 1000px; }
    .journal-list th:nth-child(2) { width: auto; }
    .journal-list th:nth-child(3) { width: 190px; }
    .journal-list .journal-amount { width: 145px; }
    .journal-list td { padding-block: 13px; vertical-align: middle; border-bottom: 1px solid var(--coa-line); }
    .journal-list tr:last-child td { border-bottom: 0; }
    .journal-list-row { cursor: pointer; transition: background-color .15s; }
    .journal-list-row:hover, .journal-list-row:focus-within { background: var(--coa-hover); }
    .journal-list-description { margin-top: 4px; max-width: 390px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; overflow-wrap: anywhere; }
    .journal-list-total { font-weight: 600; }
    .journal-type { font-weight: 500; }
    .journal-open { display: inline-flex; padding: 7px; border: 1px solid var(--coa-line); border-radius: 7px; color: var(--coa-blue); }
    .journal-list-row:hover .journal-open { background: var(--coa-blue-soft); border-color: var(--coa-blue); }
    .journal-detail-meta { padding: 16px; margin-bottom: 16px; }
    .journal-detail-meta dl { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 16px 24px; margin: 0; }
    .journal-detail-meta dt { color: var(--coa-muted); font-size: 13px; font-weight: 400; margin-bottom: 5px; }
    .journal-detail-meta dd { font-size: 14px; font-weight: 600; margin: 0; overflow-wrap: anywhere; }
    .journal-detail-lines td { padding-block: 11px; }
    .journal-detail-lines .text-end { white-space: nowrap; font-variant-numeric: tabular-nums; }
    .journal-detail-lines td.journal-credit-cell { padding-left: 36px; }
    .journal-detail-lines tfoot th { border-top: 1px solid var(--coa-line); border-bottom: 3px double var(--coa-line); }
    .journal-lines-row td {
        background-color: var(--coa-soft, rgba(248, 250, 252, 0.6)) !important;
        border-bottom: 1px solid var(--coa-line) !important;
    }
    .journal-lines-row .bg-white {
        background-color: var(--coa-panel, #ffffff) !important;
        border-color: var(--coa-line) !important;
        color: var(--coa-text) !important;
    }
    .coa-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .coa-page .dropdown-menu {
        background-color: var(--coa-surface);
        border: 1px solid var(--coa-line);
        color: var(--coa-text);
        min-width: 210px;
    }
    .coa-page .dropdown-item {
        color: var(--coa-text);
        transition: background 0.15s ease;
    }
    .coa-page .dropdown-item:hover, .coa-page .dropdown-item:focus {
        background-color: var(--coa-hover);
        color: var(--coa-text);
    }
    [data-bs-theme="dark"] .coa-page .dropdown-menu {
        background-color: #111d32 !important;
        border-color: #25334a !important;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4) !important;
    }
    [data-bs-theme="dark"] .coa-page .dropdown-item {
        color: #e4ecfa !important;
    }
    [data-bs-theme="dark"] .coa-page .dropdown-item:hover {
        background-color: #182943 !important;
    }
    @media(max-width: 767px) { .journal-detail-meta dl { grid-template-columns: repeat(2,minmax(0,1fr)); } }
    @media(max-width: 575px) {
        .journal-register-heading { align-items: flex-start; flex-direction: column; gap: 4px; }
        .journal-sync .coa-panel-heading { align-items: flex-start; }
    }
</style>
@endpush
@endonce
