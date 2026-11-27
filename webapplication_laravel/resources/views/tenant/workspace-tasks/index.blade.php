@extends('layouts.business')
@section('title', __('tasks.title'))
@push('styles')
<style>
    .workspace-tasks-page {
        --wt-bg: #fff; --wt-soft: #f8fafc; --wt-border: #e2e8f0;
        --wt-text: #0f172a; --wt-muted: #64748b; --wt-accent: #2563eb;
        width: 100%; max-width: none; color: var(--wt-text);
    }
    html[data-bs-theme="dark"] .workspace-tasks-page {
        --wt-bg: #0f172a; --wt-soft: #131e33; --wt-border: #263248;
        --wt-text: #f1f5f9; --wt-muted: #94a3b8; --wt-accent: #60a5fa;
    }
    .workspace-tasks-page .wt-muted { color: var(--wt-muted); }
    .workspace-tasks-page .wt-heading { font-size: 1.65rem; letter-spacing: -.035em; }
    .workspace-tasks-page .wt-panel { background: var(--wt-bg); border: 1px solid var(--wt-border); border-radius: 16px; }
    .workspace-tasks-page .wt-overview { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 24px; }
    .workspace-tasks-page .wt-stat {
        display: flex; align-items: center; gap: 12px; padding: 16px 20px;
        text-decoration: none; color: var(--wt-text); transition: border-color .15s;
    }
    .workspace-tasks-page .wt-stat:hover { border-color: var(--wt-accent); }
    .workspace-tasks-page .wt-stat-icon { display: grid; place-items: center; width: 40px; height: 40px; border-radius: 12px; background: var(--wt-soft); color: var(--wt-accent); }
    .workspace-tasks-page .wt-stat strong { font-size: 1.4rem; font-variant-numeric: tabular-nums; line-height: 1.2; }
    .workspace-tasks-page .wt-tabs { display: flex; gap: 24px; padding: 0 22px; border-bottom: 1px solid var(--wt-border); }
    .workspace-tasks-page .wt-tab {
        display: inline-flex; align-items: center; gap: 8px; padding: 18px 0;
        color: var(--wt-muted); border-bottom: 2px solid transparent; text-decoration: none; font-weight: 600;
    }
    .workspace-tasks-page .wt-tab.active { color: var(--wt-accent); border-bottom-color: var(--wt-accent); }
    .workspace-tasks-page .wt-count { padding: 2px 7px; font-size: .72rem; border-radius: 6px; background: var(--wt-soft); color: var(--wt-muted); }
    .workspace-tasks-page .wt-toolbar { padding: 20px 22px; border-bottom: 1px solid var(--wt-border); }
    .workspace-tasks-page .wt-search { position: relative; flex: 1; min-width: 180px; }
    .workspace-tasks-page .wt-search > i { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: var(--wt-muted); }
    .workspace-tasks-page .wt-search input { padding-left: 38px; }
    .workspace-tasks-page .form-control, .workspace-tasks-page .form-select {
        background-color: var(--wt-bg); color: var(--wt-text); border-color: var(--wt-border); border-radius: 9px; min-height: 40px;
    }
    .workspace-tasks-page .form-control::placeholder { color: var(--wt-muted); }
    .workspace-tasks-page .wt-quick-filters { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 14px; }
    .workspace-tasks-page .wt-chip { padding: 6px 12px; border: 1px solid var(--wt-border); border-radius: 8px; font-size: .8rem; text-decoration: none; color: var(--wt-muted); }
    .workspace-tasks-page .wt-chip.active { color: var(--wt-accent); background: var(--wt-soft); border-color: var(--wt-accent); }
    .workspace-tasks-page .wt-filters summary { cursor: pointer; display: inline-flex; align-items: center; gap: 7px; color: var(--wt-muted); font-size: .82rem; padding: 6px 0; list-style: none; }
    .workspace-tasks-page .wt-filters summary::-webkit-details-marker { display: none; }
    .workspace-tasks-page .wt-filter-fields { display: flex; flex-wrap: wrap; gap: 12px; align-items: end; padding-top: 12px; }
    .workspace-tasks-page .wt-filter-fields > div { flex: 1; min-width: 150px; }
    .workspace-tasks-page .wt-list-heading, .workspace-tasks-page .wt-task-row { display: grid; grid-template-columns: minmax(220px, 1fr) 160px 150px 164px; gap: 20px; align-items: center; }
    .workspace-tasks-page .wt-list-heading { padding: 12px 22px; background: var(--wt-soft); color: var(--wt-muted); font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
    .workspace-tasks-page .wt-task-row { padding: 20px 22px; border-top: 1px solid var(--wt-border); }
    .workspace-tasks-page .wt-task-row:first-child { border-top: 0; }
    .workspace-tasks-page .wt-task-title { color: var(--wt-text); text-decoration: none; font-weight: 600; overflow-wrap: anywhere; }
    .workspace-tasks-page .wt-task-title:hover { color: var(--wt-accent); text-decoration: underline; }
    .workspace-tasks-page .wt-task-meta { display: flex; flex-wrap: wrap; gap: 6px 12px; margin-top: 9px; font-size: .75rem; color: var(--wt-muted); }
    .workspace-tasks-page .wt-task-meta .badge { font-weight: 500; font-size: .7rem; }
    .workspace-tasks-page .wt-assignee { display: flex; align-items: center; gap: 8px; font-size: .85rem; min-width: 0; }
    .workspace-tasks-page .wt-avatar { display: grid; place-items: center; width: 30px; height: 30px; flex-shrink: 0; border-radius: 50%; background: var(--wt-soft); color: var(--wt-accent); font-weight: 600; font-size: .75rem; }
    .workspace-tasks-page .wt-due { font-size: .82rem; }
    .workspace-tasks-page .wt-actions { display: flex; justify-content: end; align-items: center; gap: 8px; }
    .workspace-tasks-page .wt-complete { white-space: nowrap; border-radius: 8px; min-height: 36px; }
    html[data-bs-theme="dark"] .workspace-tasks-page .wt-complete.btn-outline-success { color: #86efac; border-color: #347354; }
    html[data-bs-theme="dark"] .workspace-tasks-page .wt-complete.btn-outline-success:hover { color: #dcfce7; background: #14532d; }
    html[data-bs-theme="dark"] .workspace-tasks-page .text-danger { color: #fda4af !important; }
    .workspace-tasks-page .wt-menu-toggle { color: var(--wt-muted); border: 1px solid var(--wt-border); border-radius: 8px; width: 36px; height: 36px; }
    .workspace-tasks-page .wt-menu-toggle:hover { background: var(--wt-soft); color: var(--wt-text); }
    .workspace-tasks-page .wt-completed .wt-task-title { color: #15803d; }
    html[data-bs-theme="dark"] .workspace-tasks-page .wt-completed .wt-task-title { color: #86efac; }
    .workspace-tasks-page .wt-empty { padding: 60px 24px; text-align: center; }
    .workspace-tasks-page .wt-empty-icon { display: grid; place-items: center; width: 56px; height: 56px; border-radius: 16px; margin: 0 auto 16px; color: var(--wt-accent); background: var(--wt-soft); font-size: 1.5rem; }
    @media (max-width: 1100px) {
        .workspace-tasks-page .wt-list-heading, .workspace-tasks-page .wt-task-row { grid-template-columns: minmax(180px, 1fr) 130px 120px 150px; gap: 12px; }
    }
    @media (max-width: 991px) {
        .workspace-tasks-page .wt-overview { gap: 8px; }
        .workspace-tasks-page .wt-stat { padding: 12px; gap: 6px; flex-direction: column; align-items: start; }
        .workspace-tasks-page .wt-stat-icon { display: none; }
        .workspace-tasks-page .wt-stat .small { font-size: .72rem; }
        .workspace-tasks-page .wt-list-heading { display: none; }
        .workspace-tasks-page .wt-task-row { grid-template-columns: 1fr 1fr; padding: 18px; gap: 16px; }
        .workspace-tasks-page .wt-task-main { grid-column: 1 / -1; }
        .workspace-tasks-page .wt-actions { grid-column: 1 / -1; border-top: 1px solid var(--wt-border); padding-top: 12px; }
        .workspace-tasks-page .wt-toolbar { padding: 16px; }
        .workspace-tasks-page .wt-tabs { padding: 0 16px; gap: 20px; }
        .workspace-tasks-page .wt-tab { font-size: .85rem; }
    }
</style>
@endpush
@section('content')
@php
    $currentUser = auth()->user();
    $tab = $tab ?? 'active';
    $activeCount = max(0, ($counts['all'] ?? 0) - ($counts['completed'] ?? 0));
    $hasFilters = !empty($filters['search']) || !empty($filters['status']) || !empty($filters['priority']) || !empty($filters['mine']) || !empty($filters['overdue']);
    $hasAdvancedFilters = !empty($filters['status']) || !empty($filters['priority']);
    $quickQuery = request()->except(['page', 'history_page', 'mine', 'overdue']);
@endphp
<div class="container-fluid px-0 w-100 workspace-tasks-page">
    @if(session('success'))<div class="alert alert-success rounded-3" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="wt-heading fw-bold mb-1">{{ __('tasks.title') }}</h1>
            <p class="wt-muted small mb-0">{{ __('tasks.simple_subtitle') }}</p>
        </div>
        <a href="{{ route('tenant.workspace-tasks.create') }}" class="btn btn-primary rounded-3 px-3 py-2 fw-semibold">
            <i class="bi bi-plus-lg me-2" aria-hidden="true"></i>{{ __('tasks.new') }}
        </a>
    </div>

    <div class="wt-overview">
        @foreach(['pending' => 'bi-circle', 'in_progress' => 'bi-arrow-repeat', 'overdue' => 'bi-exclamation-circle'] as $key => $icon)
            <a class="wt-stat wt-panel" href="{{ route('tenant.workspace-tasks.index', $key === 'overdue' ? ['tab' => 'active', 'overdue' => 1] : ['tab' => 'active', 'status' => $key]) }}">
                <span class="wt-stat-icon {{ $key === 'overdue' && ($counts[$key] ?? 0) > 0 ? 'text-danger' : '' }}"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
                <div>
                    <strong class="d-block {{ $key === 'overdue' && ($counts[$key] ?? 0) > 0 ? 'text-danger' : '' }}">{{ number_format($counts[$key] ?? 0) }}</strong>
                    <span class="small wt-muted">{{ __('tasks.'.$key) }}</span>
                </div>
            </a>
        @endforeach
    </div>

    <div class="wt-panel">
        <nav class="wt-tabs" aria-label="{{ __('tasks.task_views') }}">
            @foreach(['active' => ['active_tasks', $activeCount], 'history' => ['completed', $counts['completed'] ?? 0]] as $view => $meta)
                <a class="wt-tab {{ $tab === $view ? 'active' : '' }}" @if($tab === $view) aria-current="page" @endif
                   href="{{ route('tenant.workspace-tasks.index', array_merge(request()->except(['tab', 'status', 'page', 'history_page', 'overdue']), ['tab' => $view])) }}">
                    {{ __('tasks.'.$meta[0]) }}<span class="wt-count">{{ number_format($meta[1]) }}</span>
                </a>
            @endforeach
        </nav>
        <div class="wt-toolbar">
            <form method="GET" action="{{ route('tenant.workspace-tasks.index') }}">
                <input type="hidden" name="tab" value="{{ $tab }}">
                @if(!empty($filters['mine']))<input type="hidden" name="mine" value="1">@endif
                @if(!empty($filters['overdue']))<input type="hidden" name="overdue" value="1">@endif
                <div class="d-flex gap-2 flex-wrap">
                    <div class="wt-search">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <label for="search" class="visually-hidden">{{ __('tasks.search') }}</label>
                        <input type="search" id="search" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" maxlength="150" placeholder="{{ __('tasks.search') }}">
                    </div>
                    <button class="btn btn-primary rounded-3 px-3" type="submit">{{ __('tasks.search_action') }}</button>
                </div>
                <div class="wt-quick-filters">
                    <a class="wt-chip {{ empty($filters['mine']) && empty($filters['overdue']) ? 'active' : '' }}" href="{{ route('tenant.workspace-tasks.index', $quickQuery) }}">{{ __('tasks.everyone') }}</a>
                    <a class="wt-chip {{ !empty($filters['mine']) ? 'active' : '' }}" href="{{ route('tenant.workspace-tasks.index', array_merge($quickQuery, ['mine' => 1])) }}" title="{{ __('tasks.mine') }}"><i class="bi bi-person me-1" aria-hidden="true"></i>{{ __('tasks.my_tasks') }}</a>
                    @if($tab !== 'history')
                        <a class="wt-chip {{ !empty($filters['overdue']) ? 'active' : '' }}" href="{{ route('tenant.workspace-tasks.index', array_merge($quickQuery, ['tab' => 'active', 'overdue' => 1])) }}"><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ __('tasks.overdue') }}</a>
                    @endif
                    @if($hasFilters)<a class="small wt-muted ms-auto" href="{{ route('tenant.workspace-tasks.index', ['tab' => $tab]) }}">{{ __('tasks.reset') }}</a>@endif
                </div>
                <details class="wt-filters mt-2" @if($hasAdvancedFilters) open @endif>
                    <summary><i class="bi bi-sliders" aria-hidden="true"></i>{{ __('tasks.more_filters') }}@if($hasAdvancedFilters)<span class="wt-count">{{ (int)!empty($filters['status']) + (int)!empty($filters['priority']) }}</span>@endif</summary>
                    <div class="wt-filter-fields">
                        @foreach(['status' => \App\Models\WorkspaceTask::STATUSES, 'priority' => \App\Models\WorkspaceTask::PRIORITIES] as $field => $options)
                            <div>
                                <label for="{{ $field }}" class="form-label small wt-muted">{{ __('tasks.'.$field) }}</label>
                                <select id="{{ $field }}" name="{{ $field }}" class="form-select">
                                    <option value="">{{ __('tasks.any_'.$field) }}</option>
                                    @foreach($options as $option)
                                        <option value="{{ $option }}" @selected(($filters[$field] ?? '') === $option)>{{ __('tasks.'.$option) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                        <button class="btn btn-outline-primary rounded-3" type="submit">{{ __('tasks.filter') }}</button>
                    </div>
                </details>
            </form>
        </div>
        <div class="wt-list-heading" aria-hidden="true">
            <span>{{ __('tasks.task') }}</span><span>{{ __('tasks.assignee') }}</span>
            <span>{{ $tab === 'history' ? __('tasks.completed_at') : __('tasks.due_short') }}</span><span class="text-end">{{ __('tasks.actions') }}</span>
        </div>
        <div role="list" aria-label="{{ __('tasks.title') }}">
            @forelse($tasks as $task)
                @php
                    $canManageTask = $access->canManage($currentUser, $task);
                    $canUpdateTaskStatus = $access->canUpdateStatus($currentUser, $task);
                    $statusColor = match($task->status) { 'completed' => 'success', 'in_progress' => 'primary', 'cancelled' => 'secondary', default => 'warning' };
                @endphp
                <article class="wt-task-row {{ $task->isCompleted() ? 'wt-completed' : '' }}" role="listitem">
                    <div class="wt-task-main">
                        <a class="wt-task-title" href="{{ route('tenant.workspace-tasks.show', $task) }}">{{ $task->title }}</a>
                        <div class="wt-task-meta">
                            <span class="badge bg-{{ $statusColor }}-subtle text-{{ $statusColor }}">{{ __('tasks.'.$task->status) }}</span>
                            @if(in_array($task->priority, ['urgent', 'high']))
                                <span class="badge bg-danger-subtle text-danger"><i class="bi bi-flag me-1" aria-hidden="true"></i>{{ __('tasks.'.$task->priority) }}</span>
                            @else
                                <span>{{ __('tasks.'.$task->priority) }}</span>
                            @endif
                            <span title="{{ __('tasks.visibility_'.$task->visibility) }}"><i class="bi {{ $task->visibility === 'private' ? 'bi-lock' : ($task->visibility === 'branch' ? 'bi-building' : 'bi-people') }} me-1" aria-hidden="true"></i>{{ $task->branch?->name ?? __('tasks.scope_'.$task->visibility) }}</span>
                            <span>{{ __('tasks.creator') }}: {{ $task->creator?->name ?? '—' }}</span>
                        </div>
                    </div>
                    <div class="wt-assignee" aria-label="{{ __('tasks.assignee') }}">
                        <span class="wt-avatar" aria-hidden="true">{{ $task->assignee ? mb_strtoupper(mb_substr($task->assignee->name, 0, 1)) : '–' }}</span>
                        <span class="text-break {{ !$task->assignee ? 'wt-muted' : '' }}">{{ $task->assignee?->name ?? __('tasks.unassigned') }}</span>
                    </div>
                    <div class="wt-due {{ $task->isOverdue() ? 'text-danger' : '' }}" aria-label="{{ $tab === 'history' ? __('tasks.completed_at') : __('tasks.due_at') }}">
                        @if($tab === 'history' && $task->completed_at)
                            <div>{{ $task->completed_at->format('d M Y') }}</div><small class="wt-muted">{{ $task->completed_at->format('H:i') }}</small>
                        @elseif($task->due_at)
                            <div class="fw-medium">{{ $task->due_at->isToday() ? __('tasks.today') : ($task->due_at->isTomorrow() ? __('tasks.tomorrow') : $task->due_at->format('d M Y')) }}</div>
                            <small class="{{ $task->isOverdue() ? 'text-danger' : 'wt-muted' }}">{{ $task->due_at->format('H:i') }}@if($task->isOverdue()) · {{ __('tasks.overdue') }}@endif</small>
                        @else
                            <span class="wt-muted">{{ __('tasks.no_due_date') }}</span>
                        @endif
                    </div>
                    <div class="wt-actions">
                        @if($canUpdateTaskStatus)
                            <form method="POST" action="{{ route('tenant.workspace-tasks.status', $task) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="from_index" value="1">
                                <input type="hidden" name="tab" value="{{ $tab }}">
                                @foreach(['search', 'status', 'priority', 'mine', 'overdue'] as $returnFilter)
                                    @if(!empty($filters[$returnFilter]))
                                        <input type="hidden" name="{{ $returnFilter === 'status' ? 'status_filter' : $returnFilter }}" value="{{ $filters[$returnFilter] }}">
                                    @endif
                                @endforeach
                                <input type="hidden" name="status" value="{{ $task->isCompleted() ? 'pending' : 'completed' }}">
                                <button type="submit" class="btn btn-sm wt-complete {{ $task->isCompleted() ? 'btn-outline-secondary' : 'btn-outline-success' }}" title="{{ $task->isCompleted() ? __('tasks.reopen') : __('tasks.mark_completed') }}">
                                    <i class="bi {{ $task->isCompleted() ? 'bi-arrow-counterclockwise' : 'bi-check2' }} me-1" aria-hidden="true"></i>{{ $task->isCompleted() ? __('tasks.reopen') : __('tasks.complete_action') }}
                                </button>
                            </form>
                        @endif
                        <div class="dropdown">
                            <button type="button" class="btn btn-sm wt-menu-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('tasks.actions_for', ['title' => $task->title]) }}"><span class="fs-5 lh-1" aria-hidden="true">⋯</span></button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                <li><a class="dropdown-item" href="{{ route('tenant.workspace-tasks.show', $task) }}"><i class="bi bi-eye me-2" aria-hidden="true"></i>{{ __('tasks.view') }}</a></li>
                                @if($canManageTask)
                                    <li><a class="dropdown-item" href="{{ route('tenant.workspace-tasks.edit', $task) }}"><i class="bi bi-pencil me-2" aria-hidden="true"></i>{{ __('tasks.edit') }}</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form method="POST" action="{{ route('tenant.workspace-tasks.destroy', $task) }}" data-confirm="{{ __('tasks.delete_confirm') }}" onsubmit="return confirm(this.dataset.confirm)">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-trash me-2" aria-hidden="true"></i>{{ __('tasks.delete') }}</button>
                                        </form>
                                    </li>
                                @endif
                            </ul>
                        </div>
                    </div>
                </article>
            @empty
                <div class="wt-empty" role="listitem">
                    <div class="wt-empty-icon"><i class="bi {{ $hasFilters ? 'bi-search' : 'bi-check2-square' }}" aria-hidden="true"></i></div>
                    <h2 class="h6 fw-semibold">{{ __('tasks.empty') }}</h2>
                    <p class="wt-muted small mb-3">{{ $hasFilters ? __('tasks.empty_filtered') : ($tab === 'history' ? __('tasks.empty_history') : __('tasks.empty_start')) }}</p>
                    <a class="btn btn-sm btn-outline-primary rounded-3" href="{{ $hasFilters ? route('tenant.workspace-tasks.index', ['tab' => $tab]) : ($tab === 'history' ? route('tenant.workspace-tasks.index') : route('tenant.workspace-tasks.create')) }}">{{ $hasFilters ? __('tasks.reset') : ($tab === 'history' ? __('tasks.active_tasks') : __('tasks.new')) }}</a>
                </div>
            @endforelse
        </div>
        @if($tasks->hasPages())
            <div class="p-3 border-top">{{ $tasks->links() }}</div>
        @endif
    </div>
</div>
@endsection
