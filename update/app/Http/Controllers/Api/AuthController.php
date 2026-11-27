<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceRecord;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Mail\NewRegistrationMail;
use App\Models\Subscription;

class AuthController extends Controller
{
    public function staffLogin(Request $request)
    {
        Log::info('🔵 STEP 1: Login attempt initiated', [
            'email'     => $request->email,
            'timestamp' => now(),
        ]);

        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        Log::info('🔵 STEP 2: Validation passed, attempting authentication...');

        if (! Auth::attempt($request->only('email', 'password'))) {
            Log::warning('🔴 STEP 3: Authentication failed - Invalid credentials', [
                'email' => $request->email,
            ]);

            return response()->json([
                'message' => 'Invalid credentials',
            ], 401);
        }

        Log::info('🟢 STEP 4: Authentication successful');

        /** @var User|null $user */
        $user = User::query()
            ->where('email', $request->email)
            ->first();

        if (! $user) {
            Log::error('🔴 STEP 5: Authenticated user could not be resolved after successful attempt', [
                'email' => $request->email,
            ]);

            return response()->json([
                'message' => 'Authenticated user could not be resolved.',
            ], 500);
        }

        Log::info('🔵 STEP 6: Checking user status', [
            'user_id'    => $user->id,
            'user_email' => $user->email,
            'role'       => $user->role,
        ]);

        if (! $user->isActive()) {
            Log::warning('🔴 STEP 7: User account is inactive', [
                'user_id' => $user->id,
            ]);

            return response()->json([
                'message' => 'Account is inactive',
            ], 403);
        }

        Log::info('🟢 STEP 8: User is active');

        if (! $user->canLoginToBusinessApp()) {
            Log::warning('🔴 STEP 9: User role not allowed', [
                'user_id' => $user->id,
                'role'    => $user->role,
            ]);

            return response()->json([
                'message' => 'Access denied. Only business owners and sellers can log in through this endpoint.',
            ], 403);
        }

        Log::info('🟢 STEP 10: User role allowed');

        $isBusinessOwner = $user->isBusinessOwner();
        $isSeller        = $user->isSeller();

        Log::info('🔵 STEP 11: Generating API token');
        $token = $user->createToken('api-token')->plainTextToken;
        Log::info('🟢 STEP 12: API token generated successfully');

        Log::info('🔵 STEP 13: Fetching login payload');

        $business           = $this->getBusiness($user);
        $branch             = $this->getBranch($user);
        $branches           = $this->getBranches($user);
        $permissions        = $this->getPermissions($user);
        $businessCategories = $this->getBusinessCategories();
        $categories         = $this->getCategories($user);
        $units              = $this->getUnits($user);
        $customers          = $this->getCustomers($user);
        $suppliers          = $this->getSuppliers($user);
        $settings           = $this->getSettings($user);
        $products           = $this->getProducts($user);
        $productStocks      = $this->getProductStocks($user);
        $serviceCategories  = $this->getServiceCategories($user);
        $services           = $this->getServices($user);
        $serviceRecords     = $this->getServiceRecords($user);
        $purchases          = $this->getPurchases($user);
        $purchaseItems      = $this->getPurchaseItems($user);
        $sales              = $this->getSales($user);
        $saleItems          = $this->getSaleItems($user);

        Log::info('✅ STEP 14: Preparing login response');

        Log::info('📊 STEP 15: Login response data summary', [
            'user_id'           => $user->id,
            'business_id'       => $user->business_id,
            'branch_id'         => $user->branch_id,
            'is_business_owner' => $isBusinessOwner,
            'is_seller'         => $isSeller,
            'counts'            => [
                'branches'           => count($branches),
                'permissions'        => count($permissions),
                'products'           => count($products),
                'product_stocks'     => count($productStocks),
                'service_categories' => count($serviceCategories),
                'services'           => count($services),
                'service_records'    => count($serviceRecords),
                'purchases'          => count($purchases),
                'sales'              => count($sales),
                'staff'              => $isBusinessOwner ? count($this->getStaffForBusiness($user)) : 0,
            ],
        ]);

        return response()->json([
            'message'             => 'Login successful',
            'token'               => $token,

            'user'                => [
                'id'          => $user->id,
                'name'        => $user->name,
                'email'       => $user->email,
                'phone'       => $user->phone,
                'business_id' => $user->business_id,
                'branch_id'   => $user->branch_id,
                'role'        => $user->role,
                'status'      => $user->status,
            ],

            'context'             => [
                'scope_level'       => $user->scopeLevel(),
                'business_id'       => $user->business_id,
                'branch_id'         => $user->isSeller() ? $user->branch_id : null,
                'is_business_owner' => $isBusinessOwner,
                'is_seller'         => $isSeller,
                'plan_max_branches' => $user->business?->plan?->max_dukas ?? 1,
                'plan_max_staff'    => $user->business?->plan?->max_staff ?? 2,
                'currency'          => $settings?->currency ?? 'USD',
            ],

            'business'            => $business,
            'branch'              => $branch,
            'branches'            => $branches,
            'permissions'         => $permissions,
            'business_categories' => $businessCategories,
            'categories'          => $categories,
            'units'               => $units,
            'customers'           => $customers,
            'suppliers'           => $suppliers,
            'settings'            => $settings,
            'products'            => $products,
            'product_stocks'      => $productStocks,
            'service_categories'  => $serviceCategories,
            'services'            => $services,
            'service_records'     => $serviceRecords,
            'purchases'           => $purchases,
            'purchase_items'      => $purchaseItems,
            'sales'               => $sales,
            'sale_items'          => $saleItems,
            'staff'               => $isBusinessOwner ? $this->getStaffForBusiness($user) : [],
        ]);
    }

