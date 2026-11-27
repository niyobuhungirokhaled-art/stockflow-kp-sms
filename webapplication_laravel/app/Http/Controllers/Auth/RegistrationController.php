<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\Plan;
use App\Models\User;
use App\Models\Subscription;
use App\Services\MshastraSmsService;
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
        $selectedPlanId = old('plan_id', $request->query('plan_id') ?? $request->query('plan'));

        // Validate that the selected plan exists and is active
        if ($selectedPlanId && !$plans->contains('id', $selectedPlanId)) {
            $selectedPlanId = null;
        }

        return view('auth.register', compact('plans', 'categories', 'selectedPlanId'));
    }

    public function register(Request $request)
    {
        $planId = $request->input('plan_id');
        $selectedPlan = is_scalar($planId) ? Plan::where('is_active', true)->find($planId) : null;
        $isHotelPlan = $selectedPlan && $selectedPlan->max_rooms > 0;
        $hotelCategory = $isHotelPlan
            ? BusinessCategory::where('status', 'active')->where('slug', 'hotel')->first()
            : null;
        if ($isHotelPlan) {
            // Hotel onboarding uses the existing combined operational type internally.
            $request->merge(['type' => 'both']);
        }
        $request->validate([
            'business_name'        => ['required', 'string', 'max:255'],
            'business_category_id' => array_merge(['required', 'exists:business_categories,id'],
                $isHotelPlan ? [\Illuminate\Validation\Rule::in($hotelCategory ? [$hotelCategory->id] : [])] : []),
            'type'                 => ['required', 'string', 'in:pos,service,both'],
            'name'                 => ['required', 'string', 'max:255'],
            'email'                => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone'                => ['required', 'string', 'max:20'],
            'location'             => ['required', 'string', 'max:255'],
            'password'             => ['required', 'string', 'min:8', 'confirmed'],
            'plan_id'              => ['required', 'integer', 'exists:plans,id'],
        ]);
        if (! MshastraSmsService::formatPhoneNumber($request->phone)) {
            throw ValidationException::withMessages(['phone' => __('password_otp.invalid_phone')]);
        }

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
            $businessCode = 'SF' . strtoupper(substr(md5(uniqid(microtime(), true)), 0, 6));
            $business = Business::create([
                'name'                 => $request->business_name,
                'code'                 => $businessCode,
                'email'                => $request->email,
                'phone'                => $request->phone,
                'status'               => 'active',
                'plan_id'              => $plan->id,
                'business_category_id' => $request->business_category_id,
                'subscription_status'  => 'trial',
                'subscription_ends_at' => $trialEndsAt,
                'type'                 => $request->type,
            ]);

            // 2. Create Default / Main Branch
            $branchType = $request->type;
            if ($branchType === 'pos') {
                $branchType = 'product';
            }

            $branchCode = 'BR-' . strtoupper(substr(md5(uniqid(microtime(), true)), 0, 6));

            $branch = \App\Models\Branch::create([
                'business_id' => $business->id,
                'name'        => 'Main Branch',
                'code'        => $branchCode,
                'type'        => $branchType,
                'phone'       => $request->phone,
                'email'       => $request->email,
                'address'     => $request->location,
                'is_main'     => true,
                'status'      => 'active',
            ]);

            // 3. Create Admin / Business Owner User linked to Main Branch
            $user = User::create([
                'name'        => $request->name,
                'email'       => $request->email,
                'phone'       => $request->phone,
                'password'    => Hash::make($request->password),
                'business_id' => $business->id,
                'branch_id'   => $branch->id,
                'role'        => 'business_owner',
                'status'      => 'active',
            ]);

            $user->phone_verification_required = true;
            $user->save();

            // 4. Create Subscription Record
            Subscription::create([
                'business_id'   => $business->id,
                'plan_id'       => $plan->id,
                'start_date'    => now(),
                'trial_ends_at' => $trialEndsAt,
                'status'        => 'trial',
            ]);

            // 5. Initialize Settings
            \App\Models\Setting::create([
                'business_id' => $business->id,
                'currency'    => 'Tsh',
                'timezone'    => 'Africa/Dar_es_Salaam',
            ]);

            DB::commit();

            // 6. Login user
            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->route('phone-verification.notice');
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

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
