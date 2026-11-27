<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BranchController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner()) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        $branches = $user->business->branches;

        $limitExceeded = $business->branchLimitExceeded();
        $excessCount = $business->excessBranchesCount();

        return view('tenant.branches.index', compact('branches', 'limitExceeded', 'excessCount'));
    }

    public function create()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner()) {
            abort(403, 'Unauthorized access.');
        }
        return view('tenant.branches.create');
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner()) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        $plan = $business->plan;

        // Auto-set branch type based on business type
        if ($business->isPos()) {
            $request->merge(['type' => 'product']);
        } elseif ($business->isService()) {
            $request->merge(['type' => 'service']);
        }

        // Enforce Plan Limits
        if ($plan && !$plan->canAddBranch($business->branches()->where('status', 'active')->count())) {
            return redirect()
                ->route('tenant.branches.index')
                ->with('error', "Your current plan allows only {$plan->max_dukas} active branches. Please upgrade your plan or inactivate existing branches to add more.");
        }

        $request->validate([
            'name'                   => ['required', 'string', 'max:255'],
            'logo'                   => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:4096'],
            'type'                   => ['required', 'in:product,service,both'],
            'phone'                  => ['nullable', 'string', 'max:20'],
            'whatsapp_number'        => ['nullable', 'string', 'max:50'],
            'email'                  => ['nullable', 'email', 'max:255'],
            'website'                => ['nullable', 'string', 'max:255'],
            'address'                => ['nullable', 'string'],
            'description'            => ['nullable', 'string'],
            'latitude'               => ['nullable', 'numeric'],
            'longitude'              => ['nullable', 'numeric'],
            'opening_time'           => ['nullable'],
            'closing_time'           => ['nullable'],
            'city'                   => ['nullable', 'string', 'max:100'],
            'country'                => ['nullable', 'string', 'max:100'],
            'social_links'           => ['nullable', 'array'],
            'additional_information' => ['nullable', 'array'],
            'payment_methods'        => ['nullable', 'array'],
            'payment_methods.*.type' => ['nullable', 'string'],
            'payment_methods.*.provider' => ['nullable', 'string'],
            'payment_methods.*.account_name' => ['nullable', 'string'],
            'payment_methods.*.account_number' => ['nullable', 'string'],
            'is_main'                => ['nullable', 'boolean'],
        ]);

        $hasBranches = $business->branches()->exists();

        $paymentMethods = collect($request->payment_methods ?? [])->filter(function($pm) {
            return !empty($pm['account_number']) || !empty($pm['provider']) || !empty($pm['type']);
        })->values()->toArray();

        $logoPath = null;
        if ($request->hasFile('logo') && $request->file('logo')->isValid()) {
            $logoPath = $request->file('logo')->store('branches', 'public');
        }

        $branch = Branch::create([
            'business_id'            => $business->id,
            'name'                   => $request->name,
            'logo'                   => $logoPath,
            'type'                   => $request->type ?? 'both',
            'code'                   => $this->generateUniqueBranchCode($business->id),
            'phone'                  => $request->phone,
            'whatsapp_number'        => $request->whatsapp_number,
            'email'                  => $request->email,
            'website'                => $request->website,
            'address'                => $request->address,
            'description'            => $request->description,
            'latitude'               => $request->latitude,
            'longitude'              => $request->longitude,
            'opening_time'           => $request->opening_time,
            'closing_time'           => $request->closing_time,
            'city'                   => $request->city,
            'country'                => $request->country ?? 'Tanzania',
            'social_links'           => $request->social_links,
            'additional_information' => $request->additional_information,
            'payment_methods'        => empty($paymentMethods) ? null : $paymentMethods,
            'is_main'                => !$hasBranches ? true : ($request->is_main ?? false),
            'status'                 => 'active',
        ]);

        // Ensure only one main branch exists if this one is set as main
        if ($branch->is_main) {
            $business->branches()->where('id', '!=', $branch->id)->update(['is_main' => false]);

            // Link user to this branch if they don't have one
            if (!auth()->user()->branch_id) {
                auth()->user()->update(['branch_id' => $branch->id]);
            }
        }

        return redirect()
            ->route('tenant.branches.index')
            ->with('success', 'Branch created successfully!');
    }

    public function edit(Branch $branch)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner()) {
            abort(403, 'Unauthorized access.');
        }
        // Ensure user belongs to the same business
        if ($branch->business_id !== $user->business_id) {
            abort(403);
        }

        return view('tenant.branches.edit', compact('branch'));
    }

    public function update(Request $request, Branch $branch)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner()) {
            abort(403, 'Unauthorized access.');
        }
        if ($branch->business_id !== $user->business_id) {
            abort(403);
        }
        $business = $user->business;
        // Auto-set branch type based on business type
        if ($business->isPos()) {
            $request->merge(['type' => 'product']);
        } elseif ($business->isService()) {
            $request->merge(['type' => 'service']);
        }

        $request->validate([
            'name'                   => ['required', 'string', 'max:255'],
            'logo'                   => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:4096'],
            'type'                   => ['required', 'in:product,service,both'],
            'phone'                  => ['nullable', 'string', 'max:20'],
            'whatsapp_number'        => ['nullable', 'string', 'max:50'],
            'email'                  => ['nullable', 'email', 'max:255'],
            'website'                => ['nullable', 'string', 'max:255'],
            'address'                => ['nullable', 'string'],
            'description'            => ['nullable', 'string'],
            'latitude'               => ['nullable', 'numeric'],
            'longitude'              => ['nullable', 'numeric'],
            'opening_time'           => ['nullable'],
            'closing_time'           => ['nullable'],
            'city'                   => ['nullable', 'string', 'max:100'],
            'country'                => ['nullable', 'string', 'max:100'],
            'social_links'           => ['nullable', 'array'],
            'additional_information' => ['nullable', 'array'],
            'is_main'                => ['nullable', 'boolean'],
            'status'                 => ['required', 'in:active,inactive'],
            'min_order_amount'       => ['nullable', 'numeric', 'min:0'],
            'offers_nationwide_shipping' => ['nullable', 'boolean'],
            'shipping_regions'       => ['nullable', 'array'],
            'shipping_fee_estimate' => ['nullable', 'numeric', 'min:0'],
            'shipping_carrier_notes' => ['nullable', 'string', 'max:500'],
            'payment_methods'        => ['nullable', 'array'],
            'payment_methods.*.type' => ['nullable', 'string'],
            'payment_methods.*.provider' => ['nullable', 'string'],
            'payment_methods.*.account_name' => ['nullable', 'string'],
            'payment_methods.*.account_number' => ['nullable', 'string'],
        ]);

        $paymentMethods = collect($request->payment_methods ?? [])->filter(function($pm) {
            return !empty($pm['account_number']) || !empty($pm['provider']) || !empty($pm['type']);
        })->values()->toArray();

        $updateData = [
            'name'                       => $request->name,
            'type'                       => $request->type,
            'phone'                      => $request->phone,
            'whatsapp_number'            => $request->whatsapp_number,
            'email'                      => $request->email,
            'website'                    => $request->website,
            'address'                    => $request->address,
            'description'                => $request->description,
            'latitude'                   => $request->latitude,
            'longitude'                  => $request->longitude,
            'opening_time'               => $request->opening_time,
            'closing_time'               => $request->closing_time,
            'city'                       => $request->city,
            'country'                    => $request->country ?? 'Tanzania',
            'social_links'               => $request->social_links,
            'additional_information'     => $request->additional_information,
            'is_main'                    => $request->is_main ?? $branch->is_main,
            'status'                     => $request->status,
            'min_order_amount'           => $request->filled('min_order_amount') ? $request->min_order_amount : 0,
            'offers_nationwide_shipping' => $request->has('offers_nationwide_shipping') ? true : false,
            'shipping_regions'           => $request->shipping_regions,
            'shipping_fee_estimate'     => $request->shipping_fee_estimate,
            'shipping_carrier_notes'     => $request->shipping_carrier_notes,
            'payment_methods'            => empty($paymentMethods) ? null : $paymentMethods,
        ];

        if ($request->hasFile('logo') && $request->file('logo')->isValid()) {
            $updateData['logo'] = $request->file('logo')->store('branches', 'public');
        }

        $branch->update($updateData);

        // Ensure only one main branch exists if this one is set as main
        if ($branch->is_main) {
            $branch->business->branches()->where('id', '!=', $branch->id)->update(['is_main' => false]);
        }

        return redirect()
            ->route('tenant.branches.index')
            ->with('success', 'Branch updated successfully!');
    }

    public function destroy(Branch $branch)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner()) {
            abort(403, 'Unauthorized access.');
        }
        if ($branch->business_id !== $user->business_id) {
            abort(403);
        }

        if ($branch->is_main) {
            return back()->with('error', 'Cannot delete the main branch. Please designate another branch as main first.');
        }

        $branch->delete();

        return redirect()
            ->route('tenant.branches.index')
            ->with('success', 'Branch deleted successfully!');
    }

    private function generateUniqueBranchCode($businessId): string
    {
        do {
            $code = strtoupper('BR-' . Str::random(6));
        } while (Branch::where('business_id', $businessId)->where('code', $code)->exists());

        return $code;
    }

    public function switchBranch(Branch $branch)
    {
        $user = auth()->user();
        
        // Ensure user belongs to the same business
        if ($branch->business_id !== $user->business_id) {
            abort(403, 'Unauthorized access to this branch.');
        }

        if (!$user->isBusinessOwner() && !in_array((int) $branch->id, $user->assignedBranchIds(), true)) {
            abort(403, 'Staff can only access their assigned branches.');
        }

        // Store the selected branch in session
        session()->put('branch_id', $branch->id);
        session()->put('branch_name', $branch->name);
        session()->forget('dashboard_consolidated');

        if (parse_url(url()->previous(), PHP_URL_PATH) === parse_url(route('tenant.dashboard.consolidated'), PHP_URL_PATH)) {
            return redirect()->route('tenant.dashboard')->with('success', 'Switched to ' . $branch->name);
        }

        $previousUrl = url()->previous();
        $appUrl = url('/');

        if (str_starts_with($previousUrl, $appUrl)) {
            $parts = parse_url($previousUrl);
            parse_str($parts['query'] ?? '', $query);
            $query['branch_id'] = $branch->id;

            $redirectUrl = ($parts['path'] ?? '/')
                . (empty($query) ? '' : '?' . http_build_query($query))
                . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');

            return redirect($redirectUrl)->with('success', 'Switched to ' . $branch->name);
        }

        return redirect()->route('tenant.dashboard')->with('success', 'Switched to ' . $branch->name);
    }
}
