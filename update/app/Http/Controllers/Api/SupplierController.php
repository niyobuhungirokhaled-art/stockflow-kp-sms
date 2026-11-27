<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class SupplierController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        Log::info('📦 SUPPLIERS: Listing all suppliers', [
            'user_id'     => auth()->id(),
            'business_id' => auth()->user()->business_id,
        ]);

        try {
            $user = auth()->user();
            $suppliers = Supplier::where('business_id', $user->business_id)
                ->latest()
                ->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Suppliers retrieved successfully',
                'count' => $suppliers->count(),
                'data' => $suppliers
            ]);
        } catch (\Exception $e) {
            Log::error('❌ SUPPLIERS: Error retrieving suppliers', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Error retrieving suppliers',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        Log::info('📦 SUPPLIER: Creating new supplier', [
            'user_id'     => auth()->id(),
            'business_id' => auth()->user()->business_id,
            'data'        => $request->all()
        ]);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'branch_id' => 'nullable|exists:branches,id',
            'status' => 'nullable|in:active,inactive'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = auth()->user();
            $supplier = Supplier::create([
                'business_id' => $user->business_id,
                'branch_id' => $request->branch_id,
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'address' => $request->address,
                'status' => $request->status ?? 'active'
            ]);

            Log::info('✅ SUPPLIER: Created successfully', ['supplier_id' => $supplier->id]);

            return response()->json([
                'status' => 'success',
                'message' => 'Supplier created successfully',
                'data' => $supplier
            ], 201);
        } catch (\Exception $e) {
            Log::error('❌ SUPPLIER: Failed to create supplier', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create supplier',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id): JsonResponse
    {
        try {
            $user = auth()->user();
            $supplier = Supplier::where('business_id', $user->business_id)
                ->where('id', $id)
                ->firstOrFail();

            return response()->json([
                'status' => 'success',
                'message' => 'Supplier retrieved successfully',
                'data' => $supplier
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Supplier not found'
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id): JsonResponse
    {
        Log::info('📦 SUPPLIER: Updating supplier', [
            'supplier_id' => $id,
            'data'        => $request->all()
        ]);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'status' => 'nullable|in:active,inactive'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = auth()->user();
            $supplier = Supplier::where('business_id', $user->business_id)
                ->where('id', $id)
                ->firstOrFail();

            $supplier->update($request->only(['name', 'phone', 'email', 'address', 'status']));

            return response()->json([
                'status' => 'success',
                'message' => 'Supplier updated successfully',
                'data' => $supplier
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update supplier',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id): JsonResponse
    {
        try {
            $user = auth()->user();
            $supplier = Supplier::where('business_id', $user->business_id)
                ->where('id', $id)
                ->firstOrFail();

            $supplier->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Supplier deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete supplier'
            ], 500);
        }
    }
}
