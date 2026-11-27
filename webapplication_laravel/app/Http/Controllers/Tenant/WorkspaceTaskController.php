<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\{Branch, User, WorkspaceTask};
use App\Services\Tenant\Workspace\WorkspaceTaskAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkspaceTaskController extends Controller
{
    public function __construct(private readonly WorkspaceTaskAccess $access) {}

    private function actor(Request $request): User
    {
        abort_unless($this->access->availableTo($request->user()), 403);
        return $request->user();
    }
    private function task(Request $request, int $task): WorkspaceTask
    {
        return WorkspaceTask::visibleTo($this->actor($request))->findOrFail($task);
    }
    public function index(Request $request)
    {
        $actor = $this->actor($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(WorkspaceTask::STATUSES)],
            'priority' => ['nullable', Rule::in(WorkspaceTask::PRIORITIES)],
            'mine' => ['nullable', 'boolean'],
            'overdue' => ['nullable', 'boolean'],
            'tab' => ['nullable', Rule::in(['active', 'history'])],
        ]);
        $base = WorkspaceTask::visibleTo($actor);
        $counts = [
            'all' => (clone $base)->count(),
            'pending' => (clone $base)->pending()->count(),
            'in_progress' => (clone $base)->inProgress()->count(),
            'completed' => (clone $base)->completed()->count(),
            'overdue' => (clone $base)->overdue()->count(),
        ];

        $tab = $filters['tab'] ?? 'active';
        if (!empty($filters['status'])) {
            $tab = $filters['status'] === 'completed' ? 'history' : 'active';
        }


        $filteredBase = (clone $base)->with(['creator', 'assignee', 'branch'])
            ->when($filters['search'] ?? null, fn ($q, $value) => $q->where('title', 'like', '%'.$value.'%'))
            ->when($filters['priority'] ?? null, fn ($q, $value) => $q->where('priority', $value))
            ->when($request->boolean('mine'), fn ($q) => $q->forUser($actor->id))
            ->when($request->boolean('overdue'), fn ($q) => $q->overdue());

        $tasksQuery = clone $filteredBase;
        if (! empty($filters['status'])) {
            $tasksQuery->where('status', $filters['status']);
        } elseif ($tab === 'history') {
            $tasksQuery->completed();
        } else {
            $tasksQuery->where('status', '!=', 'completed');
        }

        $tasks = $tasksQuery
            ->orderByRaw('due_at IS NULL')
            ->orderBy('due_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $access = $this->access;

        return view('tenant.workspace-tasks.index', compact('tasks', 'counts', 'filters', 'tab', 'access'));
    }
    private function form(Request $request, WorkspaceTask $task)
    {
        $actor = $this->actor($request);
        $users = User::forBusiness($actor->business_id)->whereNotIn('role', ['super_admin', 'customer'])
            ->where('status', 'active')->orderBy('name')->get(['id', 'name']);
        $branches = Branch::withoutGlobalScope('manager_branches')->where('business_id', $actor->business_id)
            ->when(! $actor->isBusinessOwner(), fn ($q) => $q->whereIn('id', $actor->assignedBranchIds()))->orderBy('name')->get();
        return view('tenant.workspace-tasks.form', compact('task', 'users', 'branches'));
    }
    public function create(Request $request) { return $this->form($request, new WorkspaceTask); }
    public function edit(Request $request, int $task)
    {
        $task = $this->task($request, $task);
        abort_unless($this->access->canManage($request->user(), $task), 403);
        return $this->form($request, $task);
    }
    private function validated(Request $request): array
    {
        $actor = $this->actor($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:10000'],
            'priority' => ['required', Rule::in(WorkspaceTask::PRIORITIES)], 'status' => ['required', Rule::in(WorkspaceTask::STATUSES)],
            'visibility' => ['required', Rule::in(WorkspaceTask::VISIBILITIES)],
            'branch_id' => ['nullable', 'required_if:visibility,branch', 'integer', Rule::exists('branches', 'id')->where('business_id', $actor->business_id)],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where(fn ($q) => $q->where('business_id', $actor->business_id)->where('status', 'active')->whereNotIn('role', ['super_admin', 'customer']))],
            'start_at' => ['nullable', 'date'], 'due_at' => ['nullable', 'date', ...($request->filled('start_at') ? ['after_or_equal:start_at'] : [])],
        ]);
        if (!empty($data['branch_id'])) {
            abort_unless($actor->isBusinessOwner() || in_array((int) $data['branch_id'], $actor->assignedBranchIds(), true), 403);
        }
        // Company-wide and private tasks are independent of the branch switcher.
        $data['branch_id'] = $data['visibility'] === 'branch' ? $data['branch_id'] : null;
        if ($data['visibility'] === 'branch' && !empty($data['assigned_to'])) {
            $assignee = User::forBusiness($actor->business_id)->findOrFail($data['assigned_to']);
            if (!$assignee->isBusinessOwner() && !in_array((int) $data['branch_id'], $assignee->assignedBranchIds(), true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['assigned_to' => __('tasks.assignee_branch_error')]);
            }
        }
        return $data;
    }
    public function store(Request $request)
    {
        $actor = $this->actor($request);
        $data = $this->validated($request);
        $task = WorkspaceTask::create($data + ['business_id' => $actor->business_id, 'created_by' => $actor->id,
            'completed_at' => $data['status'] === 'completed' ? now() : null]);
        return redirect()->route('tenant.workspace-tasks.show', $task)->with('success', __('tasks.saved'));
    }
    public function show(Request $request, int $task)
    {
        $task = $this->task($request, $task)->load(['creator', 'assignee', 'branch']);
        $canManage = $this->access->canManage($request->user(), $task);
        $canUpdateStatus = $this->access->canUpdateStatus($request->user(), $task);
        return view('tenant.workspace-tasks.show', compact('task', 'canManage', 'canUpdateStatus'));
    }
    public function update(Request $request, int $task)
    {
        $task = $this->task($request, $task);
        abort_unless($this->access->canManage($request->user(), $task), 403);
        $data = $this->validated($request);
        if (! $request->user()->isBusinessOwner()
            && $data['visibility'] === 'private'
            && (int) $task->created_by !== (int) $request->user()->id
            && (int) ($data['assigned_to'] ?? 0) !== (int) $request->user()->id) {
            throw \Illuminate\Validation\ValidationException::withMessages(['visibility' => __('tasks.private_access_error')]);
        }
        $task->update($data + ['completed_at' => $data['status'] === 'completed' ? ($task->completed_at ?? now()) : null]);
        return redirect()->route('tenant.workspace-tasks.show', $task)->with('success', __('tasks.saved'));
    }
    public function status(Request $request, int $task)
    {
        $task = $this->task($request, $task);
        abort_unless($this->access->canUpdateStatus($request->user(), $task), 403);
        $data = $request->validate(['status' => ['required', Rule::in(WorkspaceTask::STATUSES)]]);
        $returnFilters = $request->boolean('from_index') ? $request->validate([
            'tab' => ['nullable', Rule::in(['active', 'history'])],
            'search' => ['nullable', 'string', 'max:150'],
            'status_filter' => ['nullable', Rule::in(WorkspaceTask::STATUSES)],
            'priority' => ['nullable', Rule::in(WorkspaceTask::PRIORITIES)],
            'mine' => ['nullable', 'boolean'],
            'overdue' => ['nullable', 'boolean'],
        ]) : [];
        $task->update($data + ['completed_at' => $data['status'] === 'completed' ? ($task->completed_at ?? now()) : null]);
        if ($request->boolean('from_index')) {
            if (!empty($returnFilters['status_filter'])) {
                $returnFilters['status'] = $returnFilters['status_filter'];
            }
            unset($returnFilters['status_filter']);
            return redirect()->route('tenant.workspace-tasks.index', array_filter($returnFilters))
                ->with('success', __('tasks.saved'));
        }
        return redirect()->route('tenant.workspace-tasks.show', $task)->with('success', __('tasks.saved'));
    }
    public function destroy(Request $request, int $task)
    {
        $task = $this->task($request, $task);
        abort_unless($this->access->canManage($request->user(), $task), 403);
        $task->delete();
        return redirect()->route('tenant.workspace-tasks.index')->with('success', __('tasks.deleted'));
    }
}
