<table class="table table-striped align-middle mb-0">
    <thead><tr>@foreach($columns as $column)<th>{{ __('service_reports.'.$column) }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse($rows as $row)
        <tr>@foreach($columns as $column)<td>@if(in_array($column, ['status', 'payout_status'], true)){{ __('service_reports.statuses.'.$row->$column) }}@elseif(in_array($column, ['is_primary'], true)){{ $row->$column ? __('service_reports.yes') : __('service_reports.no') }}@elseif(is_numeric($row->$column) && !in_array($column, ['code', 'request_number', 'record_no', 'sale_no'], true)){{ number_format((float) $row->$column, 2) }}@else{{ $row->$column ?? '—' }}@endif</td>@endforeach</tr>
    @empty
        <tr><td colspan="{{ count($columns) }}" class="text-center py-4">{{ __('service_reports.empty') }}</td></tr>
    @endforelse
    </tbody>
</table>
