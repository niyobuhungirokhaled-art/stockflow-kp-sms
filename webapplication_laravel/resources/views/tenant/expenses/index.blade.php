@extends('layouts.business')

@section('title', __('messages.expenses'))

@section('content')
@php
    $canCreateExpense = auth()->user()->hasPermission('manage_expenses') || auth()->user()->hasPermission('create_expenses');
    $canEditExpense = auth()->user()->hasPermission('manage_expenses') || auth()->user()->hasPermission('edit_expenses');
    $canDeleteExpense = auth()->user()->hasPermission('manage_expenses') || auth()->user()->hasPermission('delete_expenses');
@endphp
<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="mb-2">{{ __('messages.expenses_mgmt') }}</h3>
                        <p class="text-muted mb-0 small">{{ __('messages.track_manage_costs') }}</p>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ route('tenant.expenses.index', array_merge(request()->except(['page', 'view']), ['view' => 'account_summary'])) }}" class="btn btn-outline-primary rounded-pill px-4">
                        <i class="bi bi-bar-chart me-1" aria-hidden="true"></i> {{ __('expense_payment.summary') }}
                    </a>
                    @if($canCreateExpense)<a href="{{ route('tenant.expenses.create') }}" class="btn btn-primary rounded-pill px-4">
                        <i class="fas fa-plus me-2"></i> {{ __('messages.record_expense') }}
                    </a>@endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if(!empty($isEnterpriseFinance))
    @include('tenant.expenses.deferred_reminders')
