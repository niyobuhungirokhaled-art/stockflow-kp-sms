<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BranchTool;
use App\Models\Branch;
use App\Http\Resources\BranchToolResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class BranchToolController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        Log::info('📋 BRANCH TOOLS: Listing tools', [
            'user_id'     => auth()->id(),
            'business_id' => auth()->user()->business_id,
        ]);

        try {
            $business = auth()->user()->business;
            $query = BranchTool::where('business_id', $business->id)->with(['branch', 'serviceRequests.customer', 'stockMovements.creator']);

            // Filtering logic
            if ($request->filled('branch_id')) {
                $query->where('branch_id', $request->branch_id);
            }

            if ($request->filled('type')) {
                $query->where('type', $request->type);
            }

            if ($request->filled('status') && $request->status === 'on_work') {
                $query->where('type', 'non-consumable')
                      ->whereHas('serviceRequests', function($q) {
                          $q->where('status', 'in_progress')
                            ->whereDate('target_date', '<=', now())
                            ->where('service_request_tools.is_returned', false);
                      });
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%");
                });
            }

            // Paginate and return using the Resource
            $tools = $query->latest()->paginate($request->get('per_page', 15));

            return BranchToolResource::collection($tools);
        } catch (\Exception $e) {
            Log::error('❌ BRANCH TOOLS: Error listing tools', [
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'message' => 'Error retrieving branch tools',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        Log::info('📋 BRANCH TOOL: Creating new tool', [
            'user_id'     => auth()->id(),
            'business_id' => auth()->user()->business_id,
        ]);

        $business = auth()->user()->business;

        $validator = Validator::make($request->all(), [
            'branch_id' => [
                'required',
                Rule::exists('branches', 'id')->where(function($query) use ($business) {
                    $query->where('business_id', $business->id);
                }),
            ],
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:255|unique:branch_tools,code',
            'type' => 'required|in:consumable,non-consumable',
            'unit' => 'required|in:pcs,liters,meters,kg,box',
            'cost_price' => 'required|numeric|min:0',
            'stock_quantity' => 'nullable|integer|min:0',
            'condition' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            return DB::transaction(function () use ($validator, $business) {
                $validated = $validator->validated();
                $validated['business_id'] = $business->id;

                if ($validated['type'] === 'consumable') {
                    $validated['stock_quantity'] = $validated['stock_quantity'] ?? 0;
                    $validated['condition'] = 'good';
                } else {
                    $validated['stock_quantity'] = 1;
                    $validated['condition'] = $validated['condition'] ?? 'good';
                }

                $tool = BranchTool::create($validated);

                Log::info('✅ BRANCH TOOL: Created successfully', [
                    'tool_id'   => $tool->id,
                    'tool_name' => $tool->name,
                ]);

                return response()->json([
                    'message' => 'Branch tool registered successfully.',
                    'data' => new BranchToolResource($tool->load(['branch', 'serviceRequests.customer', 'stockMovements.creator'])),
                ], 201);
            });
        } catch (\Exception $e) {
            Log::error('❌ BRANCH TOOL: Error creating tool', [
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'message' => 'Could not create branch tool. Please try again.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id): JsonResponse
    {
        Log::info('📋 BRANCH TOOL: Fetching specific tool', [
            'tool_id' => $id,
            'user_id' => auth()->id(),
        ]);

        try {
            $business = auth()->user()->business;

            $tool = BranchTool::where('business_id', $business->id)
                ->where('id', $id)
                ->with(['branch', 'serviceRequests.customer', 'stockMovements.creator'])
                ->firstOrFail();

            return response()->json([
                'message' => 'Branch tool retrieved successfully',
                'data' => new BranchToolResource($tool),
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ BRANCH TOOL: Tool not found', [
                'tool_id' => $id,
                'error'   => $e->getMessage(),
            ]);
            return response()->json([
                'message' => 'Branch tool not found',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id): JsonResponse
    {
        Log::info('📋 BRANCH TOOL: Updating tool', [
            'tool_id' => $id,
            'user_id' => auth()->id(),
        ]);

        $business = auth()->user()->business;

        try {
            $tool = BranchTool::where('business_id', $business->id)
                ->where('id', $id)
                ->firstOrFail();

            $validator = Validator::make($request->all(), [
                'branch_id' => [
                    'required',
                    Rule::exists('branches', 'id')->where(function($query) use ($business) {
                        $query->where('business_id', $business->id);
                    }),
                ],
                'name' => 'required|string|max:255',
                'code' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('branch_tools', 'code')->ignore($tool->id),
                ],
                'type' => 'required|in:consumable,non-consumable',
                'unit' => 'required|in:pcs,liters,meters,kg,box',
                'cost_price' => 'required|numeric|min:0',
                'stock_quantity' => 'nullable|integer|min:0',
                'condition' => 'nullable|string|max:255',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $validated = $validator->validated();

            if ($validated['type'] === 'consumable') {
                $validated['stock_quantity'] = $validated['stock_quantity'] ?? 0;
                $validated['condition'] = 'good';
            } else {
                $validated['stock_quantity'] = 1;
                $validated['condition'] = $validated['condition'] ?? 'good';
            }

            if ($request->has('stock_movement_note')) {
                $tool->stock_movement_note = $request->input('stock_movement_note');
            }
            if ($request->has('stock_movement_source')) {
                $tool->stock_movement_source = $request->input('stock_movement_source');
            }

            $tool->update($validated);

            Log::info('✅ BRANCH TOOL: Updated successfully', [
                'tool_id' => $tool->id,
            ]);

            return response()->json([
                'message' => 'Branch tool updated successfully.',
                'data' => new BranchToolResource($tool->load(['branch', 'serviceRequests.customer', 'stockMovements.creator'])),
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ BRANCH TOOL: Error updating tool', [
                'tool_id' => $id,
                'error'   => $e->getMessage(),
            ]);
            return response()->json([
                'message' => 'Error updating branch tool',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id): JsonResponse
    {
        Log::info('📋 BRANCH TOOL: Deleting tool', [
            'tool_id' => $id,
            'user_id' => auth()->id(),
        ]);

        try {
            $business = auth()->user()->business;

            $tool = BranchTool::where('business_id', $business->id)
                ->where('id', $id)
                ->firstOrFail();

            $tool->delete();

            Log::info('✅ BRANCH TOOL: Deleted successfully', [
                'tool_id' => $id,
            ]);

            return response()->json([
                'message' => 'Branch tool deleted successfully.',
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ BRANCH TOOL: Error deleting tool', [
                'tool_id' => $id,
                'error'   => $e->getMessage(),
            ]);
            return response()->json([
                'message' => 'Error deleting branch tool',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update tool condition.
     */
    public function updateCondition(Request $request, $id): JsonResponse
    {
        Log::info('📋 BRANCH TOOL: Updating tool condition', [
            'tool_id' => $id,
            'user_id' => auth()->id(),
        ]);

        $business = auth()->user()->business;

        try {
            $tool = BranchTool::where('business_id', $business->id)
                ->where('id', $id)
                ->firstOrFail();

            $validator = Validator::make($request->all(), [
                'condition' => 'required|in:good,damaged,lost',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $tool->update([
                'condition' => $request->condition,
            ]);

            Log::info('✅ BRANCH TOOL: Condition updated successfully', [
                'tool_id' => $tool->id,
                'condition' => $request->condition,
            ]);

            return response()->json([
                'message' => 'Tool condition updated successfully.',
                'data' => new BranchToolResource($tool->load('branch')),
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ BRANCH TOOL: Error updating condition', [
                'tool_id' => $id,
                'error'   => $e->getMessage(),
            ]);
            return response()->json([
                'message' => 'Error updating condition',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
