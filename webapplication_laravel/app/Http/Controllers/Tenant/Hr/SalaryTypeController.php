<?php

namespace App\Http\Controllers\Tenant\Hr;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\SalaryType;
use App\Models\User;
use App\Services\Tenant\Hr\EmployeeSalaryAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SalaryTypeController extends Controller
{
    public function index(Request $request, EmployeeSalaryAccess $access)
    {
        abort_unless($access->canManage($request->user()), 403);

        $businessId = (int) $request->user()->business_id;
        $branches = $this->manageableBranches($request->user());
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'kind' => ['nullable', Rule::in(['addition', 'deduction'])],
            'branch_id' => ['nullable', Rule::in(['company', ...$branches->modelKeys()])],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $query = SalaryType::forBusiness($businessId)
            ->with('branch')
            ->withCount('salaryItems');

        if (! $request->user()->isBusinessOwner()) {
            $query->where(fn ($types) => $types
                ->whereNull('branch_id')
                ->orWhereIn('branch_id', $branches->pluck('id')));
        }

        if (trim($filters['search'] ?? '') !== '') {
            $search = trim($filters['search']);
            $query->where('name', 'like', '%'.$search.'%');
        }

        if (! empty($filters['kind'])) {
            $query->where('kind', $filters['kind']);
        }

        if (($filters['branch_id'] ?? '') === 'company') {
            $query->whereNull('branch_id');
        } elseif (! empty($filters['branch_id']) && ctype_digit((string) $filters['branch_id'])) {
            $query->where('branch_id', (int) $filters['branch_id']);
        }

        if (($filters['status'] ?? '') === 'active') {
            $query->where('is_active', true);
        } elseif (($filters['status'] ?? '') === 'inactive') {
            $query->where('is_active', false);
        }

        $types = $query->orderByRaw('branch_id IS NOT NULL')->orderBy('name')->get();

        return view('tenant.hr.salaries.types', [
            'types' => $types,
            'branches' => $branches,
            'filters' => $filters,
            'canCreateCompanyType' => $request->user()->isBusinessOwner(),
        ]);
    }

    public function store(Request $request, EmployeeSalaryAccess $access)
    {
        abort_unless($access->canManage($request->user()), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'kind' => ['required', Rule::in(['addition', 'deduction'])],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $request->user()->business_id)],
        ]);
        $branchId = $validated['branch_id'] ?? null;
        $this->authorizeBranchScope($request->user(), $branchId);
        $this->ensureUniqueName($request->user(), $validated['name'], $branchId);

        SalaryType::create([
            'business_id' => $request->user()->business_id,
            'branch_id' => $branchId,
            'name' => trim($validated['name']),
            'kind' => $validated['kind'],
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('tenant.hr.salaries.types.index')
            ->with('success', __('hr.salary_type_created'));
    }

    public function update(Request $request, SalaryType $salaryType, EmployeeSalaryAccess $access)
    {
        abort_unless($access->canManage($request->user()), 403);
        $salaryType = $this->visibleType($salaryType, $request->user());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'kind' => ['required', Rule::in(['addition', 'deduction'])],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $request->user()->business_id)],
            'is_active' => ['required', Rule::in(['0', '1'])],
        ]);

        $branchId = $request->has('branch_id')
            ? ($validated['branch_id'] ?? null)
            : $salaryType->branch_id;
        $this->authorizeBranchScope($request->user(), $branchId);

        $this->ensureUniqueName(
            $request->user(),
            $validated['name'],
            $branchId,
            $salaryType->id
        );

        $salaryType->update([
            'name' => trim($validated['name']),
            'kind' => $validated['kind'],
            'branch_id' => $branchId,
            'is_active' => $validated['is_active'] === '1',
        ]);

        return redirect()->route('tenant.hr.salaries.types.index')
            ->with('success', __('hr.salary_type_updated'));
    }

    public function destroy(Request $request, SalaryType $salaryType, EmployeeSalaryAccess $access)
    {
        abort_unless($access->canManage($request->user()), 403);
        $salaryType = $this->visibleType($salaryType, $request->user());
        $this->authorizeBranchScope($request->user(), $salaryType->branch_id);

        DB::transaction(function () use ($salaryType) {
            $salaryType->salaryItems()->delete();
            $salaryType->delete();
        });

        return redirect()->route('tenant.hr.salaries.types.index')
            ->with('success', __('hr.salary_type_deleted'));
    }

    private function visibleType(SalaryType $type, User $actor): SalaryType
    {
        $type = SalaryType::forBusiness((int) $actor->business_id)
            ->whereKey($type->id)
            ->firstOrFail();

        if (! $actor->isBusinessOwner()) {
            abort_unless(in_array((int) $type->branch_id, $actor->assignedBranchIds(), true), 404);
        }

        return $type;
    }

    private function manageableBranches(User $actor)
    {
        $branches = Branch::withoutGlobalScope('manager_branches')
            ->where('business_id', $actor->business_id);

        if (! $actor->isBusinessOwner()) {
            $branches->whereIn('id', $actor->assignedBranchIds());
        }

        return $branches->orderBy('name')->get();
    }

    private function authorizeBranchScope(User $actor, ?int $branchId): void
    {
        if ($branchId === null) {
            abort_unless($actor->isBusinessOwner(), 403);
            return;
        }

        abort_unless(
            $this->manageableBranches($actor)->contains('id', $branchId),
            403
        );
    }

    private function ensureUniqueName(User $actor, string $name, ?int $branchId, ?int $ignoreId = null): void
    {
        $query = SalaryType::forBusiness((int) $actor->business_id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))])
            ->when($ignoreId, fn ($types) => $types->where('id', '!=', $ignoreId));

        if ($branchId === null) {
            $query->whereNull('branch_id');
        } else {
            $query->where('branch_id', $branchId);
        }

        if ($query->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'name' => __('hr.salary_type_name_exists'),
            ]);
        }
    }
}
