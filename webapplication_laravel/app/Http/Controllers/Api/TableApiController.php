<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Table;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class TableApiController extends Controller
{
    /**
     * Display a listing of tables.
     */
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();
        $businessId = $user->business_id;
        $branchId = $request->input('branch_id') ?? $user->branch_id;

        if (!$branchId) {
            $branchId = Branch::where('business_id', $businessId)
                ->where('status', 'active')
                ->first()?->id;
        }

        try {
            $tables = Table::with(['reservations' => function($q) {
                    $q->whereIn('status', ['pending', 'confirmed', 'checked_in'])
                      ->whereDate('reserved_from', '>=', today())
                      ->with('customer')
                      ->orderBy('reserved_from', 'asc');
                }, 'orders' => function($q) {
                    $q->where('status', 'pending')->with('items.product');
                }])
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->get();

            $now = now();
            $gracePeriodMinutes = 30;

            foreach ($tables as $table) {
                $table->current_status = 'available';
                $table->current_guests = 0;
                $table->upcoming_guests = 0;
                $table->pending_orders_count = $table->orders->count();
                $table->pending_orders_total = $table->orders->sum('total_amount');

                if ($table->status == 'out_of_order') {
                    $table->current_status = 'out_of_order';
                } else {
                    $activeNow = $table->reservations->filter(function ($res) use ($now) {
                        return $res->reserved_from <= $now && $res->reserved_until >= $now && in_array($res->status, ['pending', 'confirmed', 'checked_in']);
                    });

                    if ($activeNow->count() > 0) {
                        $hasCheckedIn = $activeNow->contains('status', 'checked_in');
                        $table->current_status = $hasCheckedIn ? 'occupied' : 'reserved';
                        $table->current_guests = $activeNow->sum('guests_count');
                    } else {
                        $upcoming = $table->reservations->filter(function ($res) use ($now) {
                            return $res->reserved_from > $now && in_array($res->status, ['pending', 'confirmed']);
                        });

                        if ($upcoming->count() > 0) {
                            $table->current_status = 'upcoming';
                            $table->upcoming_guests = $upcoming->first()->guests_count;
                        }
                    }
                }

                $table->reservations->each(function($res) use ($now, $gracePeriodMinutes) {
                    $isPastGracePeriod = $now->greaterThan(\Carbon\Carbon::parse($res->reserved_from)->addMinutes($gracePeriodMinutes));
                    $isExpired = $now->greaterThan(\Carbon\Carbon::parse($res->reserved_until));
                    $res->is_overdue = in_array($res->status, ['pending', 'confirmed']) && ($isPastGracePeriod || $isExpired);
                });
            }

            $branch = Branch::find($branchId);
            $layoutSettings = $branch ? $branch->layout_settings : null;

            return response()->json([
                'status' => 'success',
                'tables' => $tables,
                'layout_settings' => $layoutSettings
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error fetching tables API: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Error retrieving tables',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created table.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'table_number' => 'required|string|max:255',
            'capacity' => 'required|integer|min:0',
            'shape' => 'nullable',
            'width' => 'nullable|integer',
            'height' => 'nullable|integer',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'x_position' => 'nullable|numeric',
            'y_position' => 'nullable|numeric',
            'area' => 'nullable|string|in:Chini,Juu,Nje',
            'status' => 'nullable|string|in:available,occupied,reserved',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = auth()->user();
        $businessId = $user->business_id;
        $branchId = $request->input('branch_id') ?? $user->branch_id;

        if (!$branchId) {
            $branchId = Branch::where('business_id', $businessId)
                ->where('status', 'active')
                ->first()?->id;
        }

        $exists = Table::where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('table_number', $request->table_number)
            ->exists();

        if ($exists) {
            return response()->json([
                'status' => 'error',
                'message' => 'Table number already exists in this branch.'
            ], 422);
        }

        try {
            $table = Table::create([
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'table_number' => $request->table_number,
                'capacity' => $request->capacity,
                'shape' => $request->shape,
                'width' => $request->width,
                'height' => $request->height,
                'area' => $request->input('area') ?: 'Chini',
                'status' => $request->input('status') ?: 'available',
                'x_position' => (float) $request->input('x_position', 20),
                'y_position' => (float) $request->input('y_position', 20),
                'qr_code_token' => Str::uuid()->toString(),
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Table added successfully!',
                'table' => $table
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create table',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified table.
     */
    public function update(Request $request, $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'table_number' => 'sometimes|required|string|max:255',
            'capacity' => 'sometimes|required|integer|min:0',
            'shape' => 'sometimes|required|in:round,square,rectangle,pillar,pool_table,dj_booth,toilet,vip_area,text_label,bar_counter,bar_counter_v,entrance,long_table',
            'width' => 'nullable|integer',
            'height' => 'nullable|integer',
            'status' => 'nullable|string|in:available,occupied,reserved',
            'area' => 'nullable|string|max:255',
            'x_position' => 'nullable|numeric',
            'y_position' => 'nullable|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = auth()->user();
        $businessId = $user->business_id;

        try {
            $table = Table::where('business_id', $businessId)
                ->where('id', $id)
                ->firstOrFail();

            if ($request->has('table_number')) {
                $exists = Table::where('business_id', $businessId)
                    ->where('branch_id', $table->branch_id)
                    ->where('table_number', $request->table_number)
                    ->where('id', '!=', $id)
                    ->exists();

                if ($exists) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Table number already exists in this branch.'
                    ], 422);
                }
            }

            $updateData = [];
            if ($request->has('table_number')) $updateData['table_number'] = $request->table_number;
            if ($request->has('capacity')) $updateData['capacity'] = $request->capacity;
            if ($request->has('shape')) $updateData['shape'] = $request->shape;
            if ($request->has('width')) $updateData['width'] = $request->width;
            if ($request->has('height')) $updateData['height'] = $request->height;
            if ($request->has('status')) $updateData['status'] = $request->status;
            if ($request->has('area')) $updateData['area'] = $request->area;
            if ($request->has('x_position')) $updateData['x_position'] = (float) $request->x_position;
            if ($request->has('y_position')) $updateData['y_position'] = (float) $request->y_position;

            $table->update($updateData);

            return response()->json([
                'status' => 'success',
                'message' => 'Table updated successfully!',
                'table' => $table
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update table',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified table.
     */
    public function destroy($id): JsonResponse
    {
        $user = auth()->user();
        $businessId = $user->business_id;

        try {
            $table = Table::where('business_id', $businessId)
                ->where('id', $id)
                ->firstOrFail();

            $table->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Table deleted successfully!'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete table',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the layout (X, Y positions) of multiple tables via API.
     */
    public function updateLayout(Request $request): JsonResponse
    {
        $positions = $request->input('positions') ?? $request->input('tables') ?? [];
        $settings = $request->input('settings');
        $user = auth()->user();
        $businessId = $user->business_id;

        try {
            $updatedCount = 0;
            foreach ($positions as $pos) {
                if (isset($pos['id'], $pos['x_position'], $pos['y_position'])) {
                    Table::where('id', $pos['id'])
                        ->where('business_id', $businessId)
                        ->update([
                            'x_position' => (float) $pos['x_position'],
                            'y_position' => (float) $pos['y_position'],
                        ]);
                    $updatedCount++;
                }
            }

            if ($settings) {
                $branchId = $request->input('branch_id') ?? $user->branch_id;
                if (!$branchId) {
                    $branchId = Branch::where('business_id', $businessId)
                        ->where('status', 'active')
                        ->first()?->id;
                }

                if ($branchId) {
                    Branch::where('id', $branchId)->update([
                        'layout_settings' => $settings
                    ]);
                }
            }

            return response()->json([
                'status' => 'success',
                'message' => "Layout saved. $updatedCount tables updated."
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update layout',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate or regenerate a QR code token for a specific table.
     */
    public function generateQr($id): JsonResponse
    {
        $user = auth()->user();
        $businessId = $user->business_id;

        try {
            $table = Table::where('business_id', $businessId)
                ->where('id', $id)
                ->firstOrFail();

            $table->update([
                'qr_code_token' => Str::uuid()->toString()
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'QR Code generated successfully for ' . $table->table_number,
                'table' => $table
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to generate QR Code',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
