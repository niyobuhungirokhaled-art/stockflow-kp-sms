<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomGuestInformation;
use App\Models\RoomDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RoomGuestInfoController extends Controller
{
    public function edit(Room $room)
    {
        $room->load(['roomType', 'floorRelation', 'guestInformation', 'documents']);
        $info = $room->guestInformation ?? new RoomGuestInformation();
        
        $user = auth()->user();
        $allRooms = Room::where('business_id', $room->business_id)
            ->where('branch_id', $room->branch_id)
            ->with(['roomType', 'floorRelation'])
            ->orderBy('room_number')
            ->get();

        return view('tenant.rooms.guest-info', compact('room', 'info', 'allRooms'));
    }

    public function bulkUpdate(Request $request)
    {
        $request->validate([
            'source_room_id' => 'required|exists:rooms,id',
            'target_mode' => 'required|string|in:selected,room_type,floor,all',
            'target_room_ids' => 'nullable|array',
            'target_room_ids.*' => 'exists:rooms,id',
            'room_type_id' => 'nullable|exists:room_types,id',
            'floor_id' => 'nullable|exists:floors,id',
            'clone_documents' => 'nullable|boolean',
        ]);

        $sourceRoom = Room::findOrFail($request->source_room_id);
        $sourceInfo = $sourceRoom->guestInformation;

        if (!$sourceInfo) {
            return redirect()->back()->withErrors(['bulk' => 'Please save guest information for this room first before copying to other rooms.']);
        }

        // Determine target room IDs
        $targetRoomQuery = Room::where('business_id', $sourceRoom->business_id)
            ->where('branch_id', $sourceRoom->branch_id)
            ->where('id', '!=', $sourceRoom->id);

        if ($request->target_mode === 'selected') {
            $targetRoomIds = $request->target_room_ids ?? [];
            $targetRoomQuery->whereIn('id', $targetRoomIds);
        } elseif ($request->target_mode === 'room_type' && $request->room_type_id) {
            $targetRoomQuery->where('room_type_id', $request->room_type_id);
        } elseif ($request->target_mode === 'floor' && $request->floor_id) {
            $targetRoomQuery->where('floor_id', $request->floor_id);
        }

        $targetRooms = $targetRoomQuery->get();

        if ($targetRooms->isEmpty()) {
            return redirect()->back()->withErrors(['bulk' => 'No target rooms selected to apply information to.']);
        }

        $infoData = $sourceInfo->only([
            'wifi_name',
            'wifi_password',
            'guide_title',
            'guide_description',
            'guide_pdf',
            'check_in_instructions',
            'check_out_instructions',
            'house_rules',
            'emergency_instructions',
            'tv_instructions',
            'ac_instructions',
            'safe_box_instructions',
            'telephone_instructions',
            'hot_water_instructions',
            'reception_phone',
            'room_service_phone',
            'housekeeping_phone',
            'emergency_phone',
            'breakfast_information',
            'restaurant_information',
            'laundry_information',
            'parking_information',
            'notes',
            'is_active',
        ]);

        $count = 0;
        foreach ($targetRooms as $tRoom) {
            $tRoom->guestInformation()->updateOrCreate(
                ['room_id' => $tRoom->id],
                $infoData
            );

            // Clone documents if checked
            if ($request->has('clone_documents')) {
                $sourceDocs = RoomDocument::where('room_id', $sourceRoom->id)->get();
                foreach ($sourceDocs as $sDoc) {
                    RoomDocument::updateOrCreate(
                        [
                            'room_id' => $tRoom->id,
                            'title' => $sDoc->title,
                            'document_type' => $sDoc->document_type,
                        ],
                        [
                            'description' => $sDoc->description,
                            'file_path' => $sDoc->file_path,
                            'is_visible' => $sDoc->is_visible,
                            'sort_order' => $sDoc->sort_order,
                        ]
                    );
                }
            }
            $count++;
        }

        return redirect()->route('tenant.rooms.guest-info.edit', $sourceRoom->id)
            ->with('success', "Successfully copied room directory information to {$count} matching rooms!");
    }

    public function update(Room $room, Request $request)
    {
        $data = $request->validate([
            'wifi_name' => 'nullable|string|max:255',
            'wifi_password' => 'nullable|string|max:255',
            'guide_title' => 'nullable|string|max:255',
            'guide_description' => 'nullable|string',
            'guide_pdf' => 'nullable|file|mimes:pdf|max:10240',
            'check_in_instructions' => 'nullable|string',
            'check_out_instructions' => 'nullable|string',
            'house_rules' => 'nullable|string',
            'emergency_instructions' => 'nullable|string',
            'tv_instructions' => 'nullable|string',
            'ac_instructions' => 'nullable|string',
            'safe_box_instructions' => 'nullable|string',
            'telephone_instructions' => 'nullable|string',
            'hot_water_instructions' => 'nullable|string',
            'reception_phone' => 'nullable|string|max:255',
            'room_service_phone' => 'nullable|string|max:255',
            'housekeeping_phone' => 'nullable|string|max:255',
            'emergency_phone' => 'nullable|string|max:255',
            'breakfast_information' => 'nullable|string',
            'restaurant_information' => 'nullable|string',
            'laundry_information' => 'nullable|string',
            'parking_information' => 'nullable|string',
            'notes' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $data['is_active'] = $request->has('is_active');

        if ($request->hasFile('guide_pdf')) {
            $path = $request->file('guide_pdf')->store('room_guides', 'public');
            $data['guide_pdf'] = $path;
        }

        $room->guestInformation()->updateOrCreate(
            ['room_id' => $room->id],
            $data
        );

        return redirect()->route('tenant.rooms.guest-info.edit', $room->id)
            ->with('success', 'Room guest information & directory updated successfully.');
    }

    public function storeDocument(Room $room, Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'document_type' => 'required|string|in:room_guide,tv_manual,ac_manual,safe_manual,menu,emergency,rules,other',
            'file' => 'required|file|mimes:pdf,doc,docx,png,jpg,jpeg|max:10240',
            'is_visible' => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
        ]);

        $filePath = $request->file('file')->store('room_documents', 'public');

        $room->documents()->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'document_type' => $data['document_type'],
            'file_path' => $filePath,
            'is_visible' => $request->has('is_visible'),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        return redirect()->route('tenant.rooms.guest-info.edit', $room->id)
            ->with('success', 'New room document uploaded successfully.');
    }

    public function destroyDocument(Room $room, RoomDocument $document)
    {
        if ($document->room_id !== $room->id) {
            abort(403);
        }

        if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();

        return redirect()->route('tenant.rooms.guest-info.edit', $room->id)
            ->with('success', 'Room document deleted successfully.');
    }
}
