@extends('layouts.business')
@section('title', $task->exists ? __('tasks.edit') : __('tasks.new'))
@section('content')
<div class="container-fluid px-0 w-100">
    <a href="{{ route('tenant.workspace-tasks.index') }}" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>{{ __('tasks.title') }}</a>
    <h1 class="h3 my-3">{{ $task->exists ? __('tasks.edit') : __('tasks.new') }}</h1>
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="card shadow-sm w-100"><div class="card-body p-4"><form method="POST" action="{{ $task->exists ? route('tenant.workspace-tasks.update', $task) : route('tenant.workspace-tasks.store') }}">
        @csrf @if($task->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-12"><label for="title" class="form-label">{{ __('tasks.task') }}</label><input required maxlength="255" id="title" name="title" class="form-control" value="{{ old('title', $task->title) }}"></div>
            <div class="col-12"><label for="description" class="form-label">{{ __('tasks.description') }}</label><textarea id="description" name="description" class="form-control" rows="5" maxlength="10000">{{ old('description', $task->description) }}</textarea></div>
            <div class="col-md-6"><label for="assigned-to" class="form-label">{{ __('tasks.assignee') }}</label><select id="assigned-to" name="assigned_to" class="form-select"><option value="">{{ __('tasks.unassigned') }}</option>@foreach($users as $member)<option value="{{ $member->id }}" @selected(old('assigned_to', $task->assigned_to) == $member->id)>{{ $member->name }}</option>@endforeach</select></div>
            @foreach(['priority' => \App\Models\WorkspaceTask::PRIORITIES, 'status' => \App\Models\WorkspaceTask::STATUSES] as $field => $options)<div class="col-md-3"><label for="{{ $field }}" class="form-label">{{ __('tasks.'.$field) }}</label><select id="{{ $field }}" name="{{ $field }}" class="form-select" required>@foreach($options as $option)<option value="{{ $option }}" @selected(old($field, $task->$field) === $option)>{{ __('tasks.'.$option) }}</option>@endforeach</select></div>@endforeach
            <div class="col-md-6"><label for="visibility" class="form-label">{{ __('tasks.visibility') }}</label><select name="visibility" id="visibility" class="form-select">@foreach(\App\Models\WorkspaceTask::VISIBILITIES as $visibility)<option value="{{ $visibility }}" @selected(old('visibility', $task->visibility) === $visibility)>{{ __('tasks.visibility_'.$visibility) }}</option>@endforeach</select><div class="form-text">{{ __('tasks.visibility_hint') }}</div></div>
            <div class="col-md-6" id="branch-field"><label for="branch-id" class="form-label">{{ __('tasks.branch') }}</label><select id="branch-id" name="branch_id" class="form-select"><option value="">—</option>@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected(old('branch_id', $task->branch_id) == $branch->id)>{{ $branch->name }}</option>@endforeach</select></div>
            @foreach(['start_at', 'due_at'] as $field)<div class="col-md-6"><label for="{{ $field }}" class="form-label">{{ __('tasks.'.$field) }}</label><input id="{{ $field }}" type="datetime-local" name="{{ $field }}" class="form-control" value="{{ old($field, $task->$field?->format('Y-m-d\TH:i')) }}"></div>@endforeach
            <div class="col-12 d-flex gap-2"><button class="btn btn-primary">{{ __('tasks.save') }}</button><a href="{{ route('tenant.workspace-tasks.index') }}" class="btn btn-outline-secondary">{{ __('tasks.back') }}</a></div>
        </div>
    </form></div></div>
</div>
<script>
(() => { const visibility = document.getElementById('visibility'); const branch = document.getElementById('branch-id'); const update = () => {const isBranch = visibility.value === 'branch'; document.getElementById('branch-field').hidden = !isBranch; branch.required = isBranch; branch.disabled = !isBranch;}; visibility.addEventListener('change', update); update(); })();
</script>
@endsection
