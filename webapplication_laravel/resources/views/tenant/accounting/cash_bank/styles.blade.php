@include('tenant.accounting.years.styles')
@once
@push('styles')
<style>
    .cb-summary { display: grid; grid-template-columns: repeat(4,minmax(0,1fr)); gap: 12px; margin-bottom: 16px; }
    .cb-stat { padding: 14px 16px; }
    .cb-stat-label { display: flex; align-items: center; justify-content: space-between; color: var(--coa-muted); gap: 8px; }
    .cb-stat-label i { color: var(--coa-blue); }
    .cb-stat strong { display: block; margin-top: 8px; font-size: clamp(18px,1.7vw,25px); font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
    .cb-stat small { color: var(--coa-muted); font-size: 12px; }
    .cb-stat-total { border-top: 3px solid var(--coa-blue); }
    .cb-filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; padding: 14px 16px; }
    .cb-filters > div { min-width: 145px; flex: 1; }
    .cb-filters > .cb-filter-actions { display: flex; gap: 8px; flex: 0; }
    .cb-number { font-variant-numeric: tabular-nums; white-space: nowrap; text-align: right; }
    .cb-negative { color: #c44545; }
    [data-bs-theme="dark"] .cb-negative { color: #ff9595; }
    .cb-account { display: flex; gap: 10px; align-items: center; }
    .cb-icon { display: inline-grid; place-items: center; width: 34px; height: 34px; border-radius: 8px; background: var(--coa-blue-soft); color: var(--coa-blue); flex-shrink: 0; }
    .cb-subtext { font-size: 13px; color: var(--coa-muted); margin-top: 3px; }
    .cb-notice { margin-bottom: 16px; padding: 12px 16px; border: 1px solid var(--coa-line); border-radius: 9px; background: var(--coa-soft); color: var(--coa-muted); line-height: 1.6; }
    .cb-title h2 { font-size: 16px; margin: 0; font-weight: 700; }
    .cb-title p { color: var(--coa-muted); font-size: 13px; margin: 4px 0 0; }
    .cb-form { width: 100%; max-width: none; }
    .cb-form-grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 16px; padding: 16px; }
    .cb-form-full { grid-column: 1 / -1; }
    .cb-form-footer { display: flex; gap: 10px; padding: 12px 16px; border-top: 1px solid var(--coa-line); }
    .cb-form-hint { color: var(--coa-muted); font-size: 13px; margin-top: 6px; }
    .cb-header-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .cb-variance-box { padding: 10px 14px; border-radius: 8px; border: 1px solid var(--coa-line); background: var(--coa-soft); display: flex; justify-content: space-between; align-items: center; font-variant-numeric: tabular-nums; }
    .cb-disclosure > summary { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 16px 20px; cursor: pointer; font-weight: 600; list-style: none; }
    .cb-disclosure > summary::-webkit-details-marker, .cb-account-details > summary::-webkit-details-marker { display: none; }
    .cb-disclosure > summary span:first-child { display: inline-flex; align-items: center; gap: 9px; }
    .cb-disclosure-meta { display: inline-flex; align-items: center; gap: 14px; color: var(--coa-muted); font-size: 12px; font-weight: 400; }
    .cb-disclosure[open] > summary { border-bottom: 1px solid var(--coa-line); }
    .cb-disclosure[open] > summary > .bi-chevron-down, .cb-disclosure[open] > summary .cb-disclosure-meta > i { transform: rotate(180deg); }
    .cb-details-hint { padding: 12px 20px 0; color: var(--coa-muted); font-size: 13px; }
    .cb-setup-prompt { display: flex; flex-wrap: wrap; align-items: center; gap: 16px; padding: 20px; margin-bottom: 20px; border: 1px solid var(--coa-line); border-radius: 12px; background: var(--coa-blue-soft); }
    .cb-setup-prompt > i { color: var(--coa-blue); }
    .cb-setup-prompt > div { flex: 1; min-width: 200px; }
    .cb-setup-prompt p { margin: 5px 0 0; color: var(--coa-muted); font-size: 13px; }
    .cb-simple-account { padding: 20px; border-top: 1px solid var(--coa-line); }
    .cb-simple-account:first-child { border-top: 0; }
    .cb-account-main { display: grid; grid-template-columns: minmax(190px,1.2fr) minmax(140px,1fr) minmax(170px,.8fr) auto; align-items: center; gap: 20px; }
    .cb-account-main .cb-account { min-width: 0; }
    .cb-account-main strong, .cb-account-access { overflow-wrap: anywhere; }
    .cb-account-main .cb-icon { width: 42px; height: 42px; border-radius: 12px; font-size: 18px; }
    .cb-account-access { font-size: 13px; line-height: 1.6; }
    .cb-access-label { display: block; color: var(--coa-muted); font-size: 11px; margin-bottom: 3px; }
    .cb-setup-link { color: var(--coa-blue); text-underline-offset: 3px; font-size: 13px; }
    .cb-account-amount { text-align: right; font-variant-numeric: tabular-nums; }
    .cb-account-amount > span { display: block; color: var(--coa-muted); font-size: 11px; margin-bottom: 4px; }
    .cb-account-amount > strong { font-size: 18px; letter-spacing: -.3px; }
    .cb-account-amount small { font-size: 11px; font-weight: 500; color: var(--coa-muted); }
    .cb-account-details { margin-top: 10px; }
    .cb-account-details > summary { width: fit-content; margin-left: auto; display: flex; align-items: center; gap: 8px; color: var(--coa-muted); font-size: 12px; cursor: pointer; list-style: none; padding: 5px 0; }
    .cb-account-details[open] > summary > i { transform: rotate(180deg); }
    .cb-account-expanded { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; padding: 14px; margin-top: 8px; border-radius: 8px; background: var(--coa-soft); }
    .cb-account-expanded .cb-subtext > span { display: block; margin-bottom: 4px; }
    .cb-list-total { display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; padding: 16px 20px; background: var(--coa-soft); border-top: 1px solid var(--coa-line); font-variant-numeric: tabular-nums; }
    .cb-balance-help { color: var(--coa-muted); font-size: 12px; padding: 0 4px; }
    .cb-balance-help > summary { cursor: pointer; }
    .cb-balance-help p { margin: 10px 0; line-height: 1.7; }
    .cb-simple-page summary:focus-visible { outline: 2px solid var(--coa-blue); outline-offset: -2px; }
    @media(max-width: 1100px) { .cb-account-main { grid-template-columns: minmax(180px,1fr) minmax(140px,1fr) auto; } .cb-account-access { grid-column: 1; grid-row: 2; } .cb-account-amount { grid-column: 2; grid-row: 1; } .cb-account-main > button { grid-column: 3; grid-row: 1; } }
    @media(max-width: 575px) { .cb-account-main { grid-template-columns: minmax(0,1fr) auto; gap: 12px; } .cb-simple-account { padding: 16px; } .cb-account-amount > strong { font-size: 15px; } .cb-account-amount small { display: block; margin-top: 3px; } .cb-account-main > button { grid-column: 2; grid-row: 2; } .cb-account-access { grid-column: 1; grid-row: 2; } .cb-disclosure > summary { padding: 14px 16px; } .cb-account-main .cb-icon { width: 34px; height: 34px; font-size: 15px; } }
    @media(max-width: 991px) { .cb-summary { grid-template-columns: repeat(2,minmax(0,1fr)); } }
    @media(max-width: 575px) { .cb-form-grid { grid-template-columns: 1fr; } .cb-filters > div { min-width: 100%; } }
</style>
@endpush
@endonce