@endif
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <form action="{{ route('tenant.expenses.index') }}" method="GET" class="row g-3 align-items-end">
                    @if(request('payment_status'))<input type="hidden" name="payment_status" value="{{ request('payment_status') }}">@endif
                    <div class="col-md-3">
                        <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.branch') }}</label>
                        <select name="branch_id" class="form-select border-0 bg-light">
                            <option value="" {{ (request()->has('branch_id') && !request()->filled('branch_id')) ? 'selected' : '' }}>{{ __('messages.all_branches') }}</option>
                            @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ (isset($selectedBranch) && $selectedBranch == $branch->id) ? 'selected' : '' }}>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.from_date') }}</label>
                        <input type="date" name="date_from" class="form-control border-0 bg-light" value="{{ request('date_from') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.to_date') }}</label>
                        <input type="date" name="date_to" class="form-control border-0 bg-light" value="{{ request('date_to') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.category') }}</label>
                        <select name="category" class="form-select border-0 bg-light">
                            <option value="">{{ __('messages.all_categories') }}</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ request('category') == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100 rounded-pill">{{ __('messages.apply_filter') }}</button>
                        <a href="{{ route('tenant.expenses.index') }}" class="btn btn-soft-secondary w-100 rounded-pill small">{{ __('messages.reset_filter') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<form id="bulkDeleteForm" action="{{ route('tenant.expenses.bulk-delete') }}" method="POST">
    @csrf
    @method('DELETE')

    <!-- Bulk Actions Bar (hidden by default) -->
    <div id="bulkActionsBar" class="d-none bg-danger-subtle border-danger-subtle border rounded-4 p-3 mb-4 d-flex align-items-center justify-content-between align-middle" style="background-color: rgba(239, 51, 64, 0.08) !important; border: 1px solid rgba(239, 51, 64, 0.2) !important;">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background-color: #ef3340 !important;">
                <i class="fas fa-trash fs-5"></i>
            </div>
            <div>
                <h6 class="fw-bold mb-0 text-dark">Bulk Actions</h6>
                <p class="text-muted small mb-0"><strong id="selectedExpensesCount" class="text-danger">0</strong> expenses selected.</p>
            </div>
        </div>
        <button type="button" id="bulkDeleteBtn" class="btn btn-danger rounded-pill px-4 fw-semibold d-flex align-items-center gap-2" style="font-size: 13px;">
            <i class="fas fa-trash"></i> Delete Selected
        </button>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4 border-0 py-3" style="width: 40px;">
                                        @if($canDeleteExpense)<input type="checkbox" id="selectAllExpenses" class="form-check-input">@endif
                                    </th>
                                    <th class="border-0 py-3 small text-uppercase fw-bold">{{ __('messages.date') }}</th>
                                    <th class="border-0 py-3 small text-uppercase fw-bold">{{ __('messages.title') }}</th>
                                    <th class="border-0 py-3 small text-uppercase fw-bold">{{ __('messages.category') }}</th>
                                    <th class="border-0 py-3 small text-uppercase fw-bold">{{ __('messages.branch') }}</th>
                                    <th class="border-0 py-3 small text-uppercase fw-bold">{{ __('accounting.expense_payment_account') }}</th>
                                    <th class="border-0 py-3 text-end pe-4 small text-uppercase fw-bold">{{ __('messages.amount') }}</th>
                                    <th class="border-0 py-3 text-center small text-uppercase fw-bold">{{ __('messages.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($expenses as $expense)
                                <tr>
                                    <td class="ps-4">
                                        @if($canDeleteExpense && !$expense->reversed_at && !$expense->pay_later)<input type="checkbox" name="expense_ids[]" value="{{ $expense->id }}" class="form-check-input expense-checkbox">@endif
                                    </td>
                                    <td>{{ $expense->expense_date->format('d M Y') }}</td>
                                <td>
                                    <div class="fw-bold d-flex align-items-center gap-2 flex-wrap">
                                        <span class="{{ $expense->reversed_at ? 'text-decoration-line-through text-muted' : '' }}">{{ $expense->title }}</span>
                                        @if($expense->reversed_at)
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill" style="font-size: 0.7rem;">Reversed</span>
                                        @endif
                                    </div>
                                    @if($expense->is_prepaid)<span class="badge bg-info text-dark">{{ __('prepaid.title') }}</span>@endif
                                    @include('tenant.expenses.prepaid_coverage')
                                    @if(!empty($isEnterpriseFinance)) @include('tenant.expenses.deferred_status') @endif
                                    @if($expense->expense_type === 'stock')
                                        <small class="d-block text-info">{{ __('messages.expense_from_stock') }} · {{ $expense->product?->name }} · {{ (float) $expense->quantity }} {{ $expense->product?->unit?->short_name }}</small>
                                    @endif
                                    @if($expense->accountingAccount)
                                        <small class="text-muted">{{ $expense->accountingAccount->code }} — {{ $expense->accountingAccount->name }}</small>
                                    @endif
                                    @if($expense->note)
                                    <small class="text-muted text-truncate d-block" style="max-width: 200px;">{{ $expense->note }}</small>
                                    @endif
                                    @if($expense->reversed_at && $expense->reversal_reason)
                                        <small class="text-warning d-block">Reversal: {{ $expense->reversal_reason }}</small>
                                    @endif
                                </td>
                                <td><span class="badge bg-soft-info text-info rounded-pill px-3 text-lowercase">{{ $expense->category ?? 'General' }}</span></td>
                                <td>{{ $expense->branch->name }}</td>
                                <td>
                                    @if($expense->expense_type === 'stock')
                                        <span class="text-muted">{{ __('expense_payment.stock') }}</span>
                                    @elseif($expense->paymentAccount)
                                        <span class="fw-semibold">{{ $expense->paymentAccount->name }}</span>
                                        <small class="d-block text-muted">{{ $expense->paymentAccount->code }}</small>
                                    @else
                                        <span class="text-muted">{{ __('expense_payment.not_recorded') }}</span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold pe-4 {{ $expense->reversed_at ? 'text-muted text-decoration-line-through' : 'text-danger' }}">
                                    {{ number_format($expense->amount, 2) }} {{ business_setting('currency', 'TZS') }}
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-soft-info rounded-pill px-3"
                                        data-bs-toggle="modal" data-bs-target="#expenseDetailsModal-{{ $expense->id }}">
                                        <i class="fas fa-eye me-1"></i> {{ __('messages.view_details') }}
                                    </button>
                                    @if(!empty($isEnterpriseFinance) && $expense->pay_later && !$expense->reversed_at && (float) $expense->balance > 0 && ($canEditExpense || auth()->user()->isBusinessOwner()))
                                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#expensePayment-{{ $expense->id }}">{{ __('deferred_expense.record_payment') }}</button>
                                    @endif
                                    @if($expense->reversed_at)
                                        @if(!empty($canViewJournals) && $expense->reversal_entry_id)
                                            <a href="{{ route('tenant.accounting.journals.show', $expense->reversal_entry_id) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                                <i class="bi bi-journal-text me-1"></i> Journal
                                            </a>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    @else
                                    <div class="dropdown d-inline-block">
                                        <button class="btn btn-soft-secondary btn-icon btn-sm rounded-circle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm">
                                            @if($canEditExpense && !$expense->is_prepaid && !$expense->pay_later)<li>
                                                <a class="dropdown-item" href="{{ route('tenant.expenses.edit', $expense) }}">
                                                    <i class="fas fa-edit me-2 text-primary"></i> {{ __('messages.edit') }}
                                                </a>
                                            </li>@endif
                                            @if(!empty($isEnterpriseFinance) && !empty($canReverseExpenseJournal) && (!$expense->pay_later || (float) $expense->paid_amount === 0.0))<li>
                                                <button type="button"
                                                    class="dropdown-item text-warning reverse-expense-journal-btn"
                                                    data-action="{{ route('tenant.expenses.reverse-journal', $expense) }}"
                                                    data-title="{{ $expense->title }}"
                                                    data-amount="{{ number_format($expense->amount, 2) }} {{ business_setting('currency', 'TZS') }}"
                                                    data-min-date="{{ $expense->expense_date->toDateString() }}">
                                                    <i class="bi bi-arrow-counterclockwise me-2"></i> Reverse Journal
                                                </button>
                                            </li>@endif
                                            @if($canDeleteExpense && !$expense->is_prepaid && !$expense->pay_later)<li>
                                                <form action="{{ route('tenant.expenses.destroy', $expense) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('messages.confirm_delete_expense') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger">
                                                        <i class="fas fa-trash me-2"></i> {{ __('messages.delete') }}
                                                    </button>
                                                </form>
                                            </li>@endif
                                        </ul>
                                    </div>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted small">
                                    <i class="fas fa-receipt fa-3x mb-3 d-block opacity-25"></i>
                                    {{ __('messages.no_expenses_found') }}
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        @if($expenses->count() > 0)
                        <tfoot class="bg-light border-top">
                            <tr>
                                <th colspan="6" class="text-end ps-4 py-3 small text-uppercase">{{ __('messages.total_this_page') }}:</th>
                                <th class="text-end pe-4 py-3 text-danger fs-5">
                                    {{ number_format($expenses->whereNull('reversed_at')->sum('amount'), 2) }} {{ business_setting('currency', 'TZS') }}
                                </th>
                                <th></th>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>
            @if($expenses->hasPages())
            <div class="card-footer bg-white border-top-0 py-4 d-flex justify-content-between align-items-center">
                <div class="small text-muted">
                    {{ __('messages.showing') }} {{ $expenses->firstItem() }} {{ __('messages.to') }} {{ $expenses->lastItem() }} {{ __('messages.of') }} {{ $expenses->total() }} {{ __('messages.results') }}
                </div>
                <div>
                    {{ $expenses->links() }}
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
</form>

@foreach($expenses as $expense)
    @include('tenant.expenses.details', ['expense' => $expense])
    @if(!empty($isEnterpriseFinance) && $expense->pay_later) @include('tenant.expenses.deferred_payment') @endif
@endforeach

<!-- Bulk Delete Confirmation Modal -->
<div class="modal fade" id="bulkDeleteConfirmModal" tabindex="-1" aria-labelledby="bulkDeleteConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom-0 pb-0 pt-4 px-4">
                <div class="rounded-circle d-flex align-items-center justify-content-center bg-danger-subtle text-danger" style="width: 48px; height: 48px;">
                    <i class="bi bi-exclamation-triangle fs-4"></i>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 pt-3 pb-2">
                <h5 class="modal-title fw-bold text-dark mb-2" id="bulkDeleteConfirmModalLabel">Delete Selected Expenses</h5>
                <p class="text-secondary mb-4">Are you sure you want to delete <strong id="bulkDeleteCountText" class="text-danger">0</strong> selected expenses? This action cannot be undone.</p>
            </div>
            <div class="modal-footer border-top-0 px-4 pb-4 pt-2">
                <button type="button" class="btn btn-light rounded-pill px-4 flex-grow-1 fw-semibold text-secondary" style="border: 1px solid #c8d6eb;" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                <button type="button" id="confirmBulkDeleteSubmit" class="btn btn-danger rounded-pill px-4 flex-grow-1 fw-semibold">Yes, Delete All Selected</button>
            </div>
        </div>
    </div>
</div>

@if(!empty($isEnterpriseFinance) && !empty($canReverseExpenseJournal))
<div class="modal fade" id="reverseExpenseJournalModal" tabindex="-1" aria-labelledby="reverseExpenseJournalModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="reverseExpenseJournalForm" action="" class="modal-content border-0 shadow-lg rounded-4">
            @csrf
            <div class="modal-header border-bottom-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold" id="reverseExpenseJournalModalLabel">Reverse Expense Journal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 pt-3 pb-2">
                <p class="small text-muted mb-3">
                    Reversing <strong id="reverseExpenseTitle"></strong> (<span id="reverseExpenseAmount"></span>) will post an offsetting journal entry in the General Ledger and restore stock if it was a stock expense.
                </p>
                <div class="mb-3">
                    <label for="reverseExpenseDate" class="form-label small fw-semibold">Reversal Date</label>
                    <input type="date" id="reverseExpenseDate" name="reversal_date" class="form-control" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                </div>
                <div class="mb-3">
                    <label for="reverseExpenseReason" class="form-label small fw-semibold">Reason *</label>
                    <textarea id="reverseExpenseReason" name="reason" class="form-control" rows="3" maxlength="1000" required placeholder="Explain why this expense journal is being reversed..."></textarea>
                </div>
            </div>
            <div class="modal-footer border-top-0 px-4 pb-4 pt-2">
                <button type="button" class="btn btn-light rounded-pill px-4 fw-semibold text-secondary" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                <button type="submit" class="btn btn-warning rounded-pill px-4 fw-semibold">Confirm Reversal</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        const selectAllCheckbox = $('#selectAllExpenses');
        const expenseCheckboxes = $('.expense-checkbox');
        const bulkActionsBar = $('#bulkActionsBar');
        const selectedCountSpan = $('#selectedExpensesCount');
        const bulkDeleteCountText = $('#bulkDeleteCountText');

        function updateBulkActionsBar() {
            const checkedCount = $('.expense-checkbox:checked').length;
            if (checkedCount > 0) {
                bulkActionsBar.removeClass('d-none');
                selectedCountSpan.text(checkedCount);
                bulkDeleteCountText.text(checkedCount);
            } else {
                bulkActionsBar.addClass('d-none');
            }
        }

        selectAllCheckbox.on('change', function() {
            expenseCheckboxes.prop('checked', this.checked);
            updateBulkActionsBar();
        });

        expenseCheckboxes.on('change', function() {
            const allChecked = expenseCheckboxes.length === $('.expense-checkbox:checked').length;
            selectAllCheckbox.prop('checked', allChecked);
            updateBulkActionsBar();
        });

        $('#bulkDeleteBtn').on('click', function() {
            const bulkModal = new bootstrap.Modal(document.getElementById('bulkDeleteConfirmModal'));
            bulkModal.show();
        });

        $('#confirmBulkDeleteSubmit').on('click', function() {
            $('#bulkDeleteForm').submit();
        });

        $('.reverse-expense-journal-btn').on('click', function() {
            const btn = $(this);
            $('#reverseExpenseJournalForm').attr('action', btn.data('action'));
            $('#reverseExpenseTitle').text(btn.data('title'));
            $('#reverseExpenseAmount').text(btn.data('amount'));
            $('#reverseExpenseDate').attr('min', btn.data('min-date'));
            $('#reverseExpenseReason').val('');
            new bootstrap.Modal(document.getElementById('reverseExpenseJournalModal')).show();
        });
    });
</script>
@endpush
