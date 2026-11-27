@include('tenant.accounting.accounts.styles')
@once
@push('styles')
<style>
    #mapping-page { width: 100%; }
    #mapping-page .coa-header { align-items: flex-start; flex-wrap: wrap; }
    #mapping-page .coa-header p { max-width: 760px; }
    #mapping-page .fy-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    #mapping-page .coa-panel { border-radius: 8px; box-shadow: none; }
    .mapping-table { width: 100%; border-collapse: collapse; table-layout: fixed; color: var(--coa-text); }
    .mapping-table th { background: var(--coa-soft); color: var(--coa-muted); font-size: 12px; font-weight: 500; }
    .mapping-table th, .mapping-table td { width: 50%; padding: 14px 16px; text-align: start; vertical-align: middle; border-bottom: 1px solid var(--coa-line); }
    .mapping-table tbody tr:last-child td { border-bottom: 0; }
    .mapping-label { display: block; font-size: 14px; font-weight: 600; cursor: pointer; }
    .mapping-hint { margin: 4px 0 0; color: var(--coa-muted); font-size: 13px; line-height: 1.5; }
    .mapping-table .form-select { width: 100%; }
    .mapping-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; margin-top: 16px; }
    @media(max-width:767px) {
        .mapping-table, .mapping-table tbody, .mapping-table tr, .mapping-table td { display: block; width: 100%; }
        .mapping-table thead { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }
        .mapping-table td { border-bottom: 0; padding: 12px; }
        .mapping-table td + td { padding-top: 0; }
        .mapping-table tbody tr + tr { border-top: 1px solid var(--coa-line); }
        .mapping-actions .coa-button-primary { flex: 1; }
    }
</style>
@endpush
@endonce
