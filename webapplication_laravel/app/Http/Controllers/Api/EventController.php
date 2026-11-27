<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class EventController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();
        $businessId = $user->business_id;

        try {
            $query = Event::where('business_id', $businessId)
                ->with(['branch', 'reservations']);

            if (!$user->isBusinessOwner()) {
                $query->where('branch_id', $user->branch_id);
            } elseif ($request->has('branch_id')) {
                // Ensure branch belongs to this business
                $branchExists = \App\Models\Branch::where('id', $request->branch_id)
                    ->where('business_id', $businessId)
                    ->exists();
                if (!$branchExists) {
                    return response()->json(['status' => 'error', 'message' => 'Unauthorized branch'], 403);
                }
                $query->where('branch_id', $request->branch_id);
            }

            $events = $query->orderBy('start_time', 'asc')->get();

            return response()->json([
                'status' => 'success',
                'data' => $events
            ]);
        } catch (\Exception $e) {
            Log::error('Event list API error: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        $user = auth()->user();

        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|exists:branches,id',
            'title' => 'required|string|max:255',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'description' => 'nullable|string',
            'banner_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:10240',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        }

        try {
            $data = $request->only(['title', 'start_time', 'end_time', 'description', 'branch_id']);
            $data['business_id'] = $user->business_id;

            if ($user->isBusinessOwner()) {
                // Validate that the branch belongs to the business
                $branchExists = \App\Models\Branch::where('id', $request->branch_id)
                    ->where('business_id', $user->business_id)
                    ->exists();
                if (!$branchExists) {
                    return response()->json(['status' => 'error', 'message' => 'Unauthorized branch'], 403);
                }
            } else {
                $data['branch_id'] = $user->branch_id;
            }

            if ($request->hasFile('banner_image')) {
                $data['banner_image'] = $request->file('banner_image')->store('event_banners', 'public');
            }

            $event = Event::create($data);

            return response()->json([
                'status' => 'success',
                'message' => 'Event created successfully',
                'data' => $event
            ], 201);
        } catch (\Exception $e) {
            Log::error('Event store API error: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        $user = auth()->user();

        try {
            $event = Event::where('business_id', $user->business_id)->findOrFail($id);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Event not found'], 404);
        }

        if (!$user->isBusinessOwner() && $event->branch_id !== $user->branch_id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'description' => 'nullable|string',
            'banner_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:10240',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        }

        try {
            $data = $request->only(['title', 'start_time', 'end_time', 'description']);

            if ($request->hasFile('banner_image')) {
                // Delete old banner if exists
                if ($event->banner_image && Storage::disk('public')->exists($event->banner_image)) {
                    Storage::disk('public')->delete($event->banner_image);
                }
                $data['banner_image'] = $request->file('banner_image')->store('event_banners', 'public');
            }

            $event->update($data);

            return response()->json([
                'status' => 'success',
                'message' => 'Event updated successfully',
                'data' => $event
            ]);
        } catch (\Exception $e) {
            Log::error('Event update API error: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy($id): JsonResponse
    {
        $user = auth()->user();

        try {
            $event = Event::where('business_id', $user->business_id)->findOrFail($id);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Event not found'], 404);
        }

        if (!$user->isBusinessOwner() && $event->branch_id !== $user->branch_id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        try {
            if ($event->banner_image && Storage::disk('public')->exists($event->banner_image)) {
                Storage::disk('public')->delete($event->banner_image);
            }
            $event->delete();
            return response()->json(['status' => 'success', 'message' => 'Event deleted successfully']);
        } catch (\Exception $e) {
            Log::error('Event delete API error: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}
