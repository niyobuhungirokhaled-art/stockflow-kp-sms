<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BranchToolTransfer;
use App\Models\BranchTool;
use App\Models\BranchToolStockMovement;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class BranchToolTransferController extends Controller
{
    /**
     * Display a listing of transfers.
     */
    public function index(Request $request): JsonResponse
    {
        Log::info('📋 ASSET TRANSFERS: Listing transfers', [
            'user_id' => auth()->id(),
            'business_id' => auth()->user()->business_id,
        ]);

        try {
            $business = auth()->user()->business;
            $query = BranchToolTransfer::where('business_id', $business->id)
                ->with(['branchTool', 'fromBranch', 'toBranch', 'requestedBy', 'actionedBy']);

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('from_branch_id')) {
                $query->where('from_branch_id', $request->from_branch_id);
            }

            if ($request->filled('to_branch_id')) {
                $query->where('to_branch_id', $request->to_branch_id);
            }

            $transfers = $query->latest()->paginate($request->get('per_page', 15));

            return response()->json([
                'message' => 'Transfers retrieved successfully',
                'data' => $transfers
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ ASSET TRANSFERS: Error listing transfers', [
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'message' => 'Error retrieving asset transfers',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created transfer request in storage.
     */
    public function store(Request $request): JsonResponse
    {
        Log::info('📋 ASSET TRANSFER: Creating request', [
            'user_id' => auth()->id(),
            'business_id' => auth()->user()->business_id,
        ]);

        $business = auth()->user()->business;

        $validator = Validator::make($request->all(), [
            'branch_tool_id' => [
                'required',
                Rule::exists('branch_tools', 'id')->where(function ($query) use ($business) {
                    $query->where('business_id', $business->id);
                }),
            ],
            'from_branch_id' => [
                'required',
                Rule::exists('branches', 'id')->where(function ($query) use ($business) {
                    $query->where('business_id', $business->id);
                }),
            ],
            'to_branch_id' => [
                'required',
                Rule::exists('branches', 'id')->where(function ($query) use ($business) {
                    $query->where('business_id', $business->id);
                }),
                'different:from_branch_id'
            ],
            'quantity' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $tool = BranchTool::findOrFail($request->branch_tool_id);

            // Validate that the tool is actually at the from_branch
            if ($tool->branch_id != $request->from_branch_id) {
                return response()->json([
                    'message' => 'The selected tool does not belong to the source branch.',
                ], 422);
            }

            // Stock validation
            if ($tool->type === 'consumable') {
                if ($tool->stock_quantity < $request->quantity) {
                    return response()->json([
                        'message' => "Insufficient stock. Available: {$tool->stock_quantity}",
                    ], 422);
                }
            } else {
                // Non-consumables are unique items
                if ($request->quantity != 1.00) {
                    return response()->json([
                        'message' => 'Non-consumable items can only be transferred with a quantity of 1.',
                    ], 422);
                }
                if ($tool->stock_quantity < 1) {
                    return response()->json([
                        'message' => 'The non-consumable item is not available in stock at the source branch.',
                    ], 422);
                }
            }

            $transfer = BranchToolTransfer::create([
                'business_id' => $business->id,
                'branch_tool_id' => $request->branch_tool_id,
                'from_branch_id' => $request->from_branch_id,
                'to_branch_id' => $request->to_branch_id,
                'quantity' => $request->quantity,
                'status' => 'pending',
                'requested_by' => auth()->id(),
                'notes' => $request->notes,
            ]);

            Log::info('✅ ASSET TRANSFER: Request created successfully', [
                'transfer_id' => $transfer->id,
            ]);

            return response()->json([
                'message' => 'Asset transfer request submitted successfully.',
                'data' => $transfer->load(['branchTool', 'fromBranch', 'toBranch', 'requestedBy']),
            ], 201);
        } catch (\Exception $e) {
            Log::error('❌ ASSET TRANSFER: Error creating request', [
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'message' => 'Could not create transfer request.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show a specific transfer details.
     */
    public function show($id): JsonResponse
    {
        try {
            $business = auth()->user()->business;
            $transfer = BranchToolTransfer::where('business_id', $business->id)
                ->with(['branchTool', 'fromBranch', 'toBranch', 'requestedBy', 'actionedBy'])
                ->findOrFail($id);

            return response()->json([
                'message' => 'Transfer retrieved successfully',
                'data' => $transfer
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Transfer not found',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Update the transfer status (Approve / Reject).
     */
    public function updateStatus(Request $request, $id): JsonResponse
    {
        Log::info('📋 ASSET TRANSFER: Updating status', [
            'transfer_id' => $id,
            'user_id' => auth()->id(),
        ]);

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:approved,rejected',
            'rejection_reason' => 'required_if:status,rejected|nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $business = auth()->user()->business;

            return DB::transaction(function () use ($id, $request, $business) {
                $transfer = BranchToolTransfer::where('business_id', $business->id)
                    ->where('status', 'pending')
                    ->lockForUpdate()
                    ->findOrFail($id);

                $tool = BranchTool::lockForUpdate()->findOrFail($transfer->branch_tool_id);

                if ($request->status === 'rejected') {
                    $transfer->update([
                        'status' => 'rejected',
                        'actioned_by' => auth()->id(),
                        'rejection_reason' => $request->rejection_reason,
                    ]);

                    return response()->json([
                        'message' => 'Transfer request rejected.',
                        'data' => $transfer->load(['branchTool', 'fromBranch', 'toBranch', 'requestedBy', 'actionedBy']),
                    ], 200);
                }

                // If approved, process inventory movements
                if ($tool->type === 'consumable') {
                    // Check if stock is still available at source
                    if ($tool->stock_quantity < $transfer->quantity) {
                        return response()->json([
                            'message' => "Insufficient stock at source branch. Available: {$tool->stock_quantity}",
                        ], 400);
                    }

                    $beforeQtySource = $tool->stock_quantity;
                    $tool->stock_quantity -= $transfer->quantity;
                    $tool->save();

                    // Log stock movement for source branch (outflow)
                    BranchToolStockMovement::create([
                        'business_id' => $business->id,
                        'branch_id' => $transfer->from_branch_id,
                        'branch_tool_id' => $tool->id,
                        'type' => 'out',
                        'source' => 'transfer',
                        'quantity' => $transfer->quantity,
                        'before_quantity' => $beforeQtySource,
                        'after_quantity' => $tool->stock_quantity,
                        'note' => "Transferred {$transfer->quantity} to {$transfer->toBranch->name}",
                        'created_by' => auth()->id(),
                    ]);

                    // Add/Find tool at target branch
                    $targetTool = BranchTool::where('business_id', $business->id)
                        ->where('branch_id', $transfer->to_branch_id)
                        ->where('code', $tool->code)
                        ->first();

                    if ($targetTool) {
                        $beforeQtyTarget = $targetTool->stock_quantity;
                        $targetTool->stock_quantity += $transfer->quantity;
                        $targetTool->save();
                    } else {
                        $beforeQtyTarget = 0;
                        // Let's create a new record at the target branch
                        $targetTool = BranchTool::create([
                            'business_id' => $business->id,
                            'branch_id' => $transfer->to_branch_id,
                            'name' => $tool->name,
                            'code' => $tool->code . '-' . $transfer->to_branch_id, // unique code variant
                            'type' => $tool->type,
                            'unit' => $tool->unit,
                            'cost_price' => $tool->cost_price,
                            'stock_quantity' => $transfer->quantity,
                            'condition' => 'good',
                        ]);
                    }

                    // Log stock movement for destination branch (inflow)
                    BranchToolStockMovement::create([
                        'business_id' => $business->id,
                        'branch_id' => $transfer->to_branch_id,
                        'branch_tool_id' => $targetTool->id,
                        'type' => 'in',
                        'source' => 'transfer',
                        'quantity' => $transfer->quantity,
                        'before_quantity' => $beforeQtyTarget,
                        'after_quantity' => $targetTool->stock_quantity,
                        'note' => "Transferred from {$transfer->fromBranch->name}",
                        'created_by' => auth()->id(),
                    ]);

                } else {
                    // Non-consumable: simple move by changing branch_id
                    if ($tool->stock_quantity < 1) {
                        return response()->json([
                            'message' => 'The item is no longer in stock at the source branch.',
                        ], 400);
                    }

                    // Log outflow for source branch
                    BranchToolStockMovement::create([
                        'business_id' => $business->id,
                        'branch_id' => $transfer->from_branch_id,
                        'branch_tool_id' => $tool->id,
                        'type' => 'out',
                        'source' => 'transfer',
                        'quantity' => 1.00,
                        'before_quantity' => 1.00,
                        'after_quantity' => 0.00,
                        'note' => "Moved to {$transfer->toBranch->name}",
                        'created_by' => auth()->id(),
                    ]);

                    // Move the actual tool to the destination branch
                    $tool->branch_id = $transfer->to_branch_id;
                    $tool->save();

                    // Log inflow for destination branch
                    BranchToolStockMovement::create([
                        'business_id' => $business->id,
                        'branch_id' => $transfer->to_branch_id,
                        'branch_tool_id' => $tool->id,
                        'type' => 'in',
                        'source' => 'transfer',
                        'quantity' => 1.00,
                        'before_quantity' => 0.00,
                        'after_quantity' => 1.00,
                        'note' => "Moved from {$transfer->fromBranch->name}",
                        'created_by' => auth()->id(),
                    ]);
                }

                $transfer->update([
                    'status' => 'completed', // transition approved directly to completed transaction
                    'actioned_by' => auth()->id(),
                ]);

                Log::info('✅ ASSET TRANSFER: Request approved and completed successfully', [
                    'transfer_id' => $transfer->id,
                ]);

                return response()->json([
                    'message' => 'Transfer request approved and completed.',
                    'data' => $transfer->load(['branchTool', 'fromBranch', 'toBranch', 'requestedBy', 'actionedBy']),
                ], 200);
            });
        } catch (\Exception $e) {
            Log::error('❌ ASSET TRANSFER: Error approving/rejecting request', [
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'message' => 'Could not process transfer request.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
