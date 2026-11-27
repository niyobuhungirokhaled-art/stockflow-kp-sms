@include('tenant.accounting.accounts.styles')
@once
@push('styles')
<style>
    #ob-page { width: 100%; }
    #ob-page .coa-header { align-items: flex-start; flex-wrap: wrap; }
    #ob-page .coa-header p { max-width: 720px; }
    #ob-page .coa-panel { border-radius: 8px; box-shadow: none; }
    #ob-page .fy-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .ob-section { margin-bottom: 16px; }
    .ob-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 16px; border-bottom: 1px solid var(--coa-line); }
    .ob-heading h2 { margin: 0; color: var(--coa-text); font-size: 15px; font-weight: 600; }
    .ob-heading p { color: var(--coa-muted); font-size: 13px; line-height: 1.5; margin: 4px 0 0; }
    .ob-scope-fields { display: grid; grid-template-columns: minmax(160px,.8fr) minmax(180px,1fr) minmax(220px,1.5fr); gap: 16px; padding: 16px; }
    #ob-page .form-label { display: block; margin-bottom: 6px; }
    .ob-suggestions summary { padding: 14px 16px; color: var(--coa-muted); font-weight: 600; cursor: pointer; }
    .ob-suggestions[open] summary { border-bottom: 1px solid var(--coa-line); }
    .ob-suggestion-intro { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 16px 0; }
    .ob-suggestion-intro p { margin: 0; color: var(--coa-muted); font-size: 13px; line-height: 1.5; }
    .ob-suggestion-grid { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 16px; padding: 16px; }
    .ob-suggestion-label { color: var(--coa-muted); font-size: 13px; display: flex; align-items: baseline; gap: 6px; }
    .ob-suggestion-value { color: var(--coa-text); font-weight: 600; font-variant-numeric: tabular-nums; font-size: 17px; margin-top: 6px; overflow-wrap: anywhere; }
    .ob-currency { color: var(--coa-muted); font-size: 12px; font-weight: 400; }
    .ob-ledger-grid { display: grid; gap: 16px; }
    .ob-account-panel { min-width: 0; }
    .ob-account-count { flex-shrink: 0; font-size: 12px; color: var(--coa-muted); }
    .ob-table { width: 100%; border-collapse: collapse; table-layout: fixed; color: var(--coa-text); }
    .ob-table th { color: var(--coa-muted); font-size: 12px; font-weight: 500; background: var(--coa-soft); }
    .ob-table th, .ob-table td { padding: 10px 16px; border-bottom: 1px solid var(--coa-line); vertical-align: middle; text-align: start; }
    .ob-table tbody tr:last-child td { border-bottom: 0; }
    .ob-table tbody tr:hover { background: var(--coa-hover); }
    .ob-table th:last-child { width: 240px; text-align: end; }
    .ob-table th small { margin-inline-start: 4px; font-size: inherit; font-weight: 400; }
    .ob-account-code { display: inline-block; min-width: 52px; margin-inline-end: 8px; font-size: 12px; color: var(--coa-muted); font-family: ui-monospace,monospace; overflow-wrap: anywhere; }
    .ob-account-name { font-size: 14px; font-weight: 500; overflow-wrap: anywhere; line-height: 1.5; }
    .ob-account-meta { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; margin-top: 3px; font-size: 12px; color: var(--coa-muted); }
    .ob-auto-badge { color: var(--coa-blue); }
    #ob-page .ob-table .form-control { min-height: 36px; padding: 6px 10px; width: 100%; font-size: 14px; font-variant-numeric: tabular-nums; text-align: end; }
    #ob-page .ob-table input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    #ob-page .ob-table input[type=number] { -moz-appearance: textfield; appearance: textfield; }
    .ob-table-empty { padding: 12px 0; color: var(--coa-muted); font-size: 13px; }
    .ob-summary { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); margin-top: 16px; }
    .ob-summary > div { padding: 16px; }
    .ob-summary > div + div { border-inline-start: 1px solid var(--coa-line); }
    .ob-summary span { display: block; color: var(--coa-muted); font-size: 13px; }
    .ob-summary strong { display: block; margin-top: 6px; font-size: 18px; font-weight: 600; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
    .ob-actionbar { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-top: 16px; }
    .ob-action-buttons { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
    .ob-action-note { max-width: 340px; color: var(--coa-muted); font-size: 12px; line-height: 1.5; }
    @media(max-width:991px) {
        .ob-scope-fields { grid-template-columns: repeat(2,minmax(0,1fr)); }
        .ob-description-field { grid-column: 1 / -1; }
        .ob-suggestion-intro { flex-wrap: wrap; }
    }
    @media(max-width:575px) {
        .ob-scope-fields, .ob-suggestion-grid, .ob-summary { grid-template-columns: 1fr; }
        .ob-description-field { grid-column: auto; }
        .ob-heading { padding: 12px; }
        .ob-table th, .ob-table td { padding: 10px 12px; }
        .ob-table th:last-child { width: 138px; }
        .ob-account-code { display: block; }
        .ob-summary > div { padding: 12px; }
        .ob-summary > div + div { border-inline-start: 0; border-top: 1px solid var(--coa-line); }
        .ob-actionbar { align-items: flex-start; flex-direction: column; }
        .ob-action-buttons { width: 100%; }
        .ob-action-buttons .coa-button-primary { flex: 1; white-space: normal; }
    }
</style>
@endpush
@endonce
