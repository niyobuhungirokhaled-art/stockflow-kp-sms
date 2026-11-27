@extends('layouts.business')
@section('title', __('leads.title'))
@include('tenant.leads.styles')
@section('content')
<div class="leads-page">
    @include('tenant.leads.alerts')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><h1 class="h3 ld-title mb-1">{{ __('leads.title') }}</h1><p class="ld-muted small mb-0">{{ __('leads.subtitle') }}</p></div>
        @if($access->allows(auth()->user(), 'create'))<a class="btn btn-primary px-3" href="{{ route('tenant.leads.create') }}"><i class="bi bi-plus-lg me-1"></i>{{ __('leads.add') }}</a>@endif
    </div>
    <div class="ld-stats mb-4">
        @foreach(['total_leads','pending_follow_ups','won_leads','conversion_rate'] as $key)
            <div class="ld-card ld-stat"><span>{{ __('leads.'.$key) }}</span><strong>{{ number_format($stats[$key], $key === 'conversion_rate' ? 1 : 0) }}{{ $key === 'conversion_rate' ? '%' : '' }}</strong></div>
        @endforeach
    </div>
    <div class="ld-card">
        <form class="ld-section" method="GET">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-4"><label for="lead-search" class="form-label">{{ __('leads.search') }}</label><input type="search" class="form-control" id="lead-search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="150" placeholder="{{ __('leads.search_hint') }}"></div>
                <div class="col-6 col-lg-2"><label for="status" class="form-label">{{ __('leads.status') }}</label><select class="form-select" id="status" name="status"><option value="">{{ __('leads.all') }}</option>@foreach(\App\Models\SalesLead::STATUSES as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('leads.'.$status) }}</option>@endforeach</select></div>
                <div class="col-6 col-lg-2"><label for="branch_id" class="form-label">{{ __('leads.branch') }}</label><select class="form-select" id="branch_id" name="branch_id"><option value="">{{ __('leads.all') }}</option>@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected(($filters['branch_id'] ?? '') == $branch->id)>{{ $branch->name }}</option>@endforeach</select></div>
                <div class="col-6 col-lg-2"><label for="follow_up" class="form-label">{{ __('leads.follow_ups') }}</label><select class="form-select" id="follow_up" name="follow_up"><option value="">{{ __('leads.all') }}</option>@foreach(['due','upcoming'] as $key)<option value="{{ $key }}" @selected(($filters['follow_up'] ?? '') === $key)>{{ __('leads.'.$key) }}</option>@endforeach</select></div>
                <div class="col-6 col-lg-2 d-flex gap-2"><button class="btn btn-primary" type="submit">{{ __('leads.filter') }}</button><a class="btn btn-outline-secondary" href="{{ route('tenant.leads.index') }}">{{ __('leads.reset') }}</a></div>
            </div>
            <details class="mt-3"><summary class="small ld-muted">{{ __('leads.more_filters') }}</summary><div class="row g-2 pt-2">
                <div class="col-sm-6"><label for="source" class="form-label">{{ __('leads.source') }}</label><select class="form-select" id="source" name="source"><option value="">{{ __('leads.all') }}</option>@foreach(\App\Models\SalesLead::SOURCES as $source)<option value="{{ $source }}" @selected(($filters['source'] ?? '') === $source)>{{ __('leads.'.$source) }}</option>@endforeach</select></div>
                <div class="col-sm-6"><label for="assigned_to" class="form-label">{{ __('leads.salesperson') }}</label><select class="form-select" id="assigned_to" name="assigned_to"><option value="">{{ __('leads.all') }}</option><option value="{{ auth()->id() }}" @selected(($filters['assigned_to'] ?? '') == auth()->id())>{{ __('leads.assigned_to_me') }}</option></select></div>
            </div></details>
        </form>
        <div class="ld-list-head"><span>{{ __('leads.customer') }}</span><span>{{ __('leads.status') }}</span><span>{{ __('leads.value') }}</span><span>{{ __('leads.salesperson') }}</span><span>{{ __('leads.next_follow_up') }}</span><span></span></div>
        @forelse($leads as $lead)
            <div class="ld-row">
                <div class="ld-row-main"><a class="ld-link" href="{{ route('tenant.leads.show', $lead) }}">{{ $lead->customer_name }}</a><div class="ld-muted small mt-1">{{ $lead->phone }} · {{ $lead->branch?->name }}</div></div>
                <div><span class="badge {{ $lead->status === 'won' ? 'bg-success-subtle text-success' : ($lead->status === 'lost' ? 'bg-secondary-subtle text-secondary' : 'bg-primary-subtle text-primary') }}">{{ __('leads.'.$lead->status) }}</span></div>
                <div class="fw-semibold">{{ number_format($lead->estimated_value, 2) }}</div>
                <div class="ld-muted">{{ $lead->assignee?->name ?? __('leads.unassigned') }}</div>
                <div class="{{ $lead->nextFollowUp?->scheduled_at->isPast() ? 'text-danger' : 'ld-muted' }}">{{ $lead->nextFollowUp?->scheduled_at->format('d M, H:i') ?? '—' }}</div>
                <div><a class="btn btn-sm btn-outline-primary" href="{{ route('tenant.leads.show', $lead) }}">{{ __('leads.view') }}</a></div>
            </div>
        @empty
            <div class="ld-empty"><i class="bi bi-funnel fs-2 ld-muted"></i><h2 class="h6 mt-3">{{ __('leads.empty') }}</h2><p class="small ld-muted mb-0">{{ __('leads.empty_hint') }}</p></div>
        @endforelse
        @if($leads->hasPages())<div class="p-3 border-top">{{ $leads->links() }}</div>@endif
    </div>
</div>
@endsection
