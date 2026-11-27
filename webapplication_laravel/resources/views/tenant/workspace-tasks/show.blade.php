@extends('layouts.business')
@section('title', $task->title)
@section('content')
<div class="container-fluid px-0 w-100">
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <a href="{{ route('tenant.workspace-tasks.index') }}" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>{{ __('tasks.title') }}</a>
    <div class="d-flex flex-wrap justify-content-between gap-3 align-items-center my-3"><h1 class="h3 mb-0 text-break">{{ $task->title }}</h1>@if($canManage)<a class="btn btn-outline-primary" href="{{ route('tenant.workspace-tasks.edit', $task) }}">{{ __('tasks.edit') }}</a>@endif</div>
    <div class="card shadow-sm w-100"><div class="card-body p-4">
        @if($task->isOverdue())<p class="text-danger fw-semibold">{{ __('tasks.overdue') }}</p>@endif
        <p class="text-break" style="white-space: pre-wrap">{{ $task->description ?: __('tasks.no_description') }}</p>
        <dl class="row mt-4 mb-0">@foreach([
            __('tasks.creator') => $task->creator?->name, __('tasks.assignee') => $task->assignee?->name ?? __('tasks.unassigned'),
            __('tasks.priority') => __('tasks.'.$task->priority), __('tasks.status') => __('tasks.'.$task->status),
            __('tasks.visibility') => __('tasks.visibility_'.$task->visibility), __('tasks.branch') => $task->branch?->name,
            __('tasks.start_at') => $task->start_at?->format('d/m/Y H:i'), __('tasks.due_at') => $task->due_at?->format('d/m/Y H:i'),
            __('tasks.completed_at') => $task->completed_at?->format('d/m/Y H:i'),
        ] as $label => $value)<dt class="col-sm-4 text-body-secondary">{{ $label }}</dt><dd class="col-sm-8 text-break">{{ $value ?: '—' }}</dd>@endforeach</dl>
        @if($canUpdateStatus)<form method="POST" action="{{ route('tenant.workspace-tasks.status', $task) }}" class="d-flex flex-wrap gap-2 border-top pt-3 mt-3">@csrf @method('PATCH')<label for="task-status" class="visually-hidden">{{ __('tasks.status') }}</label><select name="status" id="task-status" class="form-select" style="max-width:240px">@foreach(\App\Models\WorkspaceTask::STATUSES as $status)<option value="{{ $status }}" @selected($task->status === $status)>{{ __('tasks.'.$status) }}</option>@endforeach</select><button class="btn btn-primary">{{ __('tasks.update_status') }}</button></form>@endif
        @if($canManage)<form method="POST" action="{{ route('tenant.workspace-tasks.destroy', $task) }}" class="mt-4" data-confirm="{{ __('tasks.delete_confirm') }}" onsubmit="return confirm(this.dataset.confirm)">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">{{ __('tasks.delete') }}</button></form>@endif
    </div></div>
</div>
@endsection
