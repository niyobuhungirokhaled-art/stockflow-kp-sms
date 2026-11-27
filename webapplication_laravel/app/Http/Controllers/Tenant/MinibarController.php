<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\MinibarCheck;
use App\Models\MinibarProduct;
use App\Models\Product;
use App\Models\Room;
use App\Models\RoomMinibarStock;
use App\Services\MinibarService;
use Illuminate\Http\Request;

class MinibarController extends Controller
{
    protected MinibarService $minibarService;

    public function __construct(MinibarService $minibarService)
    {
        $this->minibarService = $minibarService;
    }

    /**
     * Display Minibar Catalog & Settings.
     */
    public function index()
    {
        $user = auth()->user();
        $business = $user->business;

        if (!$this->minibarService->isMinibarEnabled($business)) {
            return redirect()->route('tenant.hotel-settings.index')->with('info', 'Minibar module is currently disabled. You can enable it in Hotel Settings.');
        }

        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()?->id;

        $minibarProducts = MinibarProduct::with('product')
            ->where('business_id', $business->id)
            ->when($branchId, function ($q) use ($branchId) {
                $q->where(function ($bq) use ($branchId) {
                    $bq->where('branch_id', $branchId)->orWhereNull('branch_id');
                });
            })
            ->get();

        $posProducts = Product::where('business_id', $business->id)
            ->where('status', 'active')
            ->when($branchId, function ($q) use ($branchId) {
                $q->where(function ($bq) use ($branchId) {
                    $bq->where('branch_id', $branchId)->orWhereNull('branch_id');
                });
            })
            ->orderBy('name')
            ->get();

        $settings = $this->minibarService->getMinibarSettings($business);

        return view('tenant.minibar.index', compact('minibarProducts', 'posProducts', 'settings'));
    }

    /**
     * Save/Update Minibar Configuration Settings.
     */
    public function updateSettings(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;

        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_hotel_settings')) {
            abort(403, 'Unauthorized access.');
        }

        $settings = [
            'hotel_minibar_enabled' => $request->has('hotel_minibar_enabled'),
            'minibar_auto_charge_consumption' => $request->has('minibar_auto_charge_consumption'),
            'minibar_allow_food' => $request->has('minibar_allow_food'),
            'minibar_allow_beverage' => $request->has('minibar_allow_beverage'),
            'minibar_allow_other' => $request->has('minibar_allow_other'),
            'minibar_use_pos_price' => $request->has('minibar_use_pos_price'),
            'minibar_allow_price_override' => $request->has('minibar_allow_price_override'),
            'minibar_require_staff_confirmation' => $request->has('minibar_require_staff_confirmation'),
            'minibar_default_restock_method' => $request->get('minibar_default_restock_method', 'par_level'),
        ];

        $this->minibarService->updateMinibarSettings($business, $settings);

