@extends('layouts.business')
@section('title', __('messages.tool_conditions') . ' - ' . __('messages.branch_tools'))
@section('content')
<div class="tool-conditions-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">{{ __('messages.tool_conditions') }}</h4>
            @if($branches->count() === 1)
                <p class="text-muted small mb-0">{{ $branches->first()->name }}</p>
            @endif
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('tenant.branch-tools.conditions.export.excel', request()->all()) }}" class="btn btn-sm btn-outline-secondary">{{ __('messages.export_excel') }}</a>
            <a href="{{ route('tenant.branch-tools.conditions.export.pdf', request()->all()) }}" class="btn btn-sm btn-outline-secondary">{{ __('messages.export_pdf') }}</a>
            <a href="{{ route('tenant.branch-tools.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ __('messages.back_to_tools') }}</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success" role="alert">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <div class="alert alert-success d-none" id="ajax-success-alert" role="status">
        <span id="ajax-alert-message">{{ __('messages.condition_updated_successfully') }}</span>
    </div>

    <div class="row g-3 mb-4">
        @foreach(['good' => $goodCount, 'damaged' => $damagedCount, 'lost' => $lostCount] as $condition => $count)
            <div class="col-4">
                <div class="card shadow-none h-100">
                    <div class="card-body p-3">
                        <div class="text-muted small mb-1">{{ __('messages.' . $condition) }}</div>
                        <div class="fs-4 fw-semibold" id="{{ $condition }}-count-display">{{ $count }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <form action="{{ route('tenant.branch-tools.conditions') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end mb-4">
        <div class="tool-condition-filter">
            <label for="tool-search" class="form-label small mb-1">{{ __('messages.search_tools') }}</label>
            <input type="search" id="tool-search" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="{{ __('messages.tool_name_or_code') }}" maxlength="150">
        </div>
        @if($branches->count() > 1)
            <div class="tool-condition-filter">
                <label for="branch_id" class="form-label small mb-1">{{ __('messages.branch') }}</label>
                <select name="branch_id" id="branch_id" class="form-select form-select-sm">
                    <option value="">{{ __('messages.all_branches') }}</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="tool-condition-filter">
            <label for="condition" class="form-label small mb-1">{{ __('messages.condition_status') }}</label>
            <select name="condition" id="condition" class="form-select form-select-sm">
                <option value="">{{ __('messages.all_conditions') }}</option>
                @foreach(['good', 'damaged', 'lost'] as $condition)
                    <option value="{{ $condition }}" @selected(request('condition') === $condition)>{{ __('messages.' . $condition) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-sm btn-primary">{{ __('messages.filter') }}</button>
        <a href="{{ route('tenant.branch-tools.conditions') }}" class="btn btn-sm btn-outline-secondary">{{ __('messages.reset') }}</a>
    </form>

    <div class="card shadow-none">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('messages.tool_details') }}</th>
                        @if($branches->count() > 1)
                            <th>{{ __('messages.branch_location') }}</th>
                        @endif
                        <th>{{ __('messages.condition_status') }}</th>
                        <th class="text-end">{{ __('messages.action_change_status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tools as $tool)
                        <tr id="tool-row-{{ $tool->id }}">
                            <td>
                                <div class="fw-semibold fs-14">{{ $tool->name }}</div>
                                <small class="text-muted">{{ $tool->code }}</small>
                            </td>
                            @if($branches->count() > 1)
                                <td>{{ $tool->branch?->name ?? '—' }}</td>
                            @endif
                            <td id="condition-badge-cell-{{ $tool->id }}">
                                @php
                                    $conditionColor = match ($tool->condition) {
                                        'good' => 'success',
                                        'damaged' => 'warning',
                                        default => 'danger',
                                    };
                                @endphp
                                <span class="badge bg-{{ $conditionColor }}-subtle text-{{ $conditionColor }}">{{ __('messages.' . $tool->condition) }}</span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm text-nowrap" role="group" aria-label="{{ __('messages.action_change_status') }}">
                                    @foreach(['good', 'damaged', 'lost'] as $condition)
                                        <button type="button" class="btn btn-outline-secondary btn-update-status {{ $tool->condition === $condition ? 'active' : '' }}"
                                            data-tool-id="{{ $tool->id }}" data-status="{{ $condition }}"
                                            data-url="{{ route('tenant.branch-tools.update-condition', $tool->id) }}"
                                            aria-pressed="{{ $tool->condition === $condition ? 'true' : 'false' }}">
                                            {{ __('messages.' . $condition) }}
                                        </button>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $branches->count() > 1 ? 4 : 3 }}" class="py-4 text-center text-muted">{{ __('messages.no_matching_machine_tools') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<style>
    .tool-conditions-page .card { border-radius: 8px; }
    .tool-conditions-page .tool-condition-filter { flex: 0 1 240px; min-width: 180px; }
    .tool-conditions-page .table { font-size: .875rem; }
    .tool-conditions-page .table th { font-size: .75rem; font-weight: 600; color: var(--bs-secondary-color, #64748b); white-space: nowrap; }
    .tool-conditions-page .table th, .tool-conditions-page .table td { padding: .85rem 1rem; }
    .tool-conditions-page .fs-4 { font-variant-numeric: tabular-nums; }
</style>
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const buttons = document.querySelectorAll('.btn-update-status');
        const ajaxAlert = document.getElementById('ajax-success-alert');
        const ajaxMessage = document.getElementById('ajax-alert-message');

        buttons.forEach(button => {
            button.addEventListener('click', function() {
                const toolId = this.dataset.toolId;
                const newStatus = this.dataset.status;
                const row = document.getElementById('tool-row-' + toolId);
                const toolName = row.querySelector('.fs-14').textContent.trim();
                const badgeCell = document.getElementById('condition-badge-cell-' + toolId);
                
                // If already active, do nothing
                if (this.classList.contains('active')) return;

                // Confirmation check
                let statusLabel = newStatus.toUpperCase();
                if (newStatus === 'good') statusLabel = "{{ __('messages.good') }}";
                else if (newStatus === 'damaged') statusLabel = "{{ __('messages.damaged') }}";
                else if (newStatus === 'lost') statusLabel = "{{ __('messages.lost') }}";

                let confirmMsg = "{{ __('messages.confirm_condition_change', ['name' => ':name', 'status' => ':status']) }}";
                confirmMsg = confirmMsg.replace(':name', toolName).replace(':status', statusLabel);

                if (!confirm(confirmMsg)) {
                    return;
                }

                const url = this.dataset.url;

                // Send AJAX request to update the status
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        condition: newStatus
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Deactivate all sibling buttons in this row
                        const siblingButtons = row.querySelectorAll('.btn-update-status');
                        siblingButtons.forEach(btn => {
                            btn.classList.remove('active');
                            btn.setAttribute('aria-pressed', 'false');
                        });

                        // Activate the clicked button
                        this.classList.add('active');
                        this.setAttribute('aria-pressed', 'true');

                        const badge = document.createElement('span');
                        const color = {good: 'success', damaged: 'warning', lost: 'danger'}[newStatus];
                        badge.className = `badge bg-${color}-subtle text-${color}`;
                        badge.textContent = statusLabel;
                        badgeCell.replaceChildren(badge);

                        // Retrieve and update counts displays if available
                        updateCounts();

                        // Show success alert
                        let successMsg = "{{ __('messages.condition_updated_successfully_status', ['status' => ':status']) }}";
                        successMsg = successMsg.replace(':status', statusLabel);
                        ajaxMessage.textContent = successMsg;
                        ajaxAlert.classList.remove('d-none');
                        setTimeout(() => {
                            ajaxAlert.classList.add('d-none');
                        }, 4000);
                    } else {
                        alert("{{ __('messages.error_updating_status') }}" + (data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert("{{ __('messages.network_error_updating_condition') }}");
                });
            });
        });

        function updateCounts() {
            // Recalculate Good, Damaged, Lost from DOM active states
            let good = 0;
            let damaged = 0;
            let lost = 0;

            document.querySelectorAll('tbody tr').forEach(tr => {
                const activeBtn = tr.querySelector('.btn-update-status.active');
                if (activeBtn) {
                    const status = activeBtn.dataset.status;
                    if (status === 'good') good++;
                    if (status === 'damaged') damaged++;
                    if (status === 'lost') lost++;
                }
            });

            // Update DOM headers
            const goodDisplay = document.getElementById('good-count-display');
            const damagedDisplay = document.getElementById('damaged-count-display');
            const lostDisplay = document.getElementById('lost-count-display');

            if (goodDisplay) goodDisplay.textContent = good;
            if (damagedDisplay) damagedDisplay.textContent = damaged;
            if (lostDisplay) lostDisplay.textContent = lost;
        }
    });
</script>
@endpush
@endsection
