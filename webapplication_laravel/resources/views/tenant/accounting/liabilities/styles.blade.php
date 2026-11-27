@push('styles')
<style>
.liabilities-page { --loan-border: var(--bs-border-color, #e2e8f0); --loan-muted: var(--bs-secondary-color, #64748b); padding: 28px 12px 36px; color: var(--bs-body-color, #1e293b); }
.liabilities-header { display: flex; justify-content: space-between; align-items: center; gap: 20px; margin-bottom: 24px; }
.liabilities-eyebrow { display: flex; align-items: center; gap: 7px; color: var(--bs-primary, #2563eb); font-size: .75rem; font-weight: 700; margin-bottom: 8px; }
.liabilities-header h1 { font-size: clamp(1.45rem, 2.5vw, 1.85rem); letter-spacing: -.035em; font-weight: 700; margin: 0 0 7px; }
.liabilities-header p { color: var(--loan-muted); font-size: .875rem; margin: 0; max-width: 660px; }
.liabilities-new { white-space: nowrap; padding: 11px 18px; border-radius: 9px; font-size: .85rem; font-weight: 600; }
.liabilities-panel { background: var(--bs-body-bg, #fff); border: 1px solid var(--loan-border); border-radius: 12px; }
.liabilities-filter { padding: 16px 20px; margin-bottom: 20px; }
.liabilities-filter form { display: grid; grid-template-columns: minmax(180px, 1fr) minmax(170px, 240px) auto; gap: 16px; align-items: end; }
.liabilities-filter label { display: block; color: var(--loan-muted); font-size: .75rem; font-weight: 600; margin-bottom: 6px; }
.liabilities-filter .form-control, .liabilities-filter .form-select { font-size: .85rem; min-height: 40px; border-radius: 7px; }
.liabilities-filter-actions { display: flex; gap: 8px; }
.liabilities-filter-actions .btn { min-height: 40px; font-size: .85rem; border-radius: 7px; }
.liabilities-metrics { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-bottom: 24px; }
.liabilities-metric { padding: 18px 20px; }
.liabilities-metric-heading { display: flex; align-items: center; justify-content: space-between; gap: 10px; color: var(--loan-muted); font-size: .8rem; font-weight: 500; }
.liabilities-metric-heading i { font-size: 1rem; }
.liabilities-metric-value { font-size: clamp(1.2rem, 2vw, 1.65rem); line-height: 1.3; font-weight: 700; letter-spacing: -.03em; margin-top: 12px; overflow-wrap: anywhere; font-variant-numeric: tabular-nums; }
.liabilities-metric-value > span { font-size: .7rem; font-weight: 500; letter-spacing: 0; color: var(--loan-muted); }
.liabilities-metric-note { color: var(--loan-muted); font-size: .72rem; margin-top: 7px; }
.liabilities-tone-primary { --loan-accent: var(--bs-primary-text-emphasis, #2563eb); --loan-tint: var(--bs-primary-bg-subtle, #eff6ff); }
.liabilities-tone-danger { --loan-accent: var(--bs-danger-text-emphasis, #dc2626); --loan-tint: var(--bs-danger-bg-subtle, #fef2f2); }
.liabilities-tone-success { --loan-accent: var(--bs-success-text-emphasis, #15803d); --loan-tint: var(--bs-success-bg-subtle, #f0fdf4); }
.liabilities-metric .liabilities-metric-value { color: var(--loan-accent, var(--bs-body-color, #1e293b)); }
.liabilities-register { overflow: hidden; }
.liabilities-tabs { display: flex; gap: 8px; padding: 0 20px; overflow-x: auto; border-bottom: 1px solid var(--loan-border); background: var(--bs-tertiary-bg, #f8fafc); }
.liabilities-tab { display: flex; align-items: center; gap: 9px; padding: 17px 12px; border-bottom: 2px solid transparent; color: var(--loan-muted); text-decoration: none; white-space: nowrap; font-size: .8rem; font-weight: 600; }
.liabilities-tab:hover { color: var(--bs-primary, #2563eb); }
.liabilities-tab.is-active { color: var(--bs-primary, #2563eb); border-bottom-color: var(--bs-primary, #2563eb); }
.liabilities-tab small { font-size: .68rem; padding: 2px 7px; border-radius: 20px; background: var(--bs-secondary-bg, #e9eef5); color: var(--loan-muted); }
.liabilities-tab.is-active small { background: var(--bs-primary-bg-subtle, #dbeafe); color: var(--bs-primary-text-emphasis, #1d4ed8); }
.liabilities-section-heading { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 22px 24px; }
.liabilities-section-heading h2 { font-size: .95rem; font-weight: 650; margin: 0 0 5px; }
.liabilities-section-heading p { font-size: .75rem; color: var(--loan-muted); margin: 0; }
.liabilities-currency { font-size: .7rem; border: 1px solid var(--loan-border); border-radius: 6px; padding: 4px 8px; color: var(--loan-muted); }
.liabilities-table-scroll { width: 100%; overflow-x: auto; }
.liabilities-table { min-width: 800px; font-size: .82rem; }
.liabilities-table > thead > tr > th { background: var(--bs-tertiary-bg, #f8fafc); color: var(--loan-muted); font-size: .7rem; font-weight: 600; padding: 12px 18px; white-space: nowrap; border-top: 1px solid var(--loan-border); border-bottom: 1px solid var(--loan-border); }
.liabilities-table > tbody > tr > td { padding: 20px 18px; border-color: var(--loan-border); background: transparent; }
.liabilities-table > tbody > tr:last-child > td { border-bottom: 0; }
.liabilities-table > tfoot > tr > * { padding: 16px 18px; background: var(--bs-tertiary-bg, #f8fafc); border-color: var(--loan-border); }
.liabilities-table > tbody > tr:hover { background: var(--bs-tertiary-bg, #f8fafc); }
.liabilities-lender { color: var(--bs-body-color, #1e293b); font-weight: 650; text-decoration: none; }
.liabilities-lender:hover { color: var(--bs-primary, #2563eb); text-decoration: underline; }
.liabilities-meta { font-size: .7rem; color: var(--loan-muted); margin-top: 5px; }
.liabilities-money { font-variant-numeric: tabular-nums; font-weight: 650; white-space: nowrap; }
.liabilities-progress { height: 4px; max-width: 130px; margin: 9px 0 0 auto; background: var(--bs-secondary-bg, #e9eef5); border-radius: 8px; overflow: hidden; }
.liabilities-progress > span { display: block; height: 100%; background: var(--bs-success, #16a34a); border-radius: 8px; }
.liabilities-status { display: inline-flex; align-items: center; gap: 6px; font-size: .7rem; font-weight: 600; padding: 5px 9px; border-radius: 6px; color: var(--loan-accent); background: var(--loan-tint); white-space: nowrap; }
.liabilities-status > span { width: 5px; height: 5px; border-radius: 50%; background: currentColor; }
.liabilities-table .btn { font-size: .73rem; padding: 7px 11px; border-radius: 7px; }
.liabilities-account-code { font-family: var(--bs-font-monospace, monospace); color: var(--loan-muted); }
.liabilities-table-footer { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; padding: 16px 24px; border-top: 1px solid var(--loan-border); font-size: .75rem; color: var(--loan-muted); }
.liabilities-table-footer nav, .liabilities-table-footer .pagination { margin: 0; }
.liabilities-empty { padding: 50px 20px; text-align: center; }
.liabilities-empty > i { color: var(--loan-muted); font-size: 2rem; }
.liabilities-empty h3 { font-size: 1rem; margin: 16px 0 8px; }
.liabilities-empty p { color: var(--loan-muted); font-size: .8rem; margin-bottom: 20px; }
.liabilities-table > tbody > tr > .liabilities-empty-cell { padding: 48px 24px; text-align: center; color: var(--loan-muted); }
@media (max-width: 767.98px) {
    .liabilities-page { padding: 18px 0 28px; }
    .liabilities-header { align-items: flex-start; flex-direction: column; gap: 16px; }
    .liabilities-new { width: 100%; }
    .liabilities-filter { padding: 16px; }
    .liabilities-filter form { grid-template-columns: 1fr; gap: 12px; }
    .liabilities-filter-actions > .btn { flex: 1; }
    .liabilities-metrics { grid-template-columns: 1fr; gap: 10px; margin-bottom: 18px; }
    .liabilities-metric { padding: 15px 17px; }
    .liabilities-metric-value { margin-top: 8px; font-size: 1.5rem; }
    .liabilities-tabs { padding: 0 8px; gap: 0; }
    .liabilities-section-heading { padding: 18px 16px; }
    .liabilities-table-footer { padding: 16px; }
}
</style>
@endpush
