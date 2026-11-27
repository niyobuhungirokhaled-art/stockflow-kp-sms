@once
@push('styles')
<style>
    .coa-page { --coa-surface: #fff; --coa-soft: #f8fafc; --coa-hover: #f4f7fb; --coa-line: #e7ecf3; --coa-text: #172b4d; --coa-muted: #5f6f87; --coa-blue: #3169e7; --coa-blue-soft: #edf3ff; --coa-success: #168568; --coa-shadow: 0 3px 18px rgba(24,45,80,.025); color: var(--coa-text); font-size: 14px; padding-bottom: 16px; }
    [data-bs-theme="dark"] .coa-page { --coa-surface: #111d32; --coa-soft: #142138; --coa-hover: #182943; --coa-line: #25334a; --coa-text: #e4ecfa; --coa-muted: #92a3bf; --coa-blue: #83aaff; --coa-blue-soft: #1d3155; --coa-success: #70d4b3; --coa-shadow: 0 3px 18px rgba(0,0,0,.06); }
    .coa-page *, .coa-page *::before, .coa-page *::after { box-sizing: border-box; }
    .coa-header { display: flex; align-items: center; justify-content: space-between; gap: 20px; margin: 0 0 18px; }
    .coa-eyebrow { display: flex; align-items: center; gap: 10px; color: var(--coa-muted); font-size: 13px; font-weight: 600; letter-spacing: .035em; margin-bottom: 6px; }
    .coa-plan { display: inline-flex; align-items: center; gap: 5px; color: var(--coa-blue); background: var(--coa-blue-soft); border: 1px solid color-mix(in srgb,var(--coa-blue) 15%,transparent); border-radius: 6px; padding: 3px 7px; font-size: 12px; letter-spacing: 0; }
    .coa-header h1 { margin: 0 0 8px; color: var(--coa-text); font-size: clamp(23px,2.2vw,30px); font-weight: 700; letter-spacing: -.8px; line-height: 1.25; }
    .coa-header p { margin: 0; color: var(--coa-muted); font-size: 14px; line-height: 1.6; }
    .coa-button { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 38px; border: 1px solid var(--coa-line); border-radius: 8px; padding: 7px 12px; background: var(--coa-surface); color: var(--coa-text); font: inherit; font-size: 14px; font-weight: 600; line-height: 1.4; text-decoration: none; cursor: pointer; white-space: nowrap; transition: background .15s,border-color .15s; }
    .coa-button:hover { background: var(--coa-hover); color: var(--coa-text); border-color: var(--coa-muted); }
    .coa-button-primary { background: #3169e7; border-color: #3169e7; color: #fff; box-shadow: 0 3px 6px #3169e71c; }
    .coa-button-primary:hover { color: #fff; background: #2458cc; border-color: #2458cc; }
    .coa-button-danger { color: #dc5963; border-color: #dc596340; background: #dc59630a; }
    .coa-button-danger:hover { color: #c8404b; border-color: #dc5963; background: #dc596318; }
    .coa-page button:focus-visible, .coa-page a:focus-visible, .coa-page summary:focus-visible { outline: 3px solid var(--coa-blue); outline-offset: 3px; }
    .coa-categories { display: grid; grid-template-columns: repeat(5,minmax(0,1fr)); gap: 10px; margin-bottom: 16px; }
    .coa-type-asset { --coa-accent: #4b85f5; --coa-tint: #4b85f512; }
    .coa-type-liability { --coa-accent: #ed9950; --coa-tint: #ed995012; }
    .coa-type-equity { --coa-accent: #a180e8; --coa-tint: #a180e812; }
    .coa-type-income { --coa-accent: #36b69a; --coa-tint: #36b69a12; }
    .coa-type-expense { --coa-accent: #e47b8a; --coa-tint: #e47b8a12; }
    .coa-category { display: flex; align-items: center; gap: 12px; text-align: left; border: 1px solid var(--coa-line); border-radius: 11px; padding: 12px; background: var(--coa-surface); box-shadow: var(--coa-shadow); cursor: pointer; min-width: 0; transition: border-color .15s,background .15s; }
    .coa-category:hover, .coa-category.is-selected { border-color: var(--coa-accent); background: color-mix(in srgb,var(--coa-accent) 5%,var(--coa-surface)); }
    .coa-category-icon { width: 40px; height: 40px; border-radius: 10px; display: grid; place-items: center; flex-shrink: 0; background: var(--coa-tint); color: var(--coa-accent); font-size: 19px; }
    .coa-category-content { display: flex; flex-direction: column; gap: 5px; min-width: 0; }
    .coa-category-name { color: var(--coa-text); font-size: 15px; font-weight: 650; }
    .coa-category-count { color: var(--coa-muted); font-size: 13px; }
    .coa-category-arrow { margin-left: auto; color: var(--coa-muted); font-size: 14px; opacity: .7; }
    .coa-panel { background: var(--coa-surface); border: 1px solid var(--coa-line); border-radius: 12px; box-shadow: var(--coa-shadow); overflow: hidden; }
    .coa-panel-heading { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 14px 16px; }
    .coa-section-title { display: flex; align-items: center; gap: 12px; }
    .coa-section-icon { display: grid; place-items: center; width: 38px; height: 38px; border-radius: 9px; border: 1px solid var(--coa-line); color: var(--coa-muted); font-size: 17px; }
    .coa-section-title h2, .coa-form-heading h2 { margin: 0; font-size: 16px; font-weight: 650; color: var(--coa-text); }
    .coa-section-title p, .coa-form-heading p { margin: 5px 0 0; font-size: 13px; line-height: 1.6; color: var(--coa-muted); }
    .coa-totals { display: flex; align-items: center; gap: 12px; font-size: 13px; color: var(--coa-muted); }
    .coa-separator { width: 3px; height: 3px; border-radius: 50%; background: var(--coa-muted); }
    .coa-toolbar { display: flex; justify-content: space-between; align-items: center; gap: 14px; padding: 0 16px 12px; }
    .coa-search { display: flex; align-items: center; gap: 10px; min-height: 38px; width: min(100%,400px); margin: 0; padding: 0 12px; border: 1px solid var(--coa-line); border-radius: 8px; color: var(--coa-muted); background: var(--coa-soft); }
    .coa-search:focus-within { border-color: var(--coa-blue); box-shadow: 0 0 0 3px var(--coa-blue-soft); }
    .coa-search input { border: 0; background: transparent; outline: 0; padding: 7px 0; min-width: 0; width: 100%; font: inherit; font-size: 14px; color: var(--coa-text); }
    .coa-search input::placeholder { color: var(--coa-muted); opacity: 1; }
    .coa-search-key { font-size: 13px; padding-left: 8px; border-left: 1px solid var(--coa-line); }
    .coa-toolbar-actions { display: flex; align-items: center; gap: 6px; }
    .coa-button-filter { min-height: 38px; font-size: 13px; padding: 6px 11px; }
    .coa-button-filter.is-selected { color: var(--coa-blue); background: var(--coa-blue-soft); border-color: transparent; }
    .coa-toolbar-divider { width: 1px; height: 18px; background: var(--coa-line); margin: 0 6px; }
    .coa-icon-button { width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid transparent; border-radius: 6px; background: transparent; color: var(--coa-muted); font-size: 14px; cursor: pointer; text-decoration: none; }
    .coa-icon-button:hover { color: var(--coa-blue); background: var(--coa-blue-soft); border-color: color-mix(in srgb,var(--coa-blue) 15%,transparent); }
    .coa-tree-scroll { overflow-x: auto; }
    .coa-tree-grid { min-width: 700px; }
    .coa-row { display: grid; grid-template-columns: minmax(280px,1fr) 100px 150px 110px 76px; align-items: center; gap: 12px; min-height: 44px; padding: 0 16px; border-bottom: 1px solid var(--coa-line); font-size: 14px; color: var(--coa-text); }
    .coa-columns { min-height: 38px; border-top: 1px solid var(--coa-line); background: var(--coa-soft); font-size: 12px; font-weight: 600; letter-spacing: .045em; text-transform: uppercase; color: var(--coa-muted); }
    .coa-action-label { font-size: 0; }
    .coa-tree-list { list-style: none; padding: 0; margin: 0; }
    .coa-tree-item[hidden] { display: none; }
    .coa-tree-item summary { list-style: none; cursor: pointer; }
    .coa-tree-item summary::marker, .coa-tree-item summary::-webkit-details-marker { display: none; content: ''; }
    .coa-group-row { background: color-mix(in srgb,var(--coa-soft) 50%,var(--coa-surface)); }
    .coa-row:not(.coa-columns):hover { background: var(--coa-hover); }
    .coa-root > details > summary { min-height: 56px; background: var(--coa-surface); }
    .coa-root + .coa-root { border-top: 3px solid var(--coa-soft); }
    .coa-root > details > summary .coa-account-icon { background: var(--coa-tint); color: var(--coa-accent); width: 31px; height: 31px; font-size: 15px; border-radius: 8px; }
    .coa-account-cell { display: flex; align-items: center; gap: 9px; min-width: 0; padding-left: calc(var(--coa-depth) * 22px); }
    .coa-chevron { flex-shrink: 0; font-size: 12px; color: var(--coa-muted); transition: transform .15s; width: 12px; }
    .coa-tree-item > details[open] > summary .coa-chevron { transform: rotate(90deg); }
    .coa-account-icon { flex-shrink: 0; display: grid; place-items: center; width: 22px; height: 24px; color: var(--coa-muted); font-size: 16px; }
    .coa-group-row .coa-account-icon { color: var(--coa-accent); }
    .coa-account-name { min-width: 0; font-weight: 500; overflow-wrap: anywhere; padding: 6px 0; line-height: 1.4; }
    .coa-group-row .coa-account-name { font-weight: 600; }
    .coa-root-caption { display: block; margin-top: 3px; color: var(--coa-muted); font-size: 12px; font-weight: 400; }
    .coa-child-count { flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; min-width: 23px; height: 22px; background: var(--coa-soft); border: 1px solid var(--coa-line); border-radius: 5px; color: var(--coa-muted); font-size: 12px; padding: 0 4px; }
    .coa-leaf-line { width: 12px; height: 13px; border-left: 1px solid var(--coa-line); border-bottom: 1px solid var(--coa-line); align-self: flex-start; margin-top: 12px; flex-shrink: 0; }
    .coa-account-code { color: var(--coa-muted); font-family: ui-monospace,SFMono-Regular,Consolas,monospace; font-size: 13px; letter-spacing: .025em; }
    .coa-balance { display: inline-flex; align-items: center; gap: 6px; color: var(--coa-muted); font-size: 13px; }
    .coa-balance-mark { font-family: ui-monospace,monospace; font-size: 12px; font-weight: 600; width: 28px; height: 25px; display: grid; place-items: center; border-radius: 5px; border: 1px solid var(--coa-line); background: var(--coa-soft); color: var(--coa-text); }
    .coa-status { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; }
    .coa-status > span { height: 5px; width: 5px; border-radius: 50%; background: currentColor; }
    .coa-status-active { color: var(--coa-success); }
    .coa-status-inactive, .coa-readonly-mark { color: var(--coa-muted); }
    .coa-row-action { display: flex; justify-content: flex-end; }
    .coa-panel-footer { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 10px 16px; color: var(--coa-muted); font-size: 12px; line-height: 1.6; }
    .coa-panel-footer > span:last-child { display: flex; align-items: center; gap: 6px; }
    .coa-empty { padding: 40px 16px; text-align: center; }
    .coa-empty-icon { width: 76px; height: 76px; margin: 0 auto 25px; border: 1px solid var(--coa-line); box-shadow: 0 0 0 9px var(--coa-soft); border-radius: 20px; display: grid; place-items: center; font-size: 30px; color: var(--coa-blue); background: var(--coa-blue-soft); }
    .coa-empty .coa-eyebrow { justify-content: center; }
    .coa-empty h2 { color: var(--coa-text); font-size: 23px; letter-spacing: -.5px; }
    .coa-empty p { color: var(--coa-muted); font-size: 14px; max-width: 470px; margin: 12px auto 24px; line-height: 1.8; }
    .coa-no-results { text-align: center; padding: 28px 16px; color: var(--coa-muted); }
    .coa-no-results > i { font-size: 24px; }
    .coa-no-results h3 { font-size: 15px; color: var(--coa-text); margin: 12px 0 6px; }
    .coa-no-results p { font-size: 14px; margin: 0; }
    .coa-form-layout { display: grid; grid-template-columns: minmax(0,1fr) 280px; gap: 16px; align-items: start; }
    .coa-form-heading { padding: 14px 16px; border-bottom: 1px solid var(--coa-line); }
    .coa-form-fields { padding: 16px; }
    .coa-page .form-label { color: var(--coa-text); font-size: 14px; font-weight: 600; margin-bottom: 8px; }
    .coa-page .form-control, .coa-page .form-select { border-color: var(--coa-line); border-radius: 8px; background-color: var(--coa-surface); color: var(--coa-text); font-size: 14px; min-height: 38px; padding: 7px 10px; }
    .coa-page .form-control:focus, .coa-page .form-select:focus { border-color: var(--coa-blue); box-shadow: 0 0 0 3px var(--coa-blue-soft); }
    .coa-page .form-control[readonly], .coa-page .form-select:disabled { background-color: var(--coa-soft); color: var(--coa-muted); opacity: 1; }
    .coa-page .form-text { color: var(--coa-muted); font-size: 13px; line-height: 1.6; margin-top: 8px; }
    .coa-form-footer { display: flex; justify-content: flex-end; gap: 10px; padding: 12px 16px; border-top: 1px solid var(--coa-line); background: var(--coa-soft); }
    .coa-guide { padding: 16px; }
    .coa-guide-heading { display: flex; align-items: center; gap: 8px; color: var(--coa-text); font-size: 14px; font-weight: 600; margin: 0 0 16px; }
    .coa-guide-heading i { color: var(--coa-blue); }
    .coa-guide-section + .coa-guide-section { margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--coa-line); }
    .coa-guide-section h3 { font-size: 14px; color: var(--coa-text); margin: 0 0 8px; }
    .coa-guide-section p { font-size: 13px; color: var(--coa-muted); line-height: 1.8; margin: 0; }
    @media (max-width: 1199px) { .coa-category { padding: 10px 12px; gap: 8px; } .coa-category-icon { width: 32px; height: 32px; font-size: 16px; } .coa-category-arrow { display: none; } .coa-row { grid-template-columns: minmax(230px,1fr) 80px 130px 90px 36px; gap: 8px; } .coa-form-layout { grid-template-columns: minmax(0,1fr) 240px; gap: 16px; } }
    @media (max-width: 767px) { .coa-categories { display: flex; overflow-x: auto; gap: 10px; padding-bottom: 4px; margin-bottom: 16px; } .coa-category { min-width: 150px; } .coa-header { align-items: flex-start; margin-bottom: 16px; } .coa-header .coa-button { padding: 7px 12px; } .coa-header p { font-size: 14px; } .coa-panel-heading { padding: 12px; flex-wrap: wrap; } .coa-totals { padding-left: 50px; } .coa-toolbar { padding: 0 12px 10px; flex-wrap: wrap; } .coa-search { width: 100%; } .coa-toolbar-actions { width: 100%; } .coa-toolbar-divider { margin-left: auto; } .coa-panel-footer { padding: 10px 12px; align-items: flex-start; flex-direction: column; gap: 6px; } .coa-form-layout { grid-template-columns: 1fr; } .coa-form-heading, .coa-form-fields { padding: 14px; } .coa-form-footer { padding: 10px 14px; } }
    @media (max-width: 575px) {
        .coa-header { flex-wrap: wrap; gap: 14px; }
        .coa-tree-grid { min-width: 0; }
        .coa-row { grid-template-columns: minmax(0,1fr) 54px 34px; gap: 5px; padding: 7px 12px; }
        .coa-account-cell { padding-left: calc(var(--coa-depth) * 12px); gap: 6px; grid-column: 1; grid-row: 1; }
        .coa-account-name { padding: 3px 0; }
        .coa-child-count { display: none; }
        .coa-row > span:nth-child(2) { grid-column: 2; grid-row: 1; }
        .coa-row > span:nth-child(3) { grid-column: 1; grid-row: 2; padding-left: calc(var(--coa-depth) * 12px + 24px); }
        .coa-row > span:nth-child(4) { grid-column: 2 / 4; grid-row: 2; justify-self: end; }
        .coa-row > span:nth-child(5) { grid-column: 3; grid-row: 1; }
        .coa-columns > span:nth-child(3), .coa-columns > span:nth-child(4) { display: none; }
        .coa-columns { grid-template-rows: 1fr; }
        .coa-root > details > summary { min-height: 66px; }
        .coa-balance { font-size: 12px; }
        .coa-balance-mark { font-size: 11px; height: 22px; width: 25px; }
        .coa-row > span.coa-action-label { display: none; }
    }
    @media (prefers-reduced-motion: reduce) { .coa-page * { transition: none !important; } }
</style>
@endpush
@endonce
