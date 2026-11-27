<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>body { font-family: DejaVu Sans, sans-serif; font-size: 9px; } table { width: 100%; border-collapse: collapse; } td, th { border: 1px solid #ddd; padding: 5px; overflow-wrap: break-word; } th { background: #eee; } h1 { font-size: 18px; }</style></head><body>
<h1>{{ __('service_reports.title') }} — {{ __('service_reports.types.'.$type) }}</h1>
<p>{{ __('service_reports.branch') }}: {{ $branches->firstWhere('id', $filters['branch_id'] ?? null)?->name ?? __('service_reports.all_branches') }} | {{ $filters['start_date'] ?? '—' }} — {{ $filters['end_date'] ?? '—' }}</p>
<p>{{ __('service_reports.count') }}: {{ $count }} @foreach($totals as $key => $value) | {{ __('service_reports.'.$key) }}: {{ number_format($value, 2) }} @endforeach</p>
@include('tenant.reports.service-module.table')
</body></html>
