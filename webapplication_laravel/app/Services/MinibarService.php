<?php

namespace App\Services;

use App\Models\Business;
use App\Models\CheckIn;
use App\Models\GuestFolio;
use App\Models\GuestFolioItem;
use App\Models\MinibarCheck;
use App\Models\MinibarCheckItem;
use App\Models\MinibarProduct;
use App\Models\Product;
use App\Models\Room;
use App\Models\RoomMinibarStock;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use DomainException;
use InvalidArgumentException;

class MinibarService
{
    /**
     * Check if the Minibar module is globally enabled for the given Business.
     */
    public function isMinibarEnabled(?Business $business = null): bool
    {
        $biz = $business ?? auth()->user()?->business;
        if (!$biz) {
            return false;
        }

        $row = DB::table('settings')->where('business_id', $biz->id)->first();
        return $row ? (bool)$row->hotel_minibar_enabled : false;
    }

    /**
     * Get all minibar configuration settings.
     */
    public function getMinibarSettings(?Business $business = null): array
    {
        $biz = $business ?? auth()->user()?->business;
        $defaults = [
            'hotel_minibar_enabled' => false,
            'minibar_auto_charge_consumption' => true,
            'minibar_allow_food' => true,
            'minibar_allow_beverage' => true,
            'minibar_allow_other' => false,
            'minibar_use_pos_price' => false,
            'minibar_allow_price_override' => true,
            'minibar_require_staff_confirmation' => true,
            'minibar_default_restock_method' => 'par_level',
        ];

        if (!$biz) {
            return $defaults;
        }

        $row = DB::table('settings')->where('business_id', $biz->id)->first();
        if (!$row) {
            return $defaults;
        }

        return [
            'hotel_minibar_enabled' => (bool)($row->hotel_minibar_enabled ?? false),
            'minibar_auto_charge_consumption' => (bool)($row->minibar_auto_charge_consumption ?? true),
            'minibar_allow_food' => (bool)($row->minibar_allow_food ?? true),
            'minibar_allow_beverage' => (bool)($row->minibar_allow_beverage ?? true),
            'minibar_allow_other' => (bool)($row->minibar_allow_other ?? false),
            'minibar_use_pos_price' => (bool)($row->minibar_use_pos_price ?? false),
            'minibar_allow_price_override' => (bool)($row->minibar_allow_price_override ?? true),
            'minibar_require_staff_confirmation' => (bool)($row->minibar_require_staff_confirmation ?? true),
            'minibar_default_restock_method' => $row->minibar_default_restock_method ?? 'par_level',
        ];
    }

    /**
     * Update minibar configuration settings.
     */
    public function updateMinibarSettings(Business $business, array $settings): void
    {
        DB::table('settings')->updateOrInsert(
            ['business_id' => $business->id],
            array_merge($settings, ['updated_at' => now()])
        );
    }

