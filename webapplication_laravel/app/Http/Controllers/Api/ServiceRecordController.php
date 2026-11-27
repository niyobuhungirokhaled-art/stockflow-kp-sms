<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServiceRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ServiceRecordController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        Log::info('📋 API SERVICE RECORDS: Listing records', [
            'user_id' => $user->id,
            'business_id' => $user->business_id,
        ]);

        try {
            $query = ServiceRecord::where('business_id', $user->business_id)
                ->with(['service', 'customer', 'branch', 'user']);

            if ($request->filled('branch_id')) {
                $query->where('branch_id', $request->branch_id);
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            $records = $query->latest()->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'message' => 'Service records retrieved successfully',
                'data' => $records,
            ]);
        } catch (\Exception $e) {
            Log::error('❌ API SERVICE RECORDS: Error listing records', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error retrieving service records',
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

        Log::info('📋 API SERVICE RECORDS: Creating new record', [
            'user_id' => $user->id,
            'business_id' => $user->business_id,
        ]);

        $validated = $request->validate([
            'service_request_id' => 'required|exists:service_requests,id',
            'service_id' => 'required|exists:services,id',
            'branch_id' => 'nullable|exists:branches,id',
            'customer_id' => 'nullable|exists:customers,id',
            'started_at' => 'required|date',
            'completed_at' => 'required|date|after_or_equal:started_at',
            'before_condition' => 'nullable|string',
            'work_done' => 'required|string',
            'findings' => 'nullable|string',
            'recommendations' => 'nullable|string',
            'after_condition' => 'nullable|string',
            'next_service_date' => 'nullable|date|after:completed_at',
            'note' => 'nullable|string',
            'local_id' => 'nullable|string',
        ]);

        try {
            $validated['business_id'] = $user->business_id;
            $validated['user_id'] = $user->id;
            $validated['technician_id'] = $user->id;
            $validated['record_no'] = $this->generateRecordNumber($user->business_id);
            $validated['status'] = 'completed';
            
            $start = \Carbon\Carbon::parse($validated['started_at']);
            $end = \Carbon\Carbon::parse($validated['completed_at']);
            $validated['actual_duration'] = $start->diffInMinutes($end);

            $record = ServiceRecord::create($validated);

            Log::info('✅ API SERVICE RECORDS: Created successfully', [
                'record_id' => $record->id,
                'record_no' => $record->record_no,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Service record added successfully',
                'data' => $record->load(['service', 'customer', 'branch', 'user']),
            ], 201);
        } catch (\Exception $e) {
            Log::error('❌ API SERVICE RECORDS: Error creating record', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error creating service record',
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
            $record = ServiceRecord::where('business_id', $user->business_id)
                ->with(['service', 'customer', 'branch', 'user'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $record,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Service record not found',
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $user = auth()->user();

        Log::info('📋 API SERVICE RECORDS: Updating record', [
            'record_id' => $id,
            'user_id' => $user->id,
        ]);

        $validated = $request->validate([
            'service_request_id' => 'required|exists:service_requests,id',
            'service_id' => 'required|exists:services,id',
            'branch_id' => 'nullable|exists:branches,id',
            'customer_id' => 'nullable|exists:customers,id',
            'started_at' => 'required|date',
            'completed_at' => 'required|date|after_or_equal:started_at',
            'before_condition' => 'nullable|string',
            'work_done' => 'required|string',
            'findings' => 'nullable|string',
            'recommendations' => 'nullable|string',
            'after_condition' => 'nullable|string',
            'next_service_date' => 'nullable|date|after:completed_at',
            'note' => 'nullable|string',
            'local_id' => 'nullable|string',
        ]);

        try {
            $record = ServiceRecord::where('business_id', $user->business_id)->findOrFail($id);

            $start = \Carbon\Carbon::parse($validated['started_at']);
            $end = \Carbon\Carbon::parse($validated['completed_at']);
            $validated['actual_duration'] = $start->diffInMinutes($end);

            $old_request_id = $record->service_request_id;

            $record->update($validated);

            Log::info('✅ API SERVICE RECORDS: Updated successfully', [
                'record_id' => $record->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Service record updated successfully',
                'data' => $record->load(['service', 'customer', 'branch', 'user']),
            ]);
        } catch (\Exception $e) {
            Log::error('❌ API SERVICE RECORDS: Error updating record', [
                'error' => $e->getMessage(),
                'record_id' => $id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error updating service record',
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

        Log::info('📋 API SERVICE RECORDS: Deleting record', [
            'record_id' => $id,
            'user_id' => $user->id,
        ]);

        try {
            $record = ServiceRecord::where('business_id', $user->business_id)->findOrFail($id);
            $record->delete();

            Log::info('✅ API SERVICE RECORDS: Deleted successfully', [
                'record_id' => $id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Service record deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('❌ API SERVICE RECORDS: Error deleting record', [
                'error' => $e->getMessage(),
                'record_id' => $id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error deleting service record',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    protected function generateRecordNumber($businessId): string
    {
        $lastRecord = ServiceRecord::where('business_id', $businessId)
            ->latest('id')
            ->first();

        $nextNumber = 1;
        if ($lastRecord && preg_match('/SRV-(\d+)/', $lastRecord->record_no, $matches)) {
            $nextNumber = (int) $matches[1] + 1;
        }

        return 'SRV-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
    }
}
