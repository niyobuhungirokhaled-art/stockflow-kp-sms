<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\Plan;
use App\Models\User;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    public function showRegistrationForm(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $plans = Plan::where('is_active', true)->orderBy('price')->get();
        $categories = BusinessCategory::where('status', 'active')->orderBy('name')->get();
        $selectedPlanId = $request->query('plan');

        // Validate that the selected plan exists and is active
        if ($selectedPlanId && !$plans->contains('id', $selectedPlanId)) {
            $selectedPlanId = null;
        }

        return view('auth.register', compact('plans', 'categories', 'selectedPlanId'));
    }

    public function register(Request $request)
    {
        $request->validate([
            'business_name'        => ['required', 'string', 'max:255'],
            'business_category_id' => ['required', 'exists:business_categories,id'],
            'name'                 => ['required', 'string', 'max:255'],
            'email'                => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password'             => ['required', 'string', 'min:8', 'confirmed'],
            'plan_id'              => ['required', 'exists:plans,id'],
        ]);

        try {
            DB::beginTransaction();

            $plan = Plan::where('id', $request->plan_id)
                ->where('is_active', true)
                ->first();

            if (!$plan) {
                throw ValidationException::withMessages([
                    'plan_id' => 'Selected plan is invalid or inactive.',
                ]);
            }

            $trialDays = $plan->trial_days ?? 7;
            $trialEndsAt = now()->addDays($trialDays);

            // 1. Create Business
            $business = Business::create([
                'name'                 => $request->business_name,
                'code'                 => $this->generateUniqueBusinessCode(),
                'email'                => $request->email,
                'status'               => 'active',
                'plan_id'              => $plan->id,
                'business_category_id' => $request->business_category_id,
                'subscription_status'  => 'trial',
                'subscription_ends_at' => $trialEndsAt,
            ]);

            // 2. Create Admin / Business Owner User
            $user = User::create([
                'name'        => $request->name,
                'email'       => $request->email,
                'password'    => Hash::make($request->password),
                'business_id' => $business->id,
                'role'        => 'business_owner',
                'status'      => 'active',
            ]);

            // 3. Create Subscription Record
            Subscription::create([
                'business_id'   => $business->id,
                'plan_id'       => $plan->id,
                'start_date'    => now(),
                'trial_ends_at' => $trialEndsAt,
                'status'        => 'trial',
            ]);

            DB::commit();

            // 4. Login user
            Auth::login($user);
            $request->session()->regenerate();

            return redirect()
                ->route('tenant.dashboard')
                ->with('success', "Welcome to StockFlowKP! Your {$trialDays}-day free trial has started.");
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->with('error', 'Registration failed. Please try again.');
        }
    }

    private function generateUniqueBusinessCode(): string
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (Business::where('code', $code)->exists());

        return $code;
    }
}
