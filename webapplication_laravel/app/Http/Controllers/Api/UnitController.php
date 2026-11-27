<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class UnitController extends Controller
{
    /**
     * List all units for the authenticated user's business.
     */
    public function index(Request $request): JsonResponse
    {


        $user = auth()->user();

        try {
            $query = Unit::query()
                ->where('business_id', $user->business_id)
                ->with(['products']);

            $units = $query
                ->latest()
                ->get();



            return response()->json([
                'message' => 'Units retrieved successfully',
                'count'   => $units->count(),
                'data'    => $units,
            ], 200);
        } catch (\Exception $e) {

            return response()->json([
                'message' => 'Error retrieving units',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show a specific unit.
     */
    public function show($id): JsonResponse
    {


        try {
            $user = auth()->user();

            $unit = Unit::query()
                ->where('business_id', $user->business_id)
                ->where('id', $id)
                ->with(['products'])
                ->firstOrFail();


            return response()->json([
                'message' => 'Unit retrieved successfully',
                'data'    => $unit,
            ], 200);
        } catch (\Exception $e) {


            return response()->json([
                'message' => 'Unit not found',
                'error'   => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Create a new unit.
     */
    public function store(Request $request): JsonResponse
    {


        $validator = Validator::make($request->all(), [
            'name'       => 'required|string|max:255',
            'short_name' => 'required|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            return DB::transaction(function () use ($request) {
                $user = $request->user();

                $existingUnit = Unit::where('business_id', $user->business_id)
                    ->where(function ($q) use ($request) {
                        $q->whereRaw('LOWER(name) = ?', [strtolower(trim($request->name))])
                          ->orWhereRaw('LOWER(short_name) = ?', [strtolower(trim($request->short_name))]);
                    })
                    ->first();

                if ($existingUnit) {
                    return response()->json([
                        'status'  => 'success',
                        'message' => 'Unit retrieved successfully',
                        'data'    => $existingUnit,
                    ], 200);
                }

                $unit = Unit::create([
                    'business_id' => $user->business_id,
                    'name'        => trim($request->name),
                    'short_name'  => trim($request->short_name),
                ]);

                return response()->json([
                    'status'  => 'success',
                    'message' => 'Unit created successfully',
                    'data'    => $unit,
                ], 201);
            });
        } catch (\Exception $e) {


            return response()->json([
                'status'  => 'error',
                'message' => 'Could not create unit. Please try again.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update a unit.
     */
    public function update(Request $request, $id): JsonResponse
    {
        Log::info('📋 UNIT: Updating unit', [
            'unit_id' => $id,
            'user_id' => auth()->id(),
        ]);

        $validator = Validator::make($request->all(), [
            'name'       => 'required|string|max:255',
            'short_name' => 'required|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $user = auth()->user();

            $unit = Unit::query()
                ->where('business_id', $user->business_id)
                ->where('id', $id)
                ->firstOrFail();

            $unit->update([
                'name'       => $request->name,
                'short_name' => $request->short_name,
            ]);

            Log::info('✅ UNIT: Updated successfully', [
                'unit_id'   => $unit->id,
                'unit_name' => $unit->name,
            ]);

            return response()->json([
                'message' => 'Unit updated successfully',
                'data'    => $unit->load('products'),
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ UNIT: Error updating unit', [
                'unit_id' => $id,
                'error'   => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Error updating unit',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a unit.
     */
    public function destroy($id): JsonResponse
    {
        Log::info('📋 UNIT: Deleting unit', [
            'unit_id' => $id,
            'user_id' => auth()->id(),
        ]);

        try {
            $user = auth()->user();

            $unit = Unit::query()
                ->where('business_id', $user->business_id)
                ->where('id', $id)
                ->firstOrFail();

            $unit->delete();

            Log::info('✅ UNIT: Deleted successfully', [
                'unit_id'   => $id,
                'unit_name' => $unit->name,
            ]);

            return response()->json([
                'message' => 'Unit deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ UNIT: Error deleting unit', [
                'unit_id' => $id,
                'error'   => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Error deleting unit',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
