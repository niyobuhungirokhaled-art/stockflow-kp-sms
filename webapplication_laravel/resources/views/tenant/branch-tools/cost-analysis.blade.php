@extends('layouts.business')

@section('title', __('messages.cost_analysis') . ' - ' . __('messages.branch_tools'))

@section('content')
<div class="tool-cost-report">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">{{ __('messages.branch_tools_cost_analysis') }}</h4>
            <p class="text-muted small mb-0">{{ __('messages.valuation_and_financial_analysis') }}</p>
        </div>
        <a href="{{ route('tenant.branch-tools.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ __('messages.back_to_tools') }}
        </a>
    </div>

    <form action="{{ route('tenant.branch-tools.cost-analysis') }}" method="GET" class="d-flex flex-wrap align-items-end gap-2 mb-4">
        @if($branches->count() > 1)
            <div class="tool-cost-filter">
                <label for="branch_id" class="form-label small mb-1">{{ __('messages.filter_by_branch') }}</label>
                <select name="branch_id" id="branch_id" class="form-select form-select-sm">
                    <option value="">{{ __('messages.all_branches') }}</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <button type="submit" class="btn btn-primary btn-sm">{{ __('messages.apply_filter') }}</button>
        @if(request()->filled('branch_id'))
            <a href="{{ route('tenant.branch-tools.cost-analysis') }}" class="btn btn-outline-secondary btn-sm">{{ __('messages.reset') }}</a>
        @endif
    </form>

    <div class="row g-3 mb-4">
        @foreach([
            ['label' => __('messages.total_tools_investment'), 'value' => $totalInvestment],
            ['label' => __('messages.consumables_stock_value'), 'value' => $totalConsumablesCost],
            ['label' => __('messages.equipment_asset_value'), 'value' => $totalNonConsumablesCost],
        ] as $summary)
            <div class="col-md-4">
                <div class="card h-100 shadow-none">
                    <div class="card-body p-3">
                        <div class="text-muted small mb-2">{{ $summary['label'] }}</div>
                        <div class="tool-cost-amount fw-semibold"><span class="text-muted small fw-normal me-1">TZS</span>{{ number_format($summary['value'], 2) }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card shadow-none mb-4">
        <div class="card-body p-3 border-bottom">
            <h6 class="fw-semibold mb-0">{{ __('messages.detailed_tool_cost_ledger') }}</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('messages.tool_details') }}</th>
                        <th>{{ __('messages.branch') }}</th>
                        <th>{{ __('messages.type') }}</th>
                        <th>{{ __('messages.status') }}</th>
                        <th class="text-end">{{ __('messages.unit_cost') }} (TZS)</th>
                        <th class="text-end">{{ __('messages.stock_count') }}</th>
                        <th class="text-end">{{ __('messages.total_value') }} (TZS)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tools as $tool)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $tool->name }}</div>
                                <small class="text-muted">{{ $tool->code }}</small>
                            </td>
                            <td>{{ $tool->branch?->name ?? '—' }}</td>
                            <td class="text-muted">{{ $tool->type === 'consumable' ? __('messages.consumable_badge') : __('messages.equipment_badge') }}</td>
                            <td>
                                @if($tool->type === 'consumable')
                                    <span class="badge {{ $tool->stock_quantity > 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $tool->stock_quantity > 0 ? __('messages.in_stock') : __('messages.out_of_stock') }}</span>
                                @else
                                    @if($tool->on_work)
                                        <span class="badge bg-primary-subtle text-primary">{{ __('messages.tool_on_work') }}</span>
                                    @endif
                                    @if(in_array($tool->condition, ['good', 'damaged', 'lost'], true))
                                        <span class="badge {{ $tool->condition === 'good' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ __('messages.' . $tool->condition) }}</span>
                                    @else
                                        <span class="text-muted">{{ $tool->condition ?: '—' }}</span>
                                    @endif
                                @endif
                            </td>
                            <td class="text-end text-nowrap">{{ number_format($tool->cost_price, 2) }}</td>
                            <td class="text-end text-nowrap">{{ $tool->type === 'consumable' ? $tool->stock_quantity : 1 }} {{ $tool->unit }}</td>
                            <td class="text-end text-nowrap fw-semibold">{{ number_format($tool->type === 'consumable' ? $tool->stock_quantity * $tool->cost_price : $tool->cost_price, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-4 text-center text-muted">{{ __('messages.no_tool_valuation_entries') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-none">
        <div class="card-body p-3 border-bottom">
            <h6 class="fw-semibold mb-0">{{ __('messages.breakdown_by_branch') }}</h6>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('messages.branch_name') }}</th>
                        <th class="text-end">{{ __('messages.consumables') }} (TZS)</th>
                        <th class="text-end">{{ __('messages.equipment') }} (TZS)</th>
                        <th class="text-end">{{ __('messages.total_valuation') }} (TZS)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($branchCosts as $cost)
                        <tr>
                            <td>{{ $cost['name'] }}</td>
                            <td class="text-end text-nowrap">{{ number_format($cost['consumables'], 2) }}</td>
                            <td class="text-end text-nowrap">{{ number_format($cost['non_consumables'], 2) }}</td>
                            <td class="text-end text-nowrap fw-semibold">{{ number_format($cost['total'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-4 text-center text-muted">{{ __('messages.no_branch_cost_details') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .tool-cost-report .card { border-radius: 8px; }
    .tool-cost-report .tool-cost-filter { flex: 0 1 280px; min-width: 180px; }
    .tool-cost-report .tool-cost-amount { font-size: clamp(1.1rem, 1.6vw, 1.5rem); font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
    .tool-cost-report .table { font-size: .875rem; }
    .tool-cost-report .table th { font-size: .75rem; font-weight: 600; color: var(--bs-secondary-color, #64748b); white-space: nowrap; }
    .tool-cost-report .table th, .tool-cost-report .table td { padding: .85rem 1rem; }
    .tool-cost-report .text-end { font-variant-numeric: tabular-nums; }
</style>
@endsection