    public function sellerLogin(Request $request)
    {
        return $this->staffLogin($request);
    }

    public function login(Request $request)
    {
        // Try to identify the user first to determine their role
        $user = User::where('email', $request->email)->first();

        if ($user && $user->role === 'customer') {
            return $this->normalCustomerLogin($request);
        }

        return $this->staffLogin($request);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $user->tokens()->delete();
            Log::info('🔓 User logged out and tokens revoked', ['user_id' => $user->id]);
        }

        return response()->json([
            'message' => 'Logged out',
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'business_id' => $user->business_id,
                'branch_id' => $user->branch_id,
                'tenants' => [
                    [
                        'id' => $user->business_id,
                        'name' => $user->business?->name ?? 'Default Business',
                    ]
                ],
            ],
        ]);
    }

    public function fetchBusinessCategories()
    {
        return response()->json([
            'categories' => BusinessCategory::where('status', 'active')->get(),
        ]);
    }

    public function register(Request $request)
    {

        $request->validate([
            'business_name' => 'required|string|max:255',
            'business_category_id' => 'required|exists:business_categories,id',
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email|max:255',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8',
        ]);

        try {
            return DB::transaction(function () use ($request) {
                // 1. Create Business
                $businessCode = 'BUS-' . strtoupper(substr(md5(uniqid()), 0, 6));
                $business = Business::create([
                    'name' => $request->business_name,
                    'code' => $businessCode,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'business_category_id' => $request->business_category_id,
                    'plan_id' => 1, // Default Starter Plan
                    'status' => 'active',
                ]);

                // 2. Create Trial Subscription
                Subscription::create([
                    'business_id' => $business->id,
                    'plan_id' => 1,
                    'start_date' => now(),
                    'trial_ends_at' => now()->addDays(14),
                    'status' => 'trial',
                ]);

                // 3. Create User (Business Owner)
                $user = User::create([
                    'business_id' => $business->id,
                    'branch_id' => null, // Will be updated after branch creation
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'password' => Hash::make($request->password),
                    'role' => 'business_owner',
                    'status' => 'active',
                ]);

                // 4. Initialize Settings
                Setting::create([
                    'business_id' => $business->id,
                    'currency' => 'Tsh',
                    'timezone' => 'Africa/Dar_es_Salaam',
                ]);

                Log::info('✅ Registration successful', ['user_id' => $user->id, 'business_id' => $business->id]);

                // Send Email to Super Admin
                try {
                    Mail::to('petsonvedastuskisenya1997@gmail.com')->queue(new NewRegistrationMail($business, $user));
                } catch (\Exception $e) {
                }


                $token = $user->createToken('api-token')->plainTextToken;

                return response()->json([
                    'message' => 'Registration successful',
                    'token' => $token,
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role,
                        'business_id' => $user->business_id,
                        'branch_id' => null,
                    ],
                    'context' => [
                        'business_id' => $user->business_id,
                        'branch_id' => $user->branch_id,
                        'role' => $user->role,
                        'currency' => 'Tsh',
                    ]
                ], 201);
            });
        } catch (\Exception $e) {

            return response()->json([
                'message' => 'Registration failed. Please try again.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function customerRegister(Request $request)
    {


        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email|max:255',
            'phone'    => 'nullable|string|max:20',
            'password' => 'required|string|min:8',
        ]);

        try {
            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'phone'    => $request->phone,
                'password' => Hash::make($request->password),
                'role'     => 'customer',
                'status'   => 'active',
            ]);



            $token = $user->createToken('api-token')->plainTextToken;

            return response()->json([
                'message' => 'Customer registration successful',
                'token'   => $token,
                'user'    => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                    'role'  => $user->role,
                ],
            ], 201);
        } catch (\Exception $e) {

            return response()->json([
                'message' => 'Registration failed. Please try again.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function normalCustomerLogin(Request $request)
    {


        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (! Auth::attempt($request->only('email', 'password'))) {


            return response()->json([
                'message' => 'Invalid credentials',
            ], 401);
        }

        $user = User::where('email', $request->email)->first();

        if ($user->role !== 'customer') {


            return response()->json([
                'message' => 'Access denied. Use the appropriate app for your role.',
            ], 403);
        }

        if (! $user->isActive()) {
            return response()->json([
                'message' => 'Account is inactive',
            ], 403);
        }



        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token'   => $token,
            'user'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role,
            ],
        ]);
    }

    public function fetchBranches(Request $request)
    {
        return response()->json([
            'branches' => $this->getBranches($request->user()),
        ]);
    }

    public function updateBranch(Request $request, Branch $branch)
    {
        /** @var User $user */
        $user = Auth::user();



        $validated = $request->validate([
            'name'    => ['sometimes', 'required', 'string', 'max:255'],
            'phone'   => ['nullable', 'string', 'max:50'],
            'email'   => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $branch->update($validated);

        return response()->json([
            'message' => 'Branch updated successfully',
            'branch'  => $branch->fresh()->only([
                'id',
                'business_id',
                'name',
                'code',
                'phone',
                'email',
                'address',
                'latitude',
                'longitude',
                'is_main',
                'status',
                'created_at',
                'updated_at',
            ]),
        ]);
    }

    public function createBranch(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $business = Business::with('plan')->find($user->business_id);


        // Check subscription limit
        $maxBranches = $business->plan?->max_dukas ?? 1;
        $currentCount = Branch::where('business_id', $business->id)->count();

        if ($currentCount >= $maxBranches) {
            $planName = $business->plan?->name ?? 'current';

            return response()->json([
                'message'      => "Your {$planName} plan allows up to {$maxBranches} branch(es). Please upgrade your subscription to add more.",
                'limit_reached' => true,
                'max_branches' => $maxBranches,
                'current_count' => $currentCount,
            ], 403);
        }

        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'phone'   => ['nullable', 'string', 'max:50'],
            'email'   => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        // Auto-generate unique code
        $code = 'BR-' . strtoupper(substr(md5(uniqid()), 0, 6));
        while (Branch::where('code', $code)->exists()) {
            $code = 'BR-' . strtoupper(substr(md5(uniqid()), 0, 6));
        }

        $isMain = $currentCount === 0;

        $branch = Branch::create([
            'business_id' => $business->id,
            'name'        => $validated['name'],
            'code'        => $code,
            'phone'       => $validated['phone'] ?? null,
            'email'       => $validated['email'] ?? null,
            'address'     => $validated['address'] ?? null,
            'is_main'     => $isMain,
            'status'      => 'active',
        ]);

        if ($user->branch_id === null) {
            $user->update(['branch_id' => $branch->id]);
        }

        return response()->json([
            'message' => 'Branch created successfully',
            'branch'  => $branch->only([
                'id',
                'business_id',
                'name',
                'code',
                'phone',
                'email',
                'address',
                'latitude',
                'longitude',
                'is_main',
                'status',
                'created_at',
                'updated_at',
            ]),
        ], 201);
    }

    // =========================================================================
    // STAFF MANAGEMENT
    // =========================================================================

    public function getStaff()
    {
        /** @var User $user */
        $user = Auth::user();

        $allPermissions = [];
        if ($user->business?->plan) {
            $allPermissions = $user->business->plan->permissions()
                ->where('permissions.is_active', true)
                ->get()
                ->map(fn($p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'label' => $p->label,
                    'module' => $p->module,
                ]);
        }

        return response()->json([
            'staff' => $this->getStaffForBusiness($user),
            'max_staff' => $user->business?->plan?->max_staff ?? 2,
            'all_permissions' => $allPermissions,
        ]);
    }

    public function createStaff(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();


        $business = Business::with('plan')->find($user->business_id);
        $maxStaff = $business->plan?->max_staff ?? 2;
        $currentCount = User::where('business_id', $business->id)
            ->where('role', '!=', 'business_owner')
            ->where('status', 'active')
            ->count();

        if ($maxStaff > 0 && $currentCount >= $maxStaff) {
            $planName = $business->plan?->name ?? 'current';
            return response()->json([
                'message' => "Your {$planName} plan allows up to {$maxStaff} staff member(s). Please upgrade to add more.",
                'limit_reached' => true,
                'max_staff' => $maxStaff,
                'current_count' => $currentCount,
            ], 403);
        }

        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone'     => ['nullable', 'string', 'max:50'],
            'password'  => ['required', 'string', 'min:6'],
            'role'      => ['required', 'string', 'in:seller,manager,store_keeper,accountant'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ]);

        // Verify branch belongs to this business
        $branch = Branch::where('id', $validated['branch_id'])
            ->where('business_id', $business->id)
            ->first();

        if (! $branch) {
            return response()->json(['message' => 'Branch not found in your business.'], 422);
        }

        $staff = User::create([
            'name'        => $validated['name'],
            'email'       => $validated['email'],
            'phone'       => $validated['phone'] ?? null,
            'password'    => \Illuminate\Support\Facades\Hash::make($validated['password']),
            'role'        => $validated['role'],
            'business_id' => $business->id,
            'branch_id'   => $branch->id,
            'status'      => 'active',
        ]);

        $staff->load(['permissions', 'branch:id,name']);

        return response()->json([
            'message' => 'Staff member created successfully',
            'staff'   => $this->formatStaffMember($staff),
        ], 201);
    }

    public function updateStaff(Request $request, User $staff)
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user->isBusinessOwner() || $staff->business_id !== $user->business_id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'name'      => ['sometimes', 'required', 'string', 'max:255'],
            'email'     => ['sometimes', 'required', 'email', 'max:255', 'unique:users,email,' . $staff->id],
            'phone'     => ['nullable', 'string', 'max:50'],
            'role'      => ['sometimes', 'string', 'in:seller,manager,store_keeper,accountant'],
            'branch_id' => ['sometimes', 'integer', 'exists:branches,id'],
            'status'    => ['sometimes', 'string', 'in:active,inactive'],
            'password'  => ['sometimes', 'required', 'string', 'min:6'],
        ]);

        if (isset($validated['branch_id'])) {
            $branch = Branch::where('id', $validated['branch_id'])
                ->where('business_id', $user->business_id)
                ->first();
            if (! $branch) {
                return response()->json(['message' => 'Branch not found in your business.'], 422);
            }
        }

        if (isset($validated['password'])) {
            $validated['password'] = \Illuminate\Support\Facades\Hash::make($validated['password']);
        }

        $staff->update($validated);
        $staff->load(['permissions', 'branch:id,name']);

        return response()->json([
            'message' => 'Staff updated successfully',
            'staff'   => $this->formatStaffMember($staff->fresh()),
        ]);
    }

    public function deleteStaff(User $staff)
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user->isBusinessOwner() || $staff->business_id !== $user->business_id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if ($staff->isBusinessOwner()) {
            return response()->json(['message' => 'Cannot deactivate a business owner.'], 422);
        }

        $staff->update(['status' => 'inactive']);
        $staff->tokens()->delete();

        return response()->json(['message' => 'Staff deactivated successfully']);
    }

    public function updateStaffPermissions(Request $request, User $staff)
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user->isBusinessOwner() || $staff->business_id !== $user->business_id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'permission_ids'   => ['required', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $staff->permissions()->sync($validated['permission_ids']);
        $staff->load(['permissions', 'branch:id,name']);

        return response()->json([
            'message' => 'Permissions updated successfully',
            'staff'   => $this->formatStaffMember($staff),
        ]);
    }

    private function formatStaffMember(User $staff): array
    {
        return [
            'id'          => $staff->id,
            'name'        => $staff->name,
            'email'       => $staff->email,
            'phone'       => $staff->phone,
            'role'        => $staff->role,
            'status'      => $staff->status,
            'business_id' => $staff->business_id,
            'branch_id'   => $staff->branch_id,
            'branch_name' => $staff->branch?->name,
            'permissions' => $staff->permissions->map(fn($p) => [
                'id'   => $p->id,
                'name' => $p->name,
                'label' => $p->label,
                'module' => $p->module,
            ])->values()->toArray(),
            'created_at'  => $staff->created_at?->toDateTimeString(),
            'updated_at'  => $staff->updated_at?->toDateTimeString(),
        ];
    }

    public function liveSync(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! ($user instanceof User)) {
            return response()->json([
                'message' => 'Unauthenticated or invalid user session.',
            ], 401);
        }

        $validated = $request->validate([
            'last_sync_at' => ['nullable', 'date'],
        ]);

        $lastSyncAt = $validated['last_sync_at'] ?? null;

        try {
            Log::info('🔵 LIVE SYNC STARTED', [
                'user_id'      => $user->id,
                'business_id'  => $user->business_id,
                'branch_id'    => $user->branch_id,
                'last_sync_at' => $lastSyncAt,
            ]);

            $products          = $this->getProducts($user, $lastSyncAt);
            $productStocks     = $this->getProductStocks($user, $lastSyncAt);
            $settings          = $this->getSettingsCollectionForSync($user, $lastSyncAt);
            $serviceCategories = $this->getServiceCategories($user, $lastSyncAt);
            $services          = $this->getServices($user, $lastSyncAt);
            $permissions       = $this->getPermissions($user);
            $branches          = $this->getBranches($user);



            return response()->json([
                'message'            => 'Live sync fetched successfully',
                'synced_at'          => now()->toDateTimeString(),
                'products'           => $products,
                'product_stocks'     => $productStocks,
                'settings'           => $settings,
                'service_categories' => $serviceCategories,
                'services'           => $services,
                'service_records'    => $this->getServiceRecords($user, $lastSyncAt),
                'permissions'        => $permissions,
                'branches'           => $branches,
                'sales'              => $this->getSales($user, $lastSyncAt),
                'sale_items'         => $this->getSaleItems($user, $lastSyncAt),
            ]);
        } catch (\Throwable $e) {


            return response()->json([
                'message' => 'Failed to sync live data.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    protected function getBusiness(User $user)
    {
        return Business::query()
            ->select(
                'id',
                'name',
                'code',
                'phone',
                'email',
                'address',
                'logo',
                'status',
                'plan_id',
                'business_category_id'
            )
            ->find($user->business_id);
    }

    protected function getBranch(User $user)
    {
        return Branch::query()
            ->select(
                'id',
                'business_id',
                'name',
                'code',
                'phone',
                'email',
                'address',
                'latitude',
                'longitude',
                'is_main',
                'status'
            )
            ->find($user->branch_id);
    }

    protected function getBranches(User $user)
    {
        return Branch::query()
            ->where('business_id', $user->business_id)
            ->when($user->isSeller() && $user->branch_id, fn(Builder $q) => $q->where('id', $user->branch_id))
            ->select(
                'id',
                'business_id',
                'name',
                'code',
                'phone',
                'email',
                'address',
                'latitude',
                'longitude',
                'is_main',
                'status',
                'created_at',
                'updated_at'
            )
            ->get();
    }

    protected function getPermissions(User $user)
    {
        return Permission::query()
            ->join('user_permissions', 'permissions.id', '=', 'user_permissions.permission_id')
            ->where('user_permissions.user_id', $user->id)
            ->where('permissions.is_active', true)
            ->select(
                'permissions.id',
                'permissions.name',
                'permissions.label',
                'permissions.module',
                'permissions.description'
            )
            ->get();
    }

    protected function getBusinessCategories()
    {
        return BusinessCategory::query()
            ->where('status', 'active')
            ->select(
                'id',
                'name',
                'slug',
                'description',
                'status',
                'created_at',
                'updated_at'
            )
            ->get();
    }

    protected function getCategories(User $user)
    {
        return Category::query()
            ->where('business_id', $user->business_id)
            ->where('status', 'active')
            ->select(
                'id',
                'business_id',
                'name',
                'description',
                'status',
                'created_at',
                'updated_at'
            )
            ->get();
    }

    protected function getUnits(User $user)
    {
        return Unit::query()
            ->where('business_id', $user->business_id)
            ->select(
                'id',
                'business_id',
                'name',
                'short_name',
                'created_at',
                'updated_at'
            )
            ->get();
    }

    protected function getCustomers(User $user)
    {
        return Customer::query()
            ->where('business_id', $user->business_id)
            ->select(
                'id',
                'business_id',
                'name',
                'email',
                'phone',
                'address',
                'status',
                'created_at',
                'updated_at'
            )
            ->get();
    }

    protected function getSuppliers(User $user)
    {
        return Supplier::query()
            ->where('business_id', $user->business_id)
            ->select(
                'id',
                'business_id',
                'name',
                'email',
                'phone',
                'address',
                'status',
                'created_at',
                'updated_at'
            )
            ->get();
    }

    protected function getSettings(User $user)
    {
        return Setting::query()
            ->where('business_id', $user->business_id)
            ->select(
                'id',
                'business_id',
                'currency',
                'timezone',
                'low_stock_notification',
                'allow_negative_stock',
                'receipt_footer',
                'created_at',
                'updated_at'
            )
            ->first();
    }

    protected function getSettingsCollectionForSync(User $user, ?string $lastSyncAt = null)
    {
        return Setting::query()
            ->where('business_id', $user->business_id)
            ->when($lastSyncAt, fn(Builder $q) => $q->where('updated_at', '>', $lastSyncAt))
            ->select(
                'id',
                'business_id',
                'currency',
                'timezone',
                'low_stock_notification',
                'allow_negative_stock',
                'receipt_footer',
                'created_at',
                'updated_at'
            )
            ->get();
    }

    protected function getProducts(User $user, ?string $lastSyncAt = null)
    {
        return Product::query()
            ->where('business_id', $user->business_id)
            ->when($user->isSeller() && $user->branch_id, function (Builder $q) use ($user) {
                $q->where(function (Builder $sub) use ($user) {
                    $sub->whereNull('branch_id')
                        ->orWhere('branch_id', $user->branch_id);
                });
            })
            ->where('status', 'active')
            ->when($lastSyncAt, fn(Builder $q) => $q->where('updated_at', '>', $lastSyncAt))
            ->with(['category', 'unit'])
            ->select(
                'id',
                'business_id',
                'branch_id',
                'category_id',
                'unit_id',
                'name',
                'slug',
                'sku',
                'barcode',
                'buy_price',
                'sell_price',
                'wholesale_price',
                'stock_alert_level',
                'image',
                'description',
                'is_service',
                'status',
                'created_at',
                'updated_at'
            )
            ->get();
    }

    protected function getProductStocks(User $user, ?string $lastSyncAt = null)
    {
        return ProductStock::query()
            ->where('business_id', $user->business_id)
            ->when($user->isSeller() && $user->branch_id, fn(Builder $q) => $q->where('branch_id', $user->branch_id))
            ->when($lastSyncAt, fn(Builder $q) => $q->where('updated_at', '>', $lastSyncAt))
            ->with(['product'])
            ->select(
                'id',
                'business_id',
                'branch_id',
                'product_id',
                'quantity',
                'average_cost',
                'created_at',
                'updated_at'
            )
            ->get();
    }

    protected function getServiceCategories(User $user, ?string $lastSyncAt = null)
    {
        return ServiceCategory::query()
            ->where('business_id', $user->business_id)
            ->where('status', true)
            ->when($lastSyncAt, fn(Builder $q) => $q->where('updated_at', '>', $lastSyncAt))
            ->select(
                'id',
                'business_id',
                'name',
                'slug',
                'description',
                'created_by',
                'created_at',
                'updated_at'
            )
            ->get();
    }

    protected function getServices(User $user, ?string $lastSyncAt = null)
    {
        return Service::query()
            ->where('business_id', $user->business_id)
            ->when($user->isSeller() && $user->branch_id, function (Builder $q) use ($user) {
                $q->where(function (Builder $sub) use ($user) {
                    $sub->whereNull('branch_id')
                        ->orWhere('branch_id', $user->branch_id);
                });
            })
            ->where('status', true)
            ->when($lastSyncAt, fn(Builder $q) => $q->where('updated_at', '>', $lastSyncAt))
            ->select(
                'id',
                'business_id',
                'branch_id',
                'service_category_id',
                'name',
                'slug',
                'price',
                'cost',
                'description',
                'image',
                'created_by',
                'created_at',
                'updated_at'
            )
            ->get();
    }

    protected function getServiceRecords(User $user, ?string $lastSyncAt = null)
    {
        return ServiceRecord::query()
            ->where('business_id', $user->business_id)
            ->when($user->isSeller() && $user->branch_id, fn(Builder $q) => $q->where('branch_id', $user->branch_id))
            ->when($user->isSeller(), fn(Builder $q) => $q->where('user_id', $user->id))
            ->when($lastSyncAt, fn(Builder $q) => $q->where('updated_at', '>', $lastSyncAt))
            ->with(['service', 'customer'])
            ->select(
                'id',
                'local_id',
                'business_id',
                'branch_id',
                'service_id',
                'customer_id',
                'user_id',
                'record_no',
                'service_date',
                'qty',
                'unit_price',
                'discount',
                'tax',
                'total',
                'paid_amount',
                'due_amount',
                'payment_status',
                'status',
                'note',
                'created_at',
                'updated_at'
            )
            ->get();
    }

    protected function getPurchases(User $user)
    {
        return Purchase::query()
            ->where('business_id', $user->business_id)
            ->when($user->isSeller() && $user->branch_id, fn(Builder $q) => $q->where('branch_id', $user->branch_id))
            ->with(['supplier', 'items.product'])
            ->select(
                'id',
                'business_id',
                'branch_id',
                'supplier_id',
                'purchase_no',
                'purchase_date',
                'subtotal',
                'discount',
                'tax',
                'total',
                'paid_amount',
                'due_amount',
                'status',
                'note',
                'created_by',
                'created_at',
                'updated_at'
            )
            ->get();
    }

    protected function getPurchaseItems(User $user)
    {
        return PurchaseItem::query()
            ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->where('purchases.business_id', $user->business_id)
            ->when($user->isSeller() && $user->branch_id, fn(Builder $q) => $q->where('purchases.branch_id', $user->branch_id))
            ->with(['product', 'purchase'])
            ->select(
                'purchase_items.id',
                'purchase_items.purchase_id',
                'purchase_items.product_id',
                'purchase_items.quantity',
                'purchase_items.buy_price',
                'purchase_items.subtotal',
                'purchase_items.created_at',
                'purchase_items.updated_at'
            )
            ->get();
    }

    protected function getSales(User $user, $lastSyncAt = null)
    {
        Log::info('🔍 GET SALES CALLED', [
            'user_id' => $user->id,
            'business_id' => $user->business_id,
            'last_sync_at' => $lastSyncAt
        ]);

        $query = Sale::query()
            ->where('business_id', $user->business_id)
            ->when($user->isSeller() && $user->branch_id, fn(Builder $q) => $q->where('branch_id', $user->branch_id))
            ->when($lastSyncAt, fn(Builder $q) => $q->where('updated_at', '>', $lastSyncAt))
            ->with(['customer', 'items.product'])
            ->select(
                'id',
                'business_id',
                'branch_id',
                'customer_id',
                'sale_no',
                'sale_date',
                'subtotal',
                'discount',
                'tax',
                'total',
                'paid_amount',
                'due_amount',
                'payment_status',
                'sale_status',
                'note',
                'created_by',
                'created_at',
                'updated_at'
            );

        $results = $query->get();
        Log::info('🔍 GET SALES COMPLETED', ['count' => $results->count()]);
        return $results;
    }

    protected function getSaleItems(User $user, $lastSyncAt = null)
    {
        return SaleItem::query()
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.business_id', $user->business_id)
            ->when($user->isSeller() && $user->branch_id, fn(Builder $q) => $q->where('sales.branch_id', $user->branch_id))
            ->when($lastSyncAt, fn(Builder $q) => $q->where('sale_items.updated_at', '>', $lastSyncAt))
            ->with(['product', 'sale'])
            ->select(
                'sale_items.id',
                'sale_items.sale_id',
                'sale_items.product_id',
                'sale_items.quantity',
                'sale_items.price',
                'sale_items.cost_price',
                'sale_items.subtotal',
                'sale_items.created_at',
                'sale_items.updated_at'
            )
            ->get();
    }

    protected function getStaffForBusiness(User $user): array
    {
        return User::where('business_id', $user->business_id)
            ->where('role', '!=', 'business_owner')
            ->with(['permissions', 'branch:id,name'])
            ->get()
            ->map(fn(User $s) => $this->formatStaffMember($s))
            ->toArray();
    }
}
