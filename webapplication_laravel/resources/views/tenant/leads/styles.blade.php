@push('styles')
<style>
.leads-page { --ld-bg:#fff; --ld-soft:#f8fafc; --ld-text:#0f172a; --ld-muted:#64748b; --ld-border:#e2e8f0; color:var(--ld-text); width:100%; }
html[data-bs-theme="dark"] .leads-page { --ld-bg:#0f172a; --ld-soft:#131e33; --ld-text:#f1f5f9; --ld-muted:#94a3b8; --ld-border:#263248; }
.leads-page .ld-card { background:var(--ld-bg); border:1px solid var(--ld-border); border-radius:14px; }
.leads-page .ld-muted { color:var(--ld-muted); }
.leads-page .ld-title { font-weight:700; letter-spacing:-.025em; }
.leads-page .ld-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; }
.leads-page .ld-stat { padding:18px; }
.leads-page .ld-stat strong { display:block; font-size:1.6rem; font-variant-numeric:tabular-nums; }
.leads-page .ld-stat span { font-size:.8rem; color:var(--ld-muted); }
.leads-page .form-control, .leads-page .form-select { background-color:var(--ld-bg); color:var(--ld-text); border-color:var(--ld-border); border-radius:8px; min-height:42px; }
.leads-page .form-control::placeholder { color:var(--ld-muted); }
.leads-page .form-label { font-size:.82rem; font-weight:600; }
.leads-page .ld-section { padding:20px; border-bottom:1px solid var(--ld-border); }
.leads-page .ld-link { color:var(--ld-text); text-decoration:none; font-weight:600; }
.leads-page .ld-link:hover { color:#3b82f6; text-decoration:underline; }
.leads-page .ld-row, .leads-page .ld-list-head { display:grid; grid-template-columns:minmax(180px,1.5fr) 110px 125px 150px 160px 80px; gap:16px; align-items:center; padding:18px 20px; }
.leads-page .ld-row { border-top:1px solid var(--ld-border); font-size:.85rem; }
.leads-page .ld-list-head { background:var(--ld-soft); color:var(--ld-muted); font-size:.7rem; text-transform:uppercase; }
.leads-page .ld-activity { border-left:2px solid var(--ld-border); margin-left:6px; padding:0 0 22px 20px; }
.leads-page .ld-activity:last-child { padding-bottom:0; }
.leads-page .ld-note { white-space:pre-wrap; overflow-wrap:anywhere; }
.leads-page .ld-follow-up { border:1px solid var(--ld-border); border-radius:10px; padding:14px; margin-bottom:12px; }
.leads-page .ld-item-row { display:grid; grid-template-columns:minmax(150px,1fr) 90px 120px 38px; gap:10px; align-items:end; padding:12px 0; }
.leads-page .ld-item-product { min-width:0; }
.leads-page .ld-empty { padding:48px 20px; text-align:center; }
.leads-page .btn { border-radius:8px; }
.leads-page .select2-container--bootstrap-5 .select2-selection { background-color:var(--ld-bg) !important; color:var(--ld-text) !important; border:1px solid var(--ld-border) !important; border-radius:8px !important; min-height:42px !important; display:flex; align-items:center; }
.leads-page .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered { color:var(--ld-text) !important; line-height:1.5 !important; padding-left:12px !important; }
.leads-page .select2-container--bootstrap-5 .select2-selection--single .select2-selection__placeholder { color:var(--ld-muted) !important; }
html[data-bs-theme="dark"] .select2-dropdown { background-color:#0f172a !important; border-color:#263248 !important; color:#f1f5f9 !important; }
html[data-bs-theme="dark"] .select2-container--bootstrap-5 .select2-dropdown .select2-search .select2-search__field { background-color:#131e33 !important; border-color:#263248 !important; color:#f1f5f9 !important; }
html[data-bs-theme="dark"] .select2-container--bootstrap-5 .select2-results__option { color:#f1f5f9 !important; }
.select2-container--bootstrap-5 .select2-results__option--highlighted { background-color:#2563eb !important; color:#fff !important; }
@media(max-width:1199px) { .leads-page .ld-row,.leads-page .ld-list-head { grid-template-columns:minmax(160px,1fr) 95px 100px 120px 130px 70px; gap:10px; } }
@media(max-width:991px) { .leads-page .ld-list-head {display:none} .leads-page .ld-row {grid-template-columns:1fr 1fr; gap:16px} .leads-page .ld-row-main {grid-column:1/-1} .leads-page .ld-stats {grid-template-columns:1fr 1fr} }
@media(max-width:575px) { .leads-page .ld-item-row {grid-template-columns:1fr 1fr 38px} .leads-page .ld-item-product {grid-column:1/-1} .leads-page .ld-section {padding:16px} }
</style>
@endpush
