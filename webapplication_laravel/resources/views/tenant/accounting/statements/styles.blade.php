@include('tenant.accounting.years.styles')
@once
@push('styles')
<style>
    #statements-page { --statement-blue: #245fc5; --statement-orange: #995500; --statement-purple: #7945b4; --statement-green: #137355; --statement-red: #b33242; }
    [data-bs-theme="dark"] #statements-page { --statement-blue: #92baff; --statement-orange: #f5bb73; --statement-purple: #c5a3f5; --statement-green: #78d5ad; --statement-red: #ff9ba7; }
    #statements-page .statement-asset { --statement-accent: var(--statement-blue); }
    #statements-page .statement-liability { --statement-accent: var(--statement-orange); }
    #statements-page .statement-equity { --statement-accent: var(--statement-purple); }
    #statements-page .statement-income { --statement-accent: var(--statement-green); }
    #statements-page .statement-expense { --statement-accent: var(--statement-red); }
    #statements-page .statement-group td { background: color-mix(in srgb, var(--statement-accent) 10%, var(--coa-surface)); color: var(--statement-accent); border-inline-start: 3px solid var(--statement-accent); }
    #statements-page .statement-group strong { display: inline-flex; align-items: center; gap: 9px; }
    .statement-dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; flex-shrink: 0; }
    #statements-page .fy-table { min-width: 0; table-layout: fixed; }
    #statements-page .fy-table td:last-child:not([colspan]), #statements-page .fy-table th:last-child { width: 31%; }
    #statements-page .statement-account-link { display: flex; align-items: baseline; gap: 9px; color: var(--coa-text); font-weight: 400; line-height: 1.5; }
    #statements-page .statement-account-link > span:nth-child(2) { overflow-wrap: anywhere; }
    #statements-page .statement-account-link:hover { color: var(--statement-accent); }
    .statement-code { flex-shrink: 0; color: var(--statement-accent); background: color-mix(in srgb, var(--statement-accent) 10%, var(--coa-surface)); border-radius: 4px; padding: 1px 5px; font: 12px ui-monospace, monospace; }
    .statement-account-link i { flex-shrink: 0; font-size: 10px; color: var(--coa-muted); }
    .statement-amount { font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
    #statements-page .statement-zero .statement-amount { color: var(--coa-muted); }
    #statements-page .statement-negative { color: var(--statement-red); }
    #statements-page .statement-positive { color: var(--statement-green); }
    .statement-options { margin-top: 14px; color: var(--coa-muted); font-size: 13px; }
    .statement-options label { display: inline-flex; align-items: center; gap: 8px; cursor: pointer; }
    .statement-options input { accent-color: var(--coa-blue); }
    @media(max-width:575px) {
        #statements-page .fy-table td, #statements-page .fy-table th { padding: 10px; font-size: 13px; }
        #statements-page .statement-account-link { flex-wrap: wrap; gap: 4px 7px; }
        #statements-page .statement-account-link i { display: none; }
        #statements-page .fy-table td:last-child:not([colspan]), #statements-page .fy-table th:last-child { width: 34%; }
    }
</style>
@endpush
@endonce
