<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\StockCountTeamMember;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockCountTeamController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $members = StockCountTeamMember::with('user')
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($query) use ($search) {
                $query->where('employee_code', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.$search.'%'));
            }))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()->paginate(20)->withQueryString();

        return view('superadmin.stock-count-team.index', compact('members'));
    }

    public function create()
    {
        return view('superadmin.stock-count-team.form', ['member' => new StockCountTeamMember]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'employee_code' => ['required', 'string', 'max:50', 'unique:stock_count_team_members,employee_code'],
            'role' => ['required', Rule::in(['admin', 'supervisor', 'counter'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
        DB::transaction(function () use ($data) {
            $user = User::where('email', $data['email'])->lockForUpdate()->first();
            if ($user && $user->stockCountTeamMember()->exists()) {
                throw ValidationException::withMessages(['email' => 'This account already belongs to the StockFlowKP team.']);
            }
            if (! $user) {
                $user = User::create([
                    'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null,
                    'password' => Hash::make('12345678'), 'business_id' => null, 'branch_id' => null,
                    // Neutral identity only: counting permissions live on the membership.
                    'role' => 'stock_count_member', 'status' => 'active',
                ]);
            }
            $user->stockCountTeamMember()->create([
                'employee_code' => $data['employee_code'], 'role' => $data['role'], 'status' => $data['status'],
            ]);
        });

        return redirect()->route('superadmin.stock-count-team.index')
            ->with('success', 'Team member added. New accounts use the default password shown on the registration form; existing accounts keep their password.');
    }

    public function edit(StockCountTeamMember $member)
    {
        $member->load('user');
        return view('superadmin.stock-count-team.form', compact('member'));
    }

    public function update(Request $request, StockCountTeamMember $member)
    {
        $data = $request->validate([
            'employee_code' => ['required', 'string', 'max:50', Rule::unique('stock_count_team_members')->ignore($member->id)],
            'role' => ['required', Rule::in(['admin', 'supervisor', 'counter'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
        $member->update($data);

        return redirect()->route('superadmin.stock-count-team.index')->with('success', 'Team membership updated.');
    }

    public function resetPassword(StockCountTeamMember $member)
    {
        $member->user->forceFill([
            'password' => Hash::make('12345678'),
        ])->save();

        return back()->with('success', 'Password reset successfully. The new password is 12345678.');
    }

    public function invite(StockCountTeamMember $member)
    {
        if ($member->status !== 'active' || $member->user->status !== 'active') {
            return back()->with('error', 'Activate the membership and user account before sending a password link.');
        }
        try {
            $status = Password::sendResetLink(['email' => $member->user->email]);
        } catch (\Throwable $exception) {
            report($exception);
            return back()->with('error', 'Unable to send email. Check the mail configuration and try again.');
        }

        return back()->with($status === Password::RESET_LINK_SENT ? 'success' : 'error', __($status));
    }
}
