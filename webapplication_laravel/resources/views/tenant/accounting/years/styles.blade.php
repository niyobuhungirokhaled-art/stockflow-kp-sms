@include('tenant.accounting.accounts.styles')
@once
@push('styles')
<style>
    .fy-table-scroll { overflow-x: auto; }
    .fy-table { border-collapse: collapse; width: 100%; min-width: 620px; color: var(--coa-text); font-size: 14px; }
    .fy-table th { background: var(--coa-soft); color: var(--coa-muted); font-size: 12px; text-transform: uppercase; letter-spacing: .03em; font-weight: 600; }
    .fy-table th, .fy-table td { padding: 12px 16px; border-bottom: 1px solid var(--coa-line); vertical-align: middle; }
    .fy-table tbody tr:hover { background: var(--coa-hover); }
    .fy-table tbody tr:last-child td { border-bottom: 0; }
    .fy-table a { color: var(--coa-blue); text-decoration: none; font-weight: 600; }
    .fy-muted { color: var(--coa-muted); font-size: 13px; }
    .fy-status { display: inline-flex; align-items: center; gap: 6px; border-radius: 6px; padding: 4px 8px; font-size: 13px; background: var(--coa-soft); color: var(--coa-muted); white-space: nowrap; }
    .fy-status-open { background: #28a98212; color: var(--coa-success); }
    .fy-status-closed { background: #d1923c15; color: #b68135; }
    [data-bs-theme="dark"] .fy-status-closed { color: #e6b66f; }
    .fy-stats { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 12px; margin-bottom: 16px; }
    .fy-stat { padding: 14px 16px; }
    .fy-stat strong { display: block; color: var(--coa-text); font-size: 24px; margin-top: 5px; }
    .fy-section { margin-bottom: 20px; }
    .fy-date-range { white-space: nowrap; }
    .fy-current { background: var(--coa-blue-soft); }
    .fy-now { color: var(--coa-blue); font-size: 12px; margin-left: 7px; }
    .fy-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .fy-reason { max-width: 420px; white-space: pre-wrap; overflow-wrap: anywhere; }
    .fy-notice { margin-bottom: 16px; border: 1px solid var(--coa-line); background: var(--coa-soft); border-radius: 8px; padding: 12px 16px; color: var(--coa-muted); line-height: 1.6; font-size: 13px; }
    .coa-page .coa-button:disabled { opacity: .5; cursor: not-allowed; }
    .fy-dialog { width: min(480px,calc(100% - 32px)); padding: 20px; color: var(--coa-text); background: var(--coa-surface); border: 1px solid var(--coa-line); border-radius: 12px; box-shadow: 0 16px 60px #0004; }
    .fy-dialog::backdrop { background: #07122599; backdrop-filter: blur(3px); }
    .fy-dialog h2 { color: var(--coa-text); font-size: 20px; margin: 0 0 10px; }
    .fy-dialog p { color: var(--coa-muted); font-size: 14px; line-height: 1.6; }
    .fy-dialog .fy-actions { margin-top: 18px; justify-content: flex-end; }
    @media(max-width:575px) { .fy-stats { gap: 8px; } .fy-stat { padding: 12px; } .fy-stat strong { font-size: 22px; } .fy-stat .fy-muted { font-size: 12px; } }
</style>
@endpush
@endonce
