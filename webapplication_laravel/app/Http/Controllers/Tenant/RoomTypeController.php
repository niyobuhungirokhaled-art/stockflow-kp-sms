<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class RoomTypeController extends Controller
{
    private function ensureSchemaColumns()
    {
        try {
            if (!Schema::hasColumn('room_types', 'images')) {
                Schema::table('room_types', function ($table) {
                    $table->json('images')->nullable()->after('description');
                });
            }
            if (!Schema::hasColumn('room_types', 'amenities')) {
                Schema::table('room_types', function ($table) {
                    $table->json('amenities')->nullable()->after('images');
                });
            }
        } catch (\Exception $e) {
            // Silently skip if table schema auto-creation is handled by migrations
        }
    }

    public function index()
    {
        $this->ensureSchemaColumns();

        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('view_room_types') && !$user->hasPermission('manage_room_types') && !$user->hasPermission('manage_rooms') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $roomTypes = RoomType::where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->withCount('rooms')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('tenant.room-types.index', compact('roomTypes'));
    }

    public function create()
    {
        $this->ensureSchemaColumns();

        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('create_room_types') && !$user->hasPermission('manage_room_types') && !$user->hasPermission('manage_rooms') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        return view('tenant.room-types.create');
    }

    public function store(Request $request)
    {
        $this->ensureSchemaColumns();

        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('create_room_types') && !$user->hasPermission('manage_room_types') && !$user->hasPermission('manage_rooms') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50',
            'capacity' => 'required|integer|min:1',
            'base_price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'status' => 'required|string|in:active,inactive',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'amenities' => 'nullable|array',
            'amenities.*' => 'nullable|string|max:100',
        ]);

        $uploadedImages = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                if ($file->isValid()) {
                    $path = $file->store('room_types', 'public');
                    $uploadedImages[] = $path;
                }
            }
        }

        // Clean & filter amenities
        $amenities = array_values(array_unique(array_filter(array_map('trim', $request->input('amenities', [])))));

        RoomType::create([
            'business_id' => $business->id,
            'branch_id' => $branchId,
            'name' => $request->name,
            'code' => $request->code,
            'capacity' => $request->capacity,
            'base_price' => $request->base_price,
            'description' => $request->description,
            'status' => $request->status,
            'images' => $uploadedImages,
            'amenities' => $amenities,
        ]);

        return redirect()->route('tenant.room-types.index')->with('success', 'Room Type created successfully.');
    }

    public function edit(RoomType $roomType)
    {
        $this->ensureSchemaColumns();

        $user = auth()->user();
        if ($roomType->business_id !== $user->business->id || (!$user->isBusinessOwner() && !$user->hasPermission('edit_room_types') && !$user->hasPermission('manage_room_types') && !$user->hasPermission('manage_rooms') && !$user->hasPermission('manage_reservations'))) {
            abort(403, 'Unauthorized access.');
        }
        return view('tenant.room-types.edit', compact('roomType'));
    }

    public function update(Request $request, RoomType $roomType)
    {
        $this->ensureSchemaColumns();

        $user = auth()->user();
        if ($roomType->business_id !== $user->business->id || (!$user->isBusinessOwner() && !$user->hasPermission('edit_room_types') && !$user->hasPermission('manage_room_types') && !$user->hasPermission('manage_rooms') && !$user->hasPermission('manage_reservations'))) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50',
            'capacity' => 'required|integer|min:1',
            'base_price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'status' => 'required|string|in:active,inactive',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'amenities' => 'nullable|array',
            'amenities.*' => 'nullable|string|max:100',
            'remove_images' => 'nullable|array',
        ]);

        $currentImages = $roomType->images ?? [];

        // Handle image removals
        if ($request->has('remove_images')) {
            foreach ($request->remove_images as $imgPath) {
                if (($key = array_search($imgPath, $currentImages)) !== false) {
                    Storage::disk('public')->delete($imgPath);
                    unset($currentImages[$key]);
                }
            }
            $currentImages = array_values($currentImages);
        }

        // Handle new image uploads
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                if ($file->isValid()) {
                    $path = $file->store('room_types', 'public');
                    $currentImages[] = $path;
                }
            }
        }

        // Clean & filter amenities
        $amenities = array_values(array_unique(array_filter(array_map('trim', $request->input('amenities', [])))));

        $roomType->update([
            'name' => $request->name,
            'code' => $request->code,
            'capacity' => $request->capacity,
            'base_price' => $request->base_price,
            'description' => $request->description,
            'status' => $request->status,
            'images' => $currentImages,
            'amenities' => $amenities,
        ]);

        return redirect()->route('tenant.room-types.index')->with('success', 'Room Type updated successfully.');
    }

    public function destroy(RoomType $roomType)
    {
        $this->ensureSchemaColumns();

        $user = auth()->user();
        if ($roomType->business_id !== $user->business->id || (!$user->isBusinessOwner() && !$user->hasPermission('delete_room_types') && !$user->hasPermission('manage_room_types') && !$user->hasPermission('manage_rooms') && !$user->hasPermission('manage_reservations'))) {
            abort(403, 'Unauthorized access.');
        }

        if (!empty($roomType->images) && is_array($roomType->images)) {
            foreach ($roomType->images as $imgPath) {
                Storage::disk('public')->delete($imgPath);
            }
        }

        $roomType->delete();

        return redirect()->route('tenant.room-types.index')->with('success', 'Room Type deleted successfully.');
    }
}
