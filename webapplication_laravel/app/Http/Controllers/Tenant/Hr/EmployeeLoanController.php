<?php

namespace App\Http\Controllers\Tenant\Hr;

use App\Http\Controllers\Controller;
use App\Models\EmployeeLoan;
use App\Models\Permission;
use App\Models\User;
use App\Services\Tenant\Hr\EmployeeLoanAccess;
use App\Services\Tenant\Hr\EmployeeLoanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeeLoanController extends Controller
{
    public function index(Request $request, EmployeeLoanAccess $access, EmployeeLoanService $service)
    {
        $service->ensureInterestColumns();
        $actor = $request->user();
        $finance = $request->routeIs('tenant.accounting.employee-loans.*');
        $canViewAll = $access->canView($actor);
        abort_unless($canViewAll || (! $finance && $access->canViewOwn($actor)), 403);
        $ownOnly = ! $canViewAll;
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['pending_approval', 'active', 'completed', 'rejected'])],
            'user_id' => ['nullable', 'integer'],
        ]);
        $canManagePermissions = $finance && $access->canManagePermissions($actor);
        if ($canManagePermissions) {
            $access->ensurePermissionsExist();
        }
        $loans = EmployeeLoan::where('business_id', $actor->business_id)
            ->when($ownOnly, fn ($query) => $query->where('user_id', $actor->id))
            ->when(! $ownOnly && ! $actor->isBusinessOwner(), fn ($query) => $query->whereIn('branch_id', $actor->assignedBranchIds()))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['user_id'] ?? null, fn ($query, $id) => $query->where('user_id', $id))
            ->with(['employee', 'branch'])->latest()->paginate(20)->withQueryString();

        return view('tenant.hr.loans.index', [
            'loans' => $loans, 'filters' => $filters, 'finance' => $finance, 'ownOnly' => $ownOnly,
            'canManage' => $access->canManage($actor),
            'canDisburse' => $finance && $access->canDisburse($actor),
            'canRepay' => $finance && $access->canRepay($actor),
            'canManagePermissions' => $canManagePermissions,

        ]);
    }

    public function updatePermissions(Request $request, EmployeeLoanAccess $access)
    {
        abort_unless($access->canManagePermissions($request->user()), 403);
        $data = $request->validate([
            'permissions_form' => ['required', 'accepted'],
            'staff_permissions' => ['nullable', 'array'],
            'staff_permissions.*' => ['array'],
            'staff_permissions.*.*' => ['string', Rule::in(array_keys(EmployeeLoanAccess::PERMISSIONS))],
        ]);
        $access->ensurePermissionsExist();
        DB::transaction(function () use ($request, $data) {
            $staff = User::where('business_id', $request->user()->business_id)->staff()
                ->where('status', 'active')->orderBy('id')->lockForUpdate()->get();
            $submitted = $data['staff_permissions'] ?? [];
            if (array_diff(array_keys($submitted), $staff->modelKeys())) {
                throw ValidationException::withMessages(['staff_permissions' => __('hr.loan_permissions_invalid_staff')]);
            }
            $permissions = Permission::whereIn('name', array_keys(EmployeeLoanAccess::PERMISSIONS))->pluck('id', 'name');
            foreach ($staff as $member) {
                $names = $submitted[$member->id] ?? [];
                if (in_array('disburse_employee_loans', $names, true) || in_array('manage_employee_loans', $names, true) || in_array('record_employee_loan_repayments', $names, true)) {
                    $names[] = 'view_employee_loans';
                }
                $selected = collect($names)->unique()->map(fn ($name) => $permissions[$name])->all();
                $member->permissions()->detach($permissions->values()->diff($selected)->all());
                $member->permissions()->syncWithoutDetaching($selected);
            }
        });

        return back()->with('success', __('hr.loan_permissions_saved'));
    }

    public function create(Request $request, EmployeeLoanAccess $access)
    {
        abort_unless($access->canManage($request->user()), 403);
        $actor = $request->user();

        return view('tenant.hr.loans.create', [
            'employees' => User::where('business_id', $actor->business_id)->staff()->where('status', 'active')
                ->when(! $actor->isBusinessOwner(), fn ($query) => $query->whereIn('branch_id', $actor->assignedBranchIds()))
                ->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, EmployeeLoanAccess $access, EmployeeLoanService $service)
    {
        abort_unless($access->canManage($request->user()), 403);
        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'kind' => ['required', Rule::in(['loan', 'advance'])],
            'principal_amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999999999.99', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
            'interest_rate' => ['nullable', 'numeric', 'min:0', 'max:1000', 'regex:/^\d{1,6}(\.\d{1,2})?$/'],
            'interest_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
            'monthly_installment' => ['required_if:kind,loan', 'nullable', 'numeric', 'min:0.01', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['required', 'string', 'max:5000'],
        ]);
        $loan = $service->request($request->user(), $data);

        return redirect()->route('tenant.hr.loans.show', $loan)->with('success', __('hr.loan_requested'));
    }

    public function show(Request $request, EmployeeLoan $employeeLoan, EmployeeLoanAccess $access, EmployeeLoanService $service)
    {
        $service->ensureInterestColumns();
        $this->authorizeLoan($request, $employeeLoan, $access);
        $finance = $request->routeIs('tenant.accounting.employee-loans.*');

        return view('tenant.hr.loans.show', [
            'loan' => $employeeLoan->load(['employee', 'branch', 'creator', 'approver', 'paymentAccount', 'repayments.run', 'directPayments.paymentAccount', 'directPayments.creator']),
            'finance' => $finance,
            'canDisburse' => $finance && $access->canDisburse($request->user()),
            'canRepay' => $finance && $access->canRepay($request->user()),
            'repaymentRequestId' => (string) Str::uuid(),
            'paymentAccounts' => $finance && ($access->canDisburse($request->user()) || $access->canRepay($request->user()))
                ? $service->paymentAccounts($request->user(), $employeeLoan->branch_id) : collect(),
        ]);
    }

    public function disburse(Request $request, EmployeeLoan $employeeLoan, EmployeeLoanAccess $access, EmployeeLoanService $service)
    {
        abort_unless($access->canDisburse($request->user()), 403);
        $this->authorizeLoan($request, $employeeLoan, $access);
        $data = $request->validate([
            'payment_account_id' => ['required', 'integer'],
            'disbursed_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:120'],
            'interest_rate' => ['nullable', 'numeric', 'min:0', 'max:1000', 'regex:/^\d{1,6}(\.\d{1,2})?$/'],
            'interest_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
            'monthly_installment' => ['nullable', 'numeric', 'min:0.01', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
        ]);
        $service->disburse($request->user(), $employeeLoan, $data);

        return back()->with('success', __('hr.loan_disbursed'));
    }

    public function updateInterest(Request $request, EmployeeLoan $employeeLoan, EmployeeLoanAccess $access, EmployeeLoanService $service)
    {
        abort_unless($access->canDisburse($request->user()), 403);
        $this->authorizeLoan($request, $employeeLoan, $access);
        $data = $request->validate([
            'interest_rate' => ['nullable', 'numeric', 'min:0', 'max:1000', 'regex:/^\d{1,6}(\.\d{1,2})?$/'],
            'interest_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
            'monthly_installment' => ['nullable', 'numeric', 'min:0.01', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
        ]);
        $service->updateInterest($request->user(), $employeeLoan, $data);

        return back()->with('success', __('hr.loan_interest_saved'));
    }

    public function repay(Request $request, EmployeeLoan $employeeLoan, EmployeeLoanAccess $access, EmployeeLoanService $service)
    {
        abort_unless($access->canRepay($request->user()), 403);
        $this->authorizeLoan($request, $employeeLoan, $access);
        $service->repay($request->user(), $employeeLoan, $request->only([
            'request_id', 'amount', 'payment_date', 'payment_account_id', 'reference', 'notes',
        ]));

        return back()->with('success', __('hr.loan_repayment_saved'));
    }

    public function reject(Request $request, EmployeeLoan $employeeLoan, EmployeeLoanAccess $access, EmployeeLoanService $service)
    {
        abort_unless($access->canDisburse($request->user()), 403);
        $this->authorizeLoan($request, $employeeLoan, $access);
        $data = $request->validate(['comments' => ['required', 'string', 'max:2000']]);
        $service->reject($request->user(), $employeeLoan, $data['comments']);

        return back()->with('success', __('hr.loan_rejected'));
    }

    private function authorizeLoan(Request $request, EmployeeLoan $loan, EmployeeLoanAccess $access): void
    {
        $actor = $request->user();
        abort_unless((int) $loan->business_id === (int) $actor->business_id, 404);
        if ($request->isMethod('GET') && $request->routeIs('tenant.hr.loans.show')
            && (int) $loan->user_id === (int) $actor->id && $access->canViewOwn($actor)) {
            return;
        }
        abort_unless($access->canView($actor), 403);
        abort_unless($access->canAccessBranch($actor, $loan->branch_id), 403);
    }
}
