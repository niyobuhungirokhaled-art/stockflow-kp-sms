<?php

namespace App\Http\Controllers\Tenant\Hr;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\EmployeeSalary;
use App\Models\SalaryType;
use App\Models\User;
use App\Services\Tenant\Hr\EmployeeSalaryAccess;
use App\Services\Tenant\Hr\EmployeeSalaryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeSalaryController extends Controller
{
    public function index(Request $request, EmployeeSalaryAccess $access, EmployeeSalaryService $salaryService)
    {
        abort_unless($access->canView($request->user()), 403);

        $businessId = (int) $request->user()->business_id;
        $branches = $this->branchesFor($request->user());
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $businessId)],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'payment_frequency' => ['nullable', Rule::in(['monthly', 'weekly', 'daily'])],
        ]);

        if (($filters['branch_id'] ?? null) && ! $branches->contains('id', (int) $filters['branch_id'])) {
            abort(403);
        }

        $employeeIds = $salaryService->employeesFor($request->user())->select('users.id');
        $salaries = EmployeeSalary::forBusiness($businessId)
            ->effectiveOn(now()->toDateString())
            ->whereIn('user_id', $employeeIds)
            ->with(['employee.branch', 'salaryItems'])
            ->when(trim($filters['search'] ?? '') !== '', function ($query) use ($filters) {
                $search = trim($filters['search']);
                $query->whereHas('employee', fn ($employee) => $employee
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('job_title', 'like', '%'.$search.'%'));
            })
            ->when($filters['branch_id'] ?? null, fn ($query, $branchId) => $query
                ->whereHas('employee', fn ($employee) => $employee->where('branch_id', $branchId)))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['payment_frequency'] ?? null, fn ($query, $frequency) => $query->where('payment_frequency', $frequency))
            ->orderBy('user_id')->paginate(20)->withQueryString();

        return view('tenant.hr.salaries.index', [
            'salaries' => $salaries,
            'branches' => $branches,
            'filters' => $filters,
            'canManage' => $access->canManage($request->user()),
            'canViewHistory' => $access->canViewHistory($request->user()),
        ]);
    }

    public function create(Request $request, EmployeeSalaryAccess $access, EmployeeSalaryService $salaryService)
    {
        abort_unless($access->canManage($request->user()), 403);

        $employees = $salaryService->employeesFor($request->user())->orderBy('name')->get();
        $selectedEmployeeId = $request->input('employee_id', $request->session()->getOldInput('employee_id'));
        $employee = $selectedEmployeeId
            ? $employees->firstWhere('id', (int) $selectedEmployeeId)
            : null;
        abort_if($selectedEmployeeId && ! $employee, 404);

        $salaryTypes = $employee
            ? $this->availableSalaryTypes((int) $request->user()->business_id, $employee->branch_id)
            : collect();

        return view('tenant.hr.salaries.form', [
            'employees' => $employees,
            'employee' => $employee,
            'salaryTypes' => $salaryTypes,
            'salaryItemAmounts' => [],
            'canManageTypes' => true,
            'salary' => null,
            'isEditing' => false,
        ]);
    }

    public function store(Request $request, EmployeeSalaryAccess $access, EmployeeSalaryService $salaryService)
    {
        abort_unless($access->canManage($request->user()), 403);

        $validated = $this->validatedSalary($request, includeEmployee: true);
        $salaryItems = $validated['salary_items'] ?? [];
        $salary = $salaryService->createEffectiveRecord(
            $request->user(),
            (int) $validated['employee_id'],
            $this->salaryAttributes($validated),
            salaryItems: $salaryItems
        );

        return redirect()->route('tenant.hr.salaries.show', $salary)
            ->with('success', __('hr.salary_created'));
    }

    public function show(Request $request, EmployeeSalary $salary, EmployeeSalaryAccess $access, EmployeeSalaryService $salaryService)
    {
        abort_unless($access->canView($request->user()), 403);

        $salary = $this->visibleSalary($salary, $request->user(), $salaryService);

        return view('tenant.hr.salaries.show', [
            'salary' => $salary->load(['employee.branch', 'creator', 'salaryItems']),
            'canManage' => $access->canManage($request->user()),
            'canViewHistory' => $access->canViewHistory($request->user()),
        ]);
    }

    public function edit(Request $request, EmployeeSalary $salary, EmployeeSalaryAccess $access, EmployeeSalaryService $salaryService)
    {
        abort_unless($access->canManage($request->user()), 403);

        $salary = $this->visibleSalary($salary, $request->user(), $salaryService);
        abort_unless($salary->status === 'active'
            && ($salary->effective_to === null || $salary->effective_to->toDateString() >= now()->toDateString()), 404);

        $salary->load('salaryItems');

        return view('tenant.hr.salaries.form', [
            'employees' => collect(),
            'employee' => $salary->employee,
            'salary' => $salary,
            'salaryTypes' => $this->availableSalaryTypes(
                (int) $request->user()->business_id,
                $salary->employee->branch_id
            ),
            'salaryItemAmounts' => $salary->salaryItems->pluck('amount', 'salary_type_id')->all(),
            'canManageTypes' => true,
            'isEditing' => true,
        ]);
    }

    public function update(Request $request, EmployeeSalary $salary, EmployeeSalaryAccess $access, EmployeeSalaryService $salaryService)
    {
        abort_unless($access->canManage($request->user()), 403);

        $salary = $this->visibleSalary($salary, $request->user(), $salaryService);
        $validated = $this->validatedSalary($request);
        $salaryItems = $validated['salary_items'] ?? [];
        $newSalary = $salaryService->createEffectiveRecord(
            $request->user(),
            (int) $salary->user_id,
            $this->salaryAttributes($validated),
            $salary,
            $salaryItems
        );

        return redirect()->route('tenant.hr.salaries.show', $newSalary)
            ->with('success', __('hr.salary_changed'));
    }

    public function history(Request $request, User $employee, EmployeeSalaryAccess $access, EmployeeSalaryService $salaryService)
    {
        abort_unless($access->canViewHistory($request->user()), 403);
        $employee = $salaryService->employeesFor($request->user())
            ->whereKey($employee->id)
            ->firstOrFail();
        $salaries = EmployeeSalary::forBusiness((int) $request->user()->business_id)
            ->where('user_id', $employee->id)
            ->with(['creator', 'salaryItems'])
            ->orderByDesc('effective_from')->orderByDesc('id')->paginate(20);

        return view('tenant.hr.salaries.history', compact('employee', 'salaries'));
    }

    public function typesForEmployee(Request $request, User $employee, EmployeeSalaryAccess $access, EmployeeSalaryService $salaryService)
    {
        abort_unless($access->canManage($request->user()), 403);
        $employee = $salaryService->employeesFor($request->user())
            ->whereKey($employee->id)
            ->firstOrFail();

        return response()->json($this->availableSalaryTypes(
            (int) $request->user()->business_id,
            $employee->branch_id
        )->map(fn (SalaryType $type) => [
            'id' => $type->id,
            'name' => $type->name,
            'kind' => $type->kind,
        ]));
    }

    private function validatedSalary(Request $request, bool $includeEmployee = false): array
    {
        $actor = $request->user();
        $rules = [
            'basic_salary' => ['required', 'string', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
            'house_allowance' => ['required', 'string', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
            'transport_allowance' => ['required', 'string', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
            'other_allowance' => ['required', 'string', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
            'payment_frequency' => ['required', Rule::in(['monthly', 'weekly', 'daily'])],
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'effective_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:effective_from'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'salary_items' => ['nullable', 'array'],
            'salary_items.*' => ['required', 'string', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
        ];
        if ($includeEmployee) {
            $rules['employee_id'] = [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('business_id', $actor->business_id),
            ];
        }

        return $request->validate($rules);
    }

    private function salaryAttributes(array $validated): array
    {
        unset($validated['employee_id']);
        unset($validated['salary_items']);
        return $validated;
    }

    private function availableSalaryTypes(int $businessId, ?int $branchId)
    {
        return SalaryType::forBusiness($businessId)
            ->where(function ($query) use ($branchId) {
                $query->whereNull('branch_id');
                if ($branchId) {
                    $query->orWhere('branch_id', $branchId);
                }
            })
            ->where('is_active', true)
            ->orderByRaw('branch_id IS NOT NULL')
            ->orderBy('name')
            ->get();
    }

    private function visibleSalary(EmployeeSalary $salary, User $actor, EmployeeSalaryService $salaryService): EmployeeSalary
    {
        $salary = EmployeeSalary::forBusiness((int) $actor->business_id)
            ->whereKey($salary->id)->firstOrFail();
        abort_unless($salaryService->employeesFor($actor)->whereKey($salary->user_id)->exists(), 404);

        return $salary;
    }

    private function branchesFor(User $actor)
    {
        $query = Branch::withoutGlobalScope('manager_branches')
            ->where('business_id', $actor->business_id);

        if (! $actor->isBusinessOwner()) {
            $query->whereIn('id', $actor->assignedBranchIds());
        }

        return $query->orderBy('name')->get();
    }
}
