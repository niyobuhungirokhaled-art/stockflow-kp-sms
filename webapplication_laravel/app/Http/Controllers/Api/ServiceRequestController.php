<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ServiceRequestController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        try {
            $query = ServiceRequest::where('business_id', $user->business_id)
                ->with(['service', 'customer', 'branch', 'technicians', 'tools', 'serviceRecord', 'products', 'sales']);

            if ($request->filled('branch_id')) {
                $query->where('branch_id', $request->branch_id);
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('priority')) {
                $query->where('priority', $request->priority);
            }

            $requests = $query->latest('requested_date')->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'message' => 'Service requests retrieved successfully',
                'data' => $requests,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving service requests',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'branch_id' => 'nullable|exists:branches,id',
            'customer_id' => 'nullable|exists:customers,id',
            'priority' => 'required|in:low,medium,high',
            'problem' => 'nullable|string',
            'status' => 'required|in:pending,in_progress,completed,cancelled',
            'requested_date' => 'required|date',
            'complexity_multiplier' => 'required|numeric|min:0',
        ]);

        try {
            $validated['business_id'] = $user->business_id;
            $validated['request_number'] = 'REQ-' . strtoupper(Str::random(8));

            $serviceRequest = ServiceRequest::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Service request created successfully',
                'data' => $serviceRequest->load(['service', 'customer', 'branch', 'technicians', 'tools', 'serviceRecord', 'products', 'sales']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating service request',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $user = auth()->user();

        try {
            $serviceRequest = ServiceRequest::where('business_id', $user->business_id)
                ->with(['service', 'customer', 'branch', 'technicians', 'tools', 'serviceRecord', 'products', 'sales'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $serviceRequest,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Service request not found',
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $user = auth()->user();
        $editableRequest = ServiceRequest::where('business_id', $user->business_id)->findOrFail($id);
        $editableRequest->ensureEditable();

        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'branch_id' => 'nullable|exists:branches,id',
            'customer_id' => 'nullable|exists:customers,id',
            'priority' => 'required|in:low,medium,high',
            'problem' => 'nullable|string',
            'problem_description' => 'nullable|string',
            'diagnosis' => 'nullable|string',
            'customer_notes' => 'nullable|string',
            'internal_notes' => 'nullable|string',
            'status' => 'required|in:pending,in_progress,completed,cancelled',
            'requested_date' => 'required|date',
            'tools' => 'nullable|array',
            'tools.*.id' => 'required|exists:branch_tools,id',
            'tools.*.return_condition' => 'nullable|string|in:good,damaged,lost',
            'tools.*.actual_quantity_used' => 'nullable|numeric|min:0',
            'complexity_multiplier' => 'required|numeric|min:0',
            'technician_notes' => 'nullable|string',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string',
        ]);

        try {
            $serviceRequest = $editableRequest;

            \Illuminate\Support\Facades\DB::transaction(function () use ($serviceRequest, $validated) {
                $serviceRequest = $serviceRequest->newQuery()->whereKey($serviceRequest->id)->lockForUpdate()->firstOrFail();
                $serviceRequest->ensureEditable();
                $serviceRequest->update([
                    'service_id' => $validated['service_id'],
                    'branch_id' => $validated['branch_id'] ?? null,
                    'customer_id' => $validated['customer_id'] ?? null,
                    'priority' => $validated['priority'],
                    'problem' => $validated['problem'] ?? null,
                    'problem_description' => $validated['problem_description'] ?? null,
                    'diagnosis' => $validated['diagnosis'] ?? null,
                    'customer_notes' => $validated['customer_notes'] ?? null,
                    'internal_notes' => $validated['internal_notes'] ?? null,
                    'status' => $validated['status'],
                    'requested_date' => $validated['requested_date'],
                    'complexity_multiplier' => $validated['complexity_multiplier'],
                    'technician_notes' => $validated['technician_notes'] ?? $serviceRequest->technician_notes,
                ]);

                if ($serviceRequest->status === 'completed') {
                    $serviceRequest->createSaleFromRequest(
                        $validated['paid_amount'] ?? 0,
                        $validated['payment_method'] ?? 'cash'
                    );
                }

                if ($validated['status'] === 'completed' && !empty($validated['tools'])) {
                    $existingTools = $serviceRequest->tools()->get()->keyBy('id');
                    $syncData = [];

                    foreach ($validated['tools'] as $toolData) {
                        $toolId = $toolData['id'];
                        if (!isset($existingTools[$toolId])) continue;
                        
                        $tool = $existingTools[$toolId];
                        $pivotData = [
                            'quantity_used' => $tool->pivot->quantity_used,
                            'is_returned' => $tool->pivot->is_returned,
                            'return_condition' => $tool->pivot->return_condition,
                        ];

                        if ($tool->isConsumable()) {
                          if (!$tool->pivot->is_returned && isset($toolData['actual_quantity_used'])) {
                                $actualQty = (double)$toolData['actual_quantity_used'];
                                $diff = $actualQty - $tool->pivot->quantity_used;
                                
                                if ($diff > 0) {
                                    if ($tool->stock_quantity < $diff) {
                                        throw \Illuminate\Validation\ValidationException::withMessages([
                                            'tools' => ["Not enough stock for consumable tool: {$tool->name}."]
                                        ]);
                                    }
                                    $tool->stock_movement_source = 'service_request';
                                    $tool->stock_movement_note = "Additional use in Service Request #{$serviceRequest->request_number}";
                                    $tool->decrement('stock_quantity', $diff);
                                } elseif ($diff < 0) {
                                    $tool->stock_movement_source = 'service_request';
                                    $tool->stock_movement_note = "Returned unused in Service Request #{$serviceRequest->request_number}";
                                    $tool->increment('stock_quantity', abs($diff));
                                }
                                
                                $pivotData['quantity_used'] = $actualQty;
                                $pivotData['is_returned'] = true;
                            }
                        } else {
                            if (!$tool->pivot->is_returned && isset($toolData['return_condition'])) {
                                $condition = $toolData['return_condition'];
                                $pivotData['return_condition'] = $condition;
                                $pivotData['is_returned'] = true;
                                
                                $tool->stock_movement_source = 'service_request';
                                $tool->stock_movement_note = "Returned from Service Request #{$serviceRequest->request_number} with condition: " . ucfirst($condition);
                                $tool->update(['condition' => $condition]);
                            }
                        }
                        
                        $syncData[$toolId] = $pivotData;
                    }

                    if (!empty($syncData)) {
                        $serviceRequest->tools()->syncWithoutDetaching($syncData);
                    }
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Service request updated successfully',
                'data' => $serviceRequest->load(['service', 'customer', 'branch', 'technicians', 'tools', 'serviceRecord', 'products', 'sales']),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation error updating service request: ' . json_encode($e->errors()));
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Error updating service request: ' . $e->getMessage(), [
                'exception' => $e,
                'request' => $request->all(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error updating service request',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user = auth()->user();
        $editableRequest = ServiceRequest::where('business_id', $user->business_id)->findOrFail($id);
        $editableRequest->ensureEditable();

        try {
            $serviceRequest = $editableRequest;
            \Illuminate\Support\Facades\DB::transaction(function () use ($serviceRequest) {
                $locked = $serviceRequest->newQuery()->whereKey($serviceRequest->id)->lockForUpdate()->firstOrFail();
                $locked->ensureEditable();
                $locked->delete();
            });

            return response()->json([
                'success' => true,
                'message' => 'Service request deleted successfully',
            ]);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting service request',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get technicians and tools data for dispatching.
     */
    public function getDispatchData($id)
    {
        $user = auth()->user();
        $editableRequest = ServiceRequest::where('business_id', $user->business_id)->findOrFail($id);
        $editableRequest->ensureEditable();

        try {
            $serviceRequest = $editableRequest;

            $technicians = \App\Models\User::where('business_id', $user->business_id)
                ->where('role', 'technician')
                ->where('status', 'active')
                ->get(['id', 'name', 'email']);

            // Get tools already assigned to this request
            $assignedToolIds = $serviceRequest->tools()->pluck('branch_tools.id')->toArray();

            // Find other active request IDs
            $activeRequestIds = ServiceRequest::where('business_id', $user->business_id)
                ->whereIn('status', ['pending', 'in_progress'])
                ->where('id', '!=', $id)
                ->pluck('id')
                ->toArray();

            // Find non-consumable tools allocated elsewhere that haven't been returned
            $unavailableNonConsumableToolIds = \Illuminate\Support\Facades\DB::table('service_request_tools')
                ->whereIn('service_request_id', $activeRequestIds)
                ->where('is_returned', false)
                ->pluck('branch_tool_id')
                ->toArray();

            // Filter tools:
            // 1. Must belong to the branch
            // 2. Must be either:
            //    - Already assigned to this request
            //    - OR:
            //      - Consumables with stock_quantity > 0
            //      - Non-consumables that are not currently in use/busy in another request
            $tools = \App\Models\BranchTool::where('business_id', $user->business_id)
                ->where('branch_id', $serviceRequest->branch_id)
                ->where(function($q) {
                    $q->whereNotIn('condition', ['lost', 'damaged'])
                      ->orWhereNull('condition');
                })
                ->where(function($query) use ($assignedToolIds, $unavailableNonConsumableToolIds) {
                    $query->whereIn('id', $assignedToolIds)
                        ->orWhere(function($sub) use ($unavailableNonConsumableToolIds) {
                            $sub->where(function($q) {
                                    $q->where('type', 'consumable')
                                      ->where('stock_quantity', '>', 0);
                                })
                                ->orWhere(function($q) use ($unavailableNonConsumableToolIds) {
                                    $q->where('type', 'non-consumable')
                                      ->whereNotIn('id', $unavailableNonConsumableToolIds);
                                });
                        });
                })
                ->get(['id', 'name', 'code', 'type', 'stock_quantity', 'cost_price', 'unit', 'condition']);

            $assignedTechnicians = $serviceRequest->technicians()->pluck('users.id')->toArray();

            $assignedTools = $serviceRequest->tools()->get()->map(function($tool) {
                return [
                    'branch_tool_id' => $tool->id,
                    'quantity_used' => $tool->pivot->quantity_used,
                ];
            });

            return response()->json([
                'success' => true,
                'technicians' => $technicians,
                'tools' => $tools,
                'assigned_technicians' => $assignedTechnicians,
                'assigned_tools' => $assignedTools,
                'target_date' => $serviceRequest->target_date ? $serviceRequest->target_date->format('Y-m-d') : null,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching dispatch data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Dispatch the service request by assigning technicians and tools.
     */
    public function dispatch(Request $request, $id)
    {
        $user = auth()->user();
        $editableRequest = ServiceRequest::where('business_id', $user->business_id)->findOrFail($id);
        $editableRequest->ensureEditable();

        $validated = $request->validate([
            'target_date' => 'required|date|after_or_equal:today',
            'technicians' => 'required|array',
            'technicians.*' => 'exists:users,id',
            'tools' => 'nullable|array',
            'tools.*.branch_tool_id' => 'required|exists:branch_tools,id',
            'tools.*.quantity_used' => 'required|numeric|min:0.01',
        ]);

        try {
            $serviceRequest = $editableRequest;

            \Illuminate\Support\Facades\DB::transaction(function () use ($serviceRequest, $validated) {
                $serviceRequest = $serviceRequest->newQuery()->whereKey($serviceRequest->id)->lockForUpdate()->firstOrFail();
                $serviceRequest->ensureEditable();
                $serviceRequest->technicians()->sync($validated['technicians']);

                $newToolsData = [];
                $incomingTools = $validated['tools'] ?? [];
                $oldTools = $serviceRequest->tools()->get()->keyBy('id');
                $processedToolIds = [];

                foreach ($incomingTools as $incomingTool) {
                    $toolId = $incomingTool['branch_tool_id'];
                    $newQty = (double)$incomingTool['quantity_used'];
                    $tool = \App\Models\BranchTool::findOrFail($toolId);

                    if ($tool->isConsumable()) {
                        $oldQty = isset($oldTools[$toolId]) ? (double)$oldTools[$toolId]->pivot->quantity_used : 0.0;
                        $diff = $newQty - $oldQty;

                        if ($diff > 0) {
                            if ($tool->stock_quantity < $diff) {
                                throw \Illuminate\Validation\ValidationException::withMessages([
                                    'tools' => ["Not enough stock for tool: {$tool->name}. Available: {$tool->stock_quantity}"],
                                ]);
                            }
                            $tool->stock_movement_source = 'service_request';
                            $tool->stock_movement_note = "Allocated to Service Request #{$serviceRequest->request_number}";
                            $tool->decrement('stock_quantity', $diff);
                        } elseif ($diff < 0) {
                            $tool->stock_movement_source = 'service_request';
                            $tool->stock_movement_note = "Returned from Service Request #{$serviceRequest->request_number}";
                            $tool->increment('stock_quantity', abs($diff));
                        }
                    } else {
                        if (!isset($oldTools[$toolId])) {
                            \App\Models\BranchToolStockMovement::create([
                                'business_id' => $tool->business_id,
                                'branch_id' => $tool->branch_id,
                                'branch_tool_id' => $tool->id,
                                'type' => 'out',
                                'source' => 'service_request',
                                'quantity' => 1,
                                'before_quantity' => 1,
                                'after_quantity' => 1,
                                'note' => "Allocated to Service Request #{$serviceRequest->request_number}",
                                'created_by' => auth()->id(),
                            ]);
                        }
                    }

                    $newToolsData[$toolId] = [
                        'quantity_used' => $newQty,
                        'is_returned' => false,
                    ];
                    $processedToolIds[] = $toolId;
                }

                foreach ($oldTools as $oldToolId => $oldTool) {
                    if (!in_array($oldToolId, $processedToolIds)) {
                        if ($oldTool->isConsumable()) {
                            $oldQty = (double)$oldTool->pivot->quantity_used;
                            $oldTool->stock_movement_source = 'service_request';
                            $oldTool->stock_movement_note = "Returned/Unassigned from Service Request #{$serviceRequest->request_number}";
                            $oldTool->increment('stock_quantity', $oldQty);
                        } else {
                            \App\Models\BranchToolStockMovement::create([
                                'business_id' => $oldTool->business_id,
                                'branch_id' => $oldTool->branch_id,
                                'branch_tool_id' => $oldTool->id,
                                'type' => 'in',
                                'source' => 'service_request',
                                'quantity' => 1,
                                'before_quantity' => 1,
                                'after_quantity' => 1,
                                'note' => "Unassigned/Returned from Service Request #{$serviceRequest->request_number}",
                                'created_by' => auth()->id(),
                            ]);
                        }
                    }
                }

                $serviceRequest->tools()->sync($newToolsData);

                $serviceRequest->update([
                    'status' => 'in_progress',
                    'target_date' => $validated['target_date'],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Service request dispatched/assigned successfully.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error dispatching service request',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Record payment for a completed service request.
     */
    public function recordPayment(Request $request, $id)
    {
        $user = auth()->user();

        $request->validate([
            'amount' => 'required|numeric|min:0.01',
        ]);

        try {
            $serviceRequest = ServiceRequest::where('business_id', $user->business_id)->findOrFail($id);
            $amount = (float) $request->input('amount');

            // Let's get the active sales of this request that have a due amount
            $sales = $serviceRequest->sales()->where('due_amount', '>', 0)->orderBy('id', 'asc')->get();

            if ($sales->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tafadhali tengeneza Mauzo (Sale) kwanza kabla ya kurekodi malipo.',
                ], 422);
            }

            // Ensure we don't overpay the total due amount of all sales
            $totalDue = $sales->sum('due_amount');
            if ($amount > $totalDue) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kiasi cha malipo hakiwezi kuzidi deni lililobaki (' . number_format($totalDue, 2) . ').',
                ], 422);
            }

            \Illuminate\Support\Facades\DB::transaction(function () use ($sales, $amount, $serviceRequest) {
                $remainingAmount = $amount;
                $saleService = app(\App\Services\StockFlowKP\SaleService::class);

                foreach ($sales as $sale) {
                    if ($remainingAmount <= 0) {
                        break;
                    }

                    $payAmount = min($remainingAmount, (float) $sale->due_amount);
                    if ($payAmount > 0) {
                        $saleService->recordPayment($sale, [
                            'amount' => $payAmount,
                            'method' => 'cash',
                            'paid_at' => now(),
                            'note' => 'Payment recorded via Service Request #' . $serviceRequest->request_number,
                        ]);
                        $remainingAmount -= $payAmount;
                    }
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Payment recorded successfully.',
                'data' => $serviceRequest->fresh(['sales']),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error recording payment',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