        return redirect()->back()->with('success', 'Minibar configuration settings updated successfully.');
    }

    /**
     * Map a POS product to a Minibar item.
     */
    public function storeProduct(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;

        $request->validate([
            'product_id' => 'required|exists:products,id',
            'item_type' => 'required|in:food,beverage,other',
            'price_override' => 'nullable|numeric|min:0',
            'par_level_default' => 'nullable|integer|min:0',
            'reorder_level' => 'nullable|integer|min:0',
        ]);

        try {
            $this->minibarService->saveMinibarProduct($business, $request->all());
            return redirect()->back()->with('success', 'Minibar product catalog item saved successfully.');
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Update an existing minibar product catalog item.
     */
    public function updateProduct(Request $request, MinibarProduct $minibarProduct)
    {
        $user = auth()->user();
        if ($minibarProduct->business_id !== $user->business->id) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'item_type' => 'required|in:food,beverage,other',
            'price_override' => 'nullable|numeric|min:0',
            'par_level_default' => 'nullable|integer|min:0',
            'reorder_level' => 'nullable|integer|min:0',
        ]);

        $minibarProduct->update([
            'item_type' => $request->item_type,
            'price_override' => $request->filled('price_override') ? (float)$request->price_override : null,
            'par_level_default' => (int)($request->par_level_default ?? 0),
            'reorder_level' => (int)($request->reorder_level ?? 0),
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->back()->with('success', 'Minibar product catalog item updated successfully.');
    }

    /**
     * Toggle active/deactive status of a minibar product catalog item.
     */
    public function toggleProductStatus(MinibarProduct $minibarProduct)
    {
        $user = auth()->user();
        if ($minibarProduct->business_id !== $user->business->id) {
            abort(403, 'Unauthorized access.');
        }

        $minibarProduct->update([
            'is_active' => !$minibarProduct->is_active,
        ]);

        $statusText = $minibarProduct->is_active ? 'Activated' : 'Deactivated';

        return redirect()->back()->with('success', "Minibar product {$statusText} successfully.");
    }

    /**
     * Permanently delete a minibar product catalog item.
     */
    public function destroyProduct(MinibarProduct $minibarProduct)
    {
        $user = auth()->user();
        if ($minibarProduct->business_id !== $user->business->id) {
            abort(403, 'Unauthorized access.');
        }

        // Delete child minibar stocks & inspection check items to prevent foreign key errors
        \Illuminate\Support\Facades\DB::table('minibar_check_items')->where('minibar_product_id', $minibarProduct->id)->delete();
        \Illuminate\Support\Facades\DB::table('room_minibar_stocks')->where('minibar_product_id', $minibarProduct->id)->delete();

        $minibarProduct->delete();

        return redirect()->back()->with('success', 'Minibar catalog product deleted permanently.');
    }

    /**
     * List rooms and their Minibar Stock status with server-side filtering, pagination & scoped KPIs.
     */
    public function rooms(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;

        if (!$this->minibarService->isMinibarEnabled($business)) {
            return redirect()->route('tenant.hotel-settings.index')->with('info', 'Minibar module is currently disabled.');
        }

        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()?->id;

        // Fetch all rooms for property KPI calculations
        $allRooms = Room::with([
            'minibarStocks.minibarProduct.product',
            'roomType',
            'floorRelation',
            'latestMinibarCheck.inspector'
        ])
        ->where('business_id', $business->id)
        ->when($branchId, function ($q) use ($branchId) {
            $q->where(function ($bq) use ($branchId) {
                $bq->where('branch_id', $branchId)->orWhereNull('branch_id');
            });
        })
        ->get();

        $totalRoomsCount = $allRooms->count();
        $enabledRoomsCount = $allRooms->where('has_minibar', true)->count();
        $needsRestockCount = 0;
        $outOfStockCount = 0;
        $notConfiguredCount = 0;

        foreach ($allRooms as $r) {
            $health = $r->computeMinibarStockHealth();
            if ($health === 'not_configured') {
                $notConfiguredCount++;
            } elseif ($health === 'out_of_stock') {
                $outOfStockCount++;
            } elseif ($health === 'low_stock') {
                $needsRestockCount++;
            }
        }

        // Build filtered query for room table
        $query = Room::with([
            'minibarStocks.minibarProduct.product',
            'roomType',
            'floorRelation',
            'latestMinibarCheck.inspector'
        ])
        ->where('business_id', $business->id)
        ->when($branchId, function ($q) use ($branchId) {
            $q->where(function ($bq) use ($branchId) {
                $bq->where('branch_id', $branchId)->orWhereNull('branch_id');
            });
        });

        // Server-side filtering
        if ($request->filled('search')) {
            $search = strtolower(trim($request->search));
            $query->where(function ($q) use ($search) {
                $q->where('room_number', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('floor_id')) {
            $query->where('floor_id', $request->floor_id);
        }

        if ($request->filled('room_type_id')) {
            $query->where('room_type_id', $request->room_type_id);
        }

        if ($request->filled('minibar_status')) {
            if ($request->minibar_status === 'enabled') {
                $query->where('has_minibar', true);
            } elseif ($request->minibar_status === 'disabled') {
                $query->where('has_minibar', false);
            }
        }

        // Multi-tenant scoped pending inspections count
        $pendingInspectionsCount = MinibarCheck::where('business_id', $business->id)
            ->when($branchId, function ($q) use ($branchId) {
                $q->where(function ($bq) use ($branchId) {
                    $bq->where('branch_id', $branchId)->orWhereNull('branch_id');
                });
            })
            ->whereIn('status', ['pending', 'draft'])
            ->count();

        // Stock health filter
        if ($request->filled('stock_health') && $request->stock_health !== 'all') {
            $targetHealth = $request->stock_health;
            $matchingIds = $allRooms->filter(function ($r) use ($targetHealth) {
                return $r->computeMinibarStockHealth() === $targetHealth;
            })->pluck('id');

            $query->whereIn('id', $matchingIds);
        }

        // Server-side Pagination
        $rooms = $query->paginate(20)->appends($request->query());

        // Global minibar active products
        $minibarProducts = MinibarProduct::with('product')
            ->where('business_id', $business->id)
            ->when($branchId, function ($q) use ($branchId) {
                $q->where(function ($bq) use ($branchId) {
                    $bq->where('branch_id', $branchId)->orWhereNull('branch_id');
                });
            })
            ->where('is_active', true)
            ->get();

        // Auxiliary data for filter dropdowns
        $roomTypes = \App\Models\RoomType::where('business_id', $business->id)->get();
        $floors = \App\Models\Floor::where('business_id', $business->id)->get();

        return view('tenant.minibar.rooms', compact(
            'rooms',
            'minibarProducts',
            'roomTypes',
            'floors',
            'totalRoomsCount',
            'enabledRoomsCount',
            'needsRestockCount',
            'outOfStockCount',
            'notConfiguredCount',
            'pendingInspectionsCount'
        ));
    }

    /**
     * Configure room minibar settings and par levels.
     * Separates configuration from physical stock edits. Never edits current_stock directly.
     */
    public function storeRoomStock(Request $request, Room $room)
    {
        $user = auth()->user();
        if ((int)$room->business_id !== (int)$user->business_id) {
            abort(403, 'Unauthorized access.');
        }

        $hasMinibar = $request->boolean('has_minibar');

        // Disable Minibar Safety: Check if room currently contains stock > 0
        if (!$hasMinibar && $room->has_minibar) {
            $totalStock = RoomMinibarStock::where('room_id', $room->id)->sum('current_stock');
            if ($totalStock > 0) {
                return redirect()->back()->with('error', "Room {$room->room_number} still contains {$totalStock} minibar unit(s). Please return remaining stock to central store before disabling minibar.");
            }
        }

        $room->update(['has_minibar' => $hasMinibar]);

        if ($hasMinibar && $request->has('stocks')) {
            foreach ($request->stocks as $minibarProdId => $stockData) {
                $minibarProd = MinibarProduct::where('business_id', $user->business_id)->find($minibarProdId);
                if (!$minibarProd) {
                    continue;
                }

                $isAssigned = filter_var($stockData['assigned'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if ($isAssigned) {
                    // Update configuration ONLY (par_level and reorder_level), NEVER current_stock!
                    RoomMinibarStock::updateOrCreate(
                        [
                            'room_id' => $room->id,
                            'minibar_product_id' => $minibarProdId,
                        ],
                        [
                            'business_id' => $room->business_id,
                            'branch_id' => $room->branch_id,
                            'par_level' => (int)($stockData['par_level'] ?? $minibarProd->par_level_default),
                            'reorder_level' => (int)($stockData['reorder_level'] ?? $minibarProd->reorder_level ?? 1),
                        ]
                    );
                } else {
                    $existing = RoomMinibarStock::where('room_id', $room->id)
                        ->where('minibar_product_id', $minibarProdId)
                        ->first();
                    if ($existing) {
                        if ($existing->current_stock > 0) {
                            return redirect()->back()->with('error', "Return or adjust remaining minibar stock before removing this product from the room.");
                        }
                        $existing->delete();
                    }
                }
            }
        }

        return redirect()->back()->with('success', "Minibar configuration for Room {$room->room_number} updated successfully.");
    }

    /**
     * List Minibar Inspections & Record new checks.
     */
    public function inspections()
    {
        $user = auth()->user();
        $business = $user->business;

        if (!$this->minibarService->isMinibarEnabled($business)) {
            return redirect()->route('tenant.hotel-settings.index')->with('info', 'Minibar module is currently disabled.');
        }

        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()?->id;

        $checks = MinibarCheck::with(['room', 'inspector', 'checkIn.guest', 'folio', 'items.minibarProduct.product'])
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->latest('checked_at')
            ->paginate(20);

        $minibarRooms = Room::with(['minibarStocks' => function ($q) {
            $q->whereHas('minibarProduct', function ($mpq) {
                $mpq->where('is_active', true);
            })->with('minibarProduct.product');
        }])
        ->where('business_id', $business->id)
        ->where('branch_id', $branchId)
        ->where('has_minibar', true)
        ->get();

        return view('tenant.minibar.inspections', compact('checks', 'minibarRooms'));
    }

    /**
     * Store and process a Minibar Inspection Check.
     * Respects auto-charge and staff-confirmation global settings.
     */
    public function storeCheck(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'check_type' => 'required|in:daily_check,checkout_check,restock_check',
            'items' => 'required|array',
        ]);

        $room = Room::findOrFail($request->room_id);
        if ((int)$room->business_id !== (int)$user->business_id) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business ?? Business::find($user->business_id);
        $settings = $this->minibarService->getMinibarSettings($business);
        $requireStaffConfirm = $settings['minibar_require_staff_confirmation'] ?? true;
        $autoCharge = $settings['minibar_auto_charge_consumption'] ?? true;

        try {
            $check = $this->minibarService->createMinibarCheck($room, $request->items, $user->id, $request->check_type);

            if (!$requireStaffConfirm && $autoCharge) {
                $this->minibarService->confirmAndChargeMinibarCheck($check, $user->id);
                $msg = "Minibar Inspection for Room {$room->room_number} processed. Consumption of " . number_format($check->total_consumption_amount, 2) . " charged to Guest Folio.";
            } elseif ($requireStaffConfirm) {
                $msg = "Minibar Inspection for Room {$room->room_number} recorded with status PENDING STAFF CONFIRMATION.";
            } else {
                $msg = "Minibar Inspection for Room {$room->room_number} recorded & confirmed.";
            }

            return redirect()->back()->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Staff/Manager confirms pending minibar inspection check & charges consumption to Guest Folio.
     */
    public function confirmCheck(MinibarCheck $inspection)
    {
        $user = auth()->user();
        if ($inspection->business_id !== $user->business_id) {
            abort(403, 'Unauthorized access.');
        }

        try {
            $this->minibarService->confirmAndChargeMinibarCheck($inspection, $user->id);
            return redirect()->back()->with('success', "Minibar Inspection #{$inspection->id} for Room {$inspection->room?->room_number} confirmed and charged to Guest Folio successfully.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Void / Reverse a Minibar Inspection Check.
     */
    public function voidCheck(Request $request, MinibarCheck $inspection)
    {
        $user = auth()->user();
        if ((int)$inspection->business_id !== (int)$user->business_id) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'reason' => 'required|string|max:255',
            'void_type' => 'nullable|string|in:billing,inspection_error',
        ]);

        $voidType = $request->input('void_type', 'billing');

        try {
            $this->minibarService->voidMinibarCheck($inspection, $request->reason, $user->id, $voidType);
            $message = ($voidType === 'inspection_error')
                ? "Minibar Inspection #{$inspection->id} reversed (billing voided & room stock restored)."
                : "Minibar Inspection #{$inspection->id} billing charge voided successfully (room stock preserved).";

            return redirect()->back()->with('success', $message);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Transfer/Restock store inventory into a Room Minibar.
     */
    public function transferStock(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'minibar_product_id' => 'required|exists:minibar_products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $room = Room::findOrFail($request->room_id);
        if ($room->business_id !== $user->business->id) {
            abort(403, 'Unauthorized access.');
        }

        try {
            $stock = $this->minibarService->transferStockToRoomMinibar($room, (int)$request->minibar_product_id, (int)$request->quantity, $user->id);
            return redirect()->back()->with('success', "Transferred {$request->quantity} units to Room {$room->room_number} Minibar successfully.");
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Return minibar stock from Room back to central store.
     */
    public function returnStock(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'minibar_product_id' => 'required|exists:minibar_products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $room = Room::findOrFail($request->room_id);
        if ($room->business_id !== $user->business->id) {
            abort(403, 'Unauthorized access.');
        }

        try {
            $stock = $this->minibarService->returnStockFromRoomMinibar($room, (int)$request->minibar_product_id, (int)$request->quantity, $user->id);
            return redirect()->back()->with('success', "Returned {$request->quantity} units from Room {$room->room_number} to central store successfully.");
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Controlled inventory adjustment for room minibar stock.
     */
    public function adjustStock(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'minibar_product_id' => 'required|exists:minibar_products,id',
            'new_quantity' => 'required|integer|min:0',
            'reason' => 'required|string|max:255',
        ]);

        $room = Room::findOrFail($request->room_id);
        if ($room->business_id !== $user->business->id) {
            abort(403, 'Unauthorized access.');
        }

        try {
            $stock = $this->minibarService->adjustRoomMinibarStock($room, (int)$request->minibar_product_id, (int)$request->new_quantity, $request->reason, $user->id);
            return redirect()->back()->with('success', "Stock adjustment for Room {$room->room_number} recorded successfully.");
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Delete a single Minibar Inspection Check.
     */
    public function destroyInspection(MinibarCheck $inspection)
    {
        $user = auth()->user();
        if ((int)$inspection->business_id !== (int)$user->business_id) {
            abort(403, 'Unauthorized access.');
        }

        try {
            $this->minibarService->deleteInspection($inspection, $user->business_id);
            return redirect()->route('tenant.minibar.inspections')->with('success', 'Minibar inspection deleted successfully.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Delete multiple Minibar Inspection Checks safely.
     */
    public function bulkDestroyInspections(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'inspection_ids' => 'required|array',
            'inspection_ids.*' => 'integer|exists:minibar_checks,id',
        ]);

        $businessId = $user->business_id;
        $inspectionIds = $request->inspection_ids;

        try {
            $result = $this->minibarService->bulkDeleteInspections($inspectionIds, $businessId);

            $deletedCount = $result['deleted_count'];
            $preservedCount = $result['preserved_count'];

            if ($deletedCount > 0 && $preservedCount > 0) {
                $msg = "{$deletedCount} draft inspection(s) deleted. {$preservedCount} inspection(s) were preserved because they contain financial or stock history.";
                return redirect()->route('tenant.minibar.inspections')->with('info', $msg);
            } elseif ($deletedCount > 0) {
                return redirect()->route('tenant.minibar.inspections')->with('success', "{$deletedCount} minibar inspection(s) deleted successfully.");
            } else {
                return redirect()->route('tenant.minibar.inspections')->with('error', "All {$preservedCount} selected inspection(s) were preserved because they contain financial or stock history. Void them instead.");
            }
        } catch (\Throwable $e) {
            return redirect()
                ->back()
                ->with('error', 'Error during bulk deletion of minibar inspections: ' . $e->getMessage());
        }
    }
}