    /**
     * Map or create a POS product and register as Minibar item.
     */
    public function saveMinibarProduct(Business $business, array $data): MinibarProduct
    {
        $branchId = $data['branch_id'] ?? session('branch_id') ?? $business->branches()->first()->id;

        $productId = $data['product_id'] ?? null;

        // If new product name is provided instead of selecting an existing product_id
        if (!$productId && !empty($data['name'])) {
            $code = 'MINI-' . strtoupper(\Illuminate\Support\Str::random(6));
            $sellingPrice = (float)($data['price_override'] ?? $data['selling_price'] ?? 0);

            $product = Product::create([
                'business_id' => $business->id,
                'branch_id' => $branchId,
                'name' => $data['name'],
                'code' => $code,
                'selling_price' => $sellingPrice,
                'price' => (float)($data['buying_price'] ?? 0),
            ]);

            $productId = $product->id;
        }

        if (!$productId) {
            throw new InvalidArgumentException("Tafadhali chagua product iliyopo au andika jina la product mpya.");
        }

        $itemType = $data['item_type'] ?? MinibarProduct::TYPE_BEVERAGE;
        $settings = $this->getMinibarSettings($business);

        if ($itemType === MinibarProduct::TYPE_FOOD && !($settings['minibar_allow_food'] ?? true)) {
            throw new DomainException("Food items are currently disabled in Minibar Global Settings.");
        }
        if ($itemType === MinibarProduct::TYPE_BEVERAGE && !($settings['minibar_allow_beverage'] ?? true)) {
            throw new DomainException("Beverage items are currently disabled in Minibar Global Settings.");
        }
        if ($itemType === MinibarProduct::TYPE_OTHER && !($settings['minibar_allow_other'] ?? false)) {
            throw new DomainException("Other items are currently disabled in Minibar Global Settings.");
        }

        return MinibarProduct::updateOrCreate(
            [
                'business_id' => $business->id,
                'branch_id' => $branchId,
                'product_id' => $productId,
            ],
            [
                'item_type' => $itemType,
                'price_override' => isset($data['price_override']) && $data['price_override'] !== '' ? (float)$data['price_override'] : null,
                'par_level_default' => (int)($data['par_level_default'] ?? 0),
                'reorder_level' => (int)($data['reorder_level'] ?? 0),
                'is_active' => filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN),
            ]
        );
    }

    /**
     * Enable minibar and initialize minibar stock for a Room.
     */
    public function initializeRoomMinibar(Room $room, array $items): void
    {
        $room->update(['has_minibar' => true]);

        foreach ($items as $item) {
            RoomMinibarStock::updateOrCreate(
                [
                    'room_id' => $room->id,
                    'minibar_product_id' => $item['minibar_product_id'],
                ],
                [
                    'business_id' => $room->business_id,
                    'branch_id' => $room->branch_id,
                    'current_stock' => (int)($item['current_stock'] ?? 0),
                    'par_level' => (int)($item['par_level'] ?? 0),
                    'last_restocked_at' => now(),
                ]
            );
        }
    }

    /**
     * Record a Minibar Inspection Check for a Room.
     */
    public function createMinibarCheck(Room $room, array $itemsData, ?int $inspectorId = null, string $checkType = MinibarCheck::TYPE_DAILY_CHECK): MinibarCheck
    {
        if (!$this->isMinibarEnabled($room->business)) {
            throw new DomainException("Minibar module is currently disabled for this business.");
        }

        if (!$room->has_minibar) {
            throw new DomainException("Room {$room->room_number} does not have a Minibar configured.");
        }

        // Find active check-in for the room if occupied
        $activeCheckIn = CheckIn::where('room_id', $room->id)->where('status', 'checked_in')->first();
        $activeFolio = $activeCheckIn ? GuestFolio::where('check_in_id', $activeCheckIn->id)->where('status', GuestFolio::STATUS_OPEN)->first() : null;

        return DB::transaction(function () use ($room, $itemsData, $inspectorId, $checkType, $activeCheckIn, $activeFolio) {
            $check = MinibarCheck::create([
                'business_id' => $room->business_id,
                'branch_id' => $room->branch_id,
                'room_id' => $room->id,
                'check_in_id' => $activeCheckIn?->id,
                'guest_folio_id' => $activeFolio?->id,
                'checked_by' => $inspectorId ?? auth()->id(),
                'check_type' => $checkType,
                'status' => MinibarCheck::STATUS_PENDING,
                'total_consumption_amount' => 0.00,
                'checked_at' => now(),
            ]);

            $totalAmount = 0.00;

            foreach ($itemsData as $itemData) {
                $minibarProd = MinibarProduct::with('product')->findOrFail($itemData['minibar_product_id']);
                $initialStock = (int)($itemData['initial_stock'] ?? 0);
                $remainingStock = (int)($itemData['remaining_stock'] ?? $initialStock);
                $consumedQty = max(0, $initialStock - $remainingStock);
                $restockedQty = (int)($itemData['restocked_qty'] ?? 0);

                $unitPrice = $minibarProd->effective_price;
                $lineTotal = round($consumedQty * $unitPrice, 2);

                MinibarCheckItem::create([
                    'minibar_check_id' => $check->id,
                    'minibar_product_id' => $minibarProd->id,
                    'initial_stock' => $initialStock,
                    'consumed_qty' => $consumedQty,
                    'restocked_qty' => $restockedQty,
                    'unit_price' => $unitPrice,
                    'total_amount' => $lineTotal,
                    'notes' => $itemData['notes'] ?? null,
                ]);

                $totalAmount += $lineTotal;
            }

            $check->update(['total_consumption_amount' => round($totalAmount, 2)]);

            return $check->load(['items.minibarProduct.product', 'room', 'checkIn', 'folio']);
        });
    }

    /**
     * Confirm minibar check, post charges to active Guest Folio, and update POS/room stock.
     */
    public function confirmAndChargeMinibarCheck(MinibarCheck $check, ?int $confirmedBy = null): MinibarCheck
    {
        return DB::transaction(function () use ($check, $confirmedBy) {
            $lockedCheck = MinibarCheck::where('id', $check->id)->lockForUpdate()->firstOrFail();

            if ($lockedCheck->status === MinibarCheck::STATUS_CHARGED) {
                return $lockedCheck;
            }

            if ($lockedCheck->status === MinibarCheck::STATUS_CANCELLED) {
                throw new DomainException("Cannot process a cancelled Minibar Inspection Check.");
            }

            $lockedCheck->load(['items.minibarProduct.product', 'room', 'checkIn', 'folio']);

            // 1. Post to Guest Folio if active stay exists & total consumption > 0
            if ($lockedCheck->total_consumption_amount > 0 && $lockedCheck->check_in_id) {
                $folio = $lockedCheck->folio ?? GuestFolio::where('check_in_id', $lockedCheck->check_in_id)->where('status', GuestFolio::STATUS_OPEN)->first();

                if ($folio && $folio->isOpen()) {
                    $postingService = app(GuestFolioPostingService::class);
                    $postingKey = "MINIBAR:CHECK:{$lockedCheck->id}";

                    $itemSummaries = [];
                    foreach ($lockedCheck->items as $checkItem) {
                        if ($checkItem->consumed_qty > 0) {
                            $prodName = $checkItem->minibarProduct->product->name ?? 'Minibar Item';
                            $itemSummaries[] = "{$checkItem->consumed_qty}x {$prodName}";
                        }
                    }

                    $summaryText = implode(', ', $itemSummaries);
                    $description = "Minibar Consumption — Room {$lockedCheck->room->room_number}" . ($summaryText ? " ({$summaryText})" : "");

                    $postingService->postCharge($folio, [
                        'category' => GuestFolioItem::CATEGORY_MINIBAR,
                        'description' => $description,
                        'quantity' => 1,
                        'unit_price' => (float)$lockedCheck->total_consumption_amount,
                        'total_amount' => (float)$lockedCheck->total_consumption_amount,
                        'room_id' => $lockedCheck->room_id,
                        'source_type' => MinibarCheck::class,
                        'source_id' => $lockedCheck->id,
                        'posting_key' => $postingKey,
                    ], $confirmedBy);
                }
            }

            // 2. Update Room Minibar Physical Stock & Deduct POS Stock
            foreach ($lockedCheck->items as $checkItem) {
                $roomStock = RoomMinibarStock::where('room_id', $lockedCheck->room_id)
                    ->where('minibar_product_id', $checkItem->minibar_product_id)
                    ->first();

                if ($roomStock) {
                    $newStock = max(0, $checkItem->initial_stock - $checkItem->consumed_qty) + $checkItem->restocked_qty;
                    $roomStock->update([
                        'current_stock' => $newStock,
                        'last_checked_at' => now(),
                        'last_restocked_at' => $checkItem->restocked_qty > 0 ? now() : $roomStock->last_restocked_at,
                    ]);
                }

                // Create StockMovement for POS inventory reduction if consumed > 0
                if ($checkItem->consumed_qty > 0 && class_exists(StockMovement::class)) {
                    try {
                        $prodId = $checkItem->minibarProduct->product_id;
                        $beforeQty = (float) (DB::table('product_stocks')->where('product_id', $prodId)->value('quantity') ?? 0);
                        $afterQty = max(0, $beforeQty - $checkItem->consumed_qty);

                        StockMovement::create([
                            'business_id' => $lockedCheck->business_id,
                            'branch_id' => $lockedCheck->branch_id,
                            'product_id' => $prodId,
                            'type' => 'out',
                            'quantity' => $checkItem->consumed_qty,
                            'before_quantity' => $beforeQty,
                            'after_quantity' => $afterQty,
                            'note' => "Minibar Consumption — Room {$lockedCheck->room->room_number}",
                            'reference_type' => MinibarCheck::class,
                            'reference_id' => $lockedCheck->id,
                            'created_by' => $confirmedBy ?? auth()->id(),
                        ]);

                        // Update main product_stocks if table exists
                        if (Schema::hasTable('product_stocks')) {
                            DB::table('product_stocks')->where('product_id', $prodId)->update(['quantity' => $afterQty, 'updated_at' => now()]);
                        }
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::info("StockMovement creation note: " . $e->getMessage());
                    }
                }
            }

            $lockedCheck->update(['status' => MinibarCheck::STATUS_CHARGED]);

            return $lockedCheck->fresh();
        });
    }

    /**
     * Void billing charge for a minibar inspection check without altering physical inventory.
     * Use when guest consumed items but hotel waives or voids the charge.
     */
    public function voidBilling(MinibarCheck $check, string $reason, ?int $voidedByUserId = null): MinibarCheck
    {
        return DB::transaction(function () use ($check, $reason, $voidedByUserId) {
            $lockedCheck = MinibarCheck::where('id', $check->id)->lockForUpdate()->firstOrFail();

            if ($lockedCheck->isVoided()) {
                return $lockedCheck;
            }

            $wasCharged = in_array($lockedCheck->status, [MinibarCheck::STATUS_CHARGED, MinibarCheck::STATUS_CONFIRMED]);

            // Reverse Guest Folio Charge if posted
            if ($wasCharged) {
                $folio = $lockedCheck->folio
                    ?? GuestFolio::find($lockedCheck->guest_folio_id)
                    ?? ($lockedCheck->check_in_id ? GuestFolio::where('check_in_id', $lockedCheck->check_in_id)->first() : null);

                if (!$folio && $lockedCheck->room_id) {
                    $activeCheckIn = CheckIn::where('room_id', $lockedCheck->room_id)->where('status', 'checked_in')->first();
                    $folio = $activeCheckIn?->guestFolio;
                }

                if ($folio) {
                    $postingService = app(GuestFolioPostingService::class);

                    $existingItem = GuestFolioItem::where('guest_folio_id', $folio->id)
                        ->where('source_type', MinibarCheck::class)
                        ->where('source_id', $lockedCheck->id)
                        ->where('status', GuestFolioItem::STATUS_POSTED)
                        ->first();

                    if ($existingItem) {
                        $existingItem->update([
                            'status' => GuestFolioItem::STATUS_VOIDED,
                            'voided_by' => $voidedByUserId,
                            'voided_at' => now(),
                            'void_reason' => $reason,
                        ]);
                        $postingService->recalculateFolio($folio);
                    }
                }
            }

            // Mark check as cancelled / voided with audit metadata
            // DO NOT restore RoomMinibarStock
            // DO NOT create inventory IN stock movement
            $lockedCheck->update([
                'status' => MinibarCheck::STATUS_CANCELLED,
                'voided_at' => now(),
                'voided_by' => $voidedByUserId,
                'void_reason' => $reason,
            ]);

            return $lockedCheck->fresh();
        });
    }

    /**
     * Reverse a minibar inspection due to staff miscount / inspection error.
     * Reverses guest billing AND restores room minibar stock with StockMovement log.
     */
    public function reverseInspectionError(MinibarCheck $check, string $reason, ?int $voidedByUserId = null): MinibarCheck
    {
        return DB::transaction(function () use ($check, $reason, $voidedByUserId) {
            $lockedCheck = MinibarCheck::where('id', $check->id)->lockForUpdate()->firstOrFail();

            if ($lockedCheck->isVoided()) {
                return $lockedCheck;
            }

            $wasCharged = in_array($lockedCheck->status, [MinibarCheck::STATUS_CHARGED, MinibarCheck::STATUS_CONFIRMED]);

            // 1. Reverse Guest Folio Charge if posted
            if ($wasCharged) {
                $folio = $lockedCheck->folio
                    ?? GuestFolio::find($lockedCheck->guest_folio_id)
                    ?? ($lockedCheck->check_in_id ? GuestFolio::where('check_in_id', $lockedCheck->check_in_id)->first() : null);

                if (!$folio && $lockedCheck->room_id) {
                    $activeCheckIn = CheckIn::where('room_id', $lockedCheck->room_id)->where('status', 'checked_in')->first();
                    $folio = $activeCheckIn?->guestFolio;
                }

                if ($folio) {
                    $postingService = app(GuestFolioPostingService::class);

                    $existingItem = GuestFolioItem::where('guest_folio_id', $folio->id)
                        ->where('source_type', MinibarCheck::class)
                        ->where('source_id', $lockedCheck->id)
                        ->where('status', GuestFolioItem::STATUS_POSTED)
                        ->first();

                    if ($existingItem) {
                        $existingItem->update([
                            'status' => GuestFolioItem::STATUS_VOIDED,
                            'voided_by' => $voidedByUserId,
                            'voided_at' => now(),
                            'void_reason' => $reason,
                        ]);
                        $postingService->recalculateFolio($folio);
                    }
                }
            }

            // 2. Restore Room Minibar Physical Stock & Store Stock for consumed items
            foreach ($lockedCheck->items as $checkItem) {
                if ($checkItem->consumed_qty > 0) {
                    $roomStock = RoomMinibarStock::where('room_id', $lockedCheck->room_id)
                        ->where('minibar_product_id', $checkItem->minibar_product_id)
                        ->first();

                    if ($roomStock) {
                        $roomStock->increment('current_stock', $checkItem->consumed_qty);
                    }

                    $prodId = $checkItem->minibarProduct?->product_id;
                    if ($prodId) {
                        $storeStockRow = DB::table('product_stocks')
                            ->where('product_id', $prodId)
                            ->where('business_id', $lockedCheck->business_id)
                            ->lockForUpdate()
                            ->first();

                        $beforeQty = (float)($storeStockRow?->quantity ?? 0);
                        $afterQty = $beforeQty + $checkItem->consumed_qty;

                        if (Schema::hasTable('product_stocks') && $storeStockRow) {
                            DB::table('product_stocks')
                                ->where('id', $storeStockRow->id)
                                ->update(['quantity' => $afterQty, 'updated_at' => now()]);
                        }

                        if (class_exists(StockMovement::class)) {
                            StockMovement::create([
                                'business_id' => $lockedCheck->business_id,
                                'branch_id' => $lockedCheck->branch_id,
                                'product_id' => $prodId,
                                'type' => 'in',
                                'quantity' => $checkItem->consumed_qty,
                                'before_quantity' => $beforeQty,
                                'after_quantity' => $afterQty,
                                'note' => "Minibar Inspection Error Reversal — Room " . ($lockedCheck->room?->room_number ?? 'N/A') . ": {$reason}",
                                'reference_type' => MinibarCheck::class,
                                'reference_id' => $lockedCheck->id,
                                'created_by' => $voidedByUserId,
                            ]);
                        }
                    }
                }
            }

            $lockedCheck->update([
                'status' => MinibarCheck::STATUS_CANCELLED,
                'voided_at' => now(),
                'voided_by' => $voidedByUserId,
                'void_reason' => $reason,
            ]);

            return $lockedCheck->fresh();
        });
    }

    /**
     * Void / Reverse a Minibar Inspection Check based on voidType.
     * - 'billing': Voids folio charge without restoring room inventory.
     * - 'inspection_error': Voids folio charge AND restores room stock.
     */
    public function voidMinibarCheck(MinibarCheck $check, string $reason, ?int $voidedByUserId = null, string $voidType = 'billing'): MinibarCheck
    {
        if ($voidType === 'inspection_error') {
            return $this->reverseInspectionError($check, $reason, $voidedByUserId);
        }

        return $this->voidBilling($check, $reason, $voidedByUserId);
    }

    /**
     * Check if a Minibar Inspection can be hard-deleted safely.
     */
    public function canDeleteInspection(MinibarCheck $check): array
    {
        if (!in_array($check->status, [MinibarCheck::STATUS_PENDING, 'draft'])) {
            return [
                'can_delete' => false,
                'reason' => "This inspection has status '{$check->status}' and cannot be deleted. Void the inspection instead."
            ];
        }

        $hasFolioItems = GuestFolioItem::where('source_type', MinibarCheck::class)
            ->where('source_id', $check->id)
            ->exists();

        if ($hasFolioItems) {
            return [
                'can_delete' => false,
                'reason' => "This inspection has financial guest folio records and cannot be deleted. Void the inspection instead."
            ];
        }

        if (class_exists(StockMovement::class)) {
            $hasStockMovements = StockMovement::where('reference_type', MinibarCheck::class)
                ->where('reference_id', $check->id)
                ->exists();

            if ($hasStockMovements) {
                return [
                    'can_delete' => false,
                    'reason' => "This inspection has associated stock movement audit records and cannot be deleted. Void the inspection instead."
                ];
            }
        }

        return ['can_delete' => true, 'reason' => 'Safe to delete'];
    }

    /**
     * Delete a single Minibar Inspection Check safely.
     */
    public function deleteInspection(MinibarCheck $check, int $businessId): bool
    {
        if ((int)$check->business_id !== (int)$businessId) {
            throw new DomainException("Unauthorized access to minibar inspection.");
        }

        $guard = $this->canDeleteInspection($check);
        if (!$guard['can_delete']) {
            throw new DomainException($guard['reason']);
        }

        return DB::transaction(function () use ($check) {
            $check->items()->delete();
            return (bool)$check->delete();
        });
    }

    /**
     * Bulk delete Minibar Inspection Checks with protection for audit-recorded inspections.
     */
    public function bulkDeleteInspections(array $inspectionIds, int $businessId): array
    {
        $checks = MinibarCheck::whereIn('id', $inspectionIds)
            ->where('business_id', $businessId)
            ->get();

        $deletedCount = 0;
        $preservedCount = 0;

        DB::transaction(function () use ($checks, &$deletedCount, &$preservedCount) {
            foreach ($checks as $check) {
                $guard = $this->canDeleteInspection($check);
                if ($guard['can_delete']) {
                    $check->items()->delete();
                    $check->delete();
                    $deletedCount++;
                } else {
                    $preservedCount++;
                }
            }
        });

        return [
            'deleted_count' => $deletedCount,
            'preserved_count' => $preservedCount,
        ];
    }

    /**
     * Transfer/Restock inventory from main store stock into a Room Minibar.
     * Enforces non-negative store stock, room minibar enabled check, DB transaction, and StockMovement audit.
     */
    public function transferStockToRoomMinibar(Room $room, int $minibarProductId, int $quantity, ?int $createdBy = null): RoomMinibarStock
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException("Restock quantity must be greater than zero.");
        }

        if (!$room->has_minibar) {
            throw new DomainException("Minibar is not enabled for Room {$room->room_number}. Please configure Room Minibar first.");
        }

        $minibarProd = MinibarProduct::with('product')
            ->where('business_id', $room->business_id)
            ->findOrFail($minibarProductId);

        if (!$minibarProd->is_active) {
            throw new DomainException("Product '{$minibarProd->product?->name}' is currently inactive in the Minibar Catalog.");
        }

        return DB::transaction(function () use ($room, $minibarProd, $quantity, $createdBy) {
            $prodId = $minibarProd->product_id;

            // Lock and verify central store stock
            $storeStockRow = DB::table('product_stocks')
                ->where('product_id', $prodId)
                ->where('business_id', $room->business_id)
                ->lockForUpdate()
                ->first();

            $availableQty = (float)($storeStockRow?->quantity ?? 0);

            if ($quantity > $availableQty) {
                $prodName = $minibarProd->product?->name ?? 'POS Product';
                throw new DomainException("Insufficient store stock available for '{$prodName}'. Requested: {$quantity}, Available in Store: {$availableQty}.");
            }

            $stock = RoomMinibarStock::firstOrCreate(
                [
                    'room_id' => $room->id,
                    'minibar_product_id' => $minibarProd->id,
                ],
                [
                    'business_id' => $room->business_id,
                    'branch_id' => $room->branch_id,
                    'current_stock' => 0,
                    'par_level' => $minibarProd->par_level_default,
                    'reorder_level' => $minibarProd->reorder_level ?? 1,
                ]
            );

            $stock->increment('current_stock', $quantity, ['last_restocked_at' => now()]);

            $beforeQty = $availableQty;
            $afterQty = $beforeQty - $quantity;

            // Deduct POS store stock
            if (Schema::hasTable('product_stocks') && $storeStockRow) {
                DB::table('product_stocks')
                    ->where('id', $storeStockRow->id)
                    ->update(['quantity' => $afterQty, 'updated_at' => now()]);
            }

            // Create StockMovement audit record
            if (class_exists(StockMovement::class)) {
                StockMovement::create([
                    'business_id' => $room->business_id,
                    'branch_id' => $room->branch_id,
                    'product_id' => $prodId,
                    'type' => 'out',
                    'quantity' => $quantity,
                    'before_quantity' => $beforeQty,
                    'after_quantity' => $afterQty,
                    'note' => "Store Stock Transfer to Room {$room->room_number} Minibar",
                    'reference_type' => RoomMinibarStock::class,
                    'reference_id' => $stock->id,
                    'created_by' => $createdBy ?? auth()->id(),
                ]);
            }

            return $stock->fresh();
        });
    }

    /**
     * Return minibar inventory from a Room back into the main store stock.
     */
    public function returnStockFromRoomMinibar(Room $room, int $minibarProductId, int $quantity, ?int $createdBy = null): RoomMinibarStock
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException("Return quantity must be greater than zero.");
        }

        if (!$room->has_minibar) {
            throw new DomainException("Minibar is not enabled for Room {$room->room_number}.");
        }

        $minibarProd = MinibarProduct::with('product')
            ->where('business_id', $room->business_id)
            ->findOrFail($minibarProductId);

        return DB::transaction(function () use ($room, $minibarProd, $quantity, $createdBy) {
            $stock = RoomMinibarStock::where('room_id', $room->id)
                ->where('minibar_product_id', $minibarProd->id)
                ->lockForUpdate()
                ->first();

            if (!$stock || $stock->current_stock < $quantity) {
                $currentInRoom = $stock ? $stock->current_stock : 0;
                throw new DomainException("Cannot return {$quantity} units. Room {$room->room_number} currently has only {$currentInRoom} units of '{$minibarProd->product?->name}'.");
            }

            $stock->decrement('current_stock', $quantity);

            $prodId = $minibarProd->product_id;
            $storeStockRow = DB::table('product_stocks')
                ->where('product_id', $prodId)
                ->where('business_id', $room->business_id)
                ->lockForUpdate()
                ->first();

            $beforeQty = (float)($storeStockRow?->quantity ?? 0);
            $afterQty = $beforeQty + $quantity;

            if (Schema::hasTable('product_stocks') && $storeStockRow) {
                DB::table('product_stocks')
                    ->where('id', $storeStockRow->id)
                    ->update(['quantity' => $afterQty, 'updated_at' => now()]);
            }

            if (class_exists(StockMovement::class)) {
                StockMovement::create([
                    'business_id' => $room->business_id,
                    'branch_id' => $room->branch_id,
                    'product_id' => $prodId,
                    'type' => 'in',
                    'quantity' => $quantity,
                    'before_quantity' => $beforeQty,
                    'after_quantity' => $afterQty,
                    'note' => "Return Minibar Stock from Room {$room->room_number} to Central Store",
                    'reference_type' => RoomMinibarStock::class,
                    'reference_id' => $stock->id,
                    'created_by' => $createdBy ?? auth()->id(),
                ]);
            }

            return $stock->fresh();
        });
    }

    /**
     * Controlled inventory adjustment for room minibar stock (damage, breakage, counting error).
     */
    public function adjustRoomMinibarStock(Room $room, int $minibarProductId, int $newQuantity, string $reason, ?int $createdBy = null): RoomMinibarStock
    {
        if ($newQuantity < 0) {
            throw new InvalidArgumentException("Adjusted stock quantity cannot be negative.");
        }

        $minibarProd = MinibarProduct::with('product')
            ->where('business_id', $room->business_id)
            ->findOrFail($minibarProductId);

        return DB::transaction(function () use ($room, $minibarProd, $newQuantity, $reason, $createdBy) {
            $stock = RoomMinibarStock::where('room_id', $room->id)
                ->where('minibar_product_id', $minibarProd->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldStock = $stock->current_stock;
            $diff = $newQuantity - $oldStock;

            $stock->update(['current_stock' => $newQuantity]);

            if (class_exists(StockMovement::class) && $diff !== 0) {
                StockMovement::create([
                    'business_id' => $room->business_id,
                    'branch_id' => $room->branch_id,
                    'product_id' => $minibarProd->product_id,
                    'type' => $diff > 0 ? 'in' : 'out',
                    'quantity' => abs($diff),
                    'before_quantity' => $oldStock,
                    'after_quantity' => $newQuantity,
                    'note' => "Minibar Adjustment for Room {$room->room_number}: {$reason}",
                    'reference_type' => RoomMinibarStock::class,
                    'reference_id' => $stock->id,
                    'created_by' => $createdBy ?? auth()->id(),
                ]);
            }

            return $stock->fresh();
        });
    }
}
