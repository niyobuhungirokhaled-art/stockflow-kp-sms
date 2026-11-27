<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class EventController extends Controller
{
    /**
     * Display a listing of the events.
     */
    public function index()
    {
        $business = auth()->user()->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $now = now();

        $upcomingEvents = Event::with('reservations')
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->where('end_time', '>=', $now)
            ->orderBy('start_time', 'asc')
            ->get();

        $pastEvents = Event::with('reservations')
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->where('end_time', '<', $now)
            ->orderBy('end_time', 'desc')
            ->paginate(10);

        return view('tenant.events.index', compact('upcomingEvents', 'pastEvents', 'now'));
    }

    /**
     * Store a newly created event in storage.
     */
    public function store(Request $request)
    {
        $business = auth()->user()->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $request->validate([
            'title' => 'required|string|max:255',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'description' => 'nullable|string',
            'banner_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:10240',
        ]);

        $bannerPath = null;
        if ($request->hasFile('banner_image')) {
            $bannerPath = $request->file('banner_image')->store('event_banners', 'public');
        }

        Event::create([
            'business_id' => $business->id,
            'branch_id' => $branchId,
            'title' => $request->title,
            'start_time' => Carbon::parse($request->start_time),
            'end_time' => Carbon::parse($request->end_time),
            'description' => $request->description,
            'banner_image' => $bannerPath,
        ]);

        return redirect()->route('tenant.events.index')->with('success', 'Event created successfully.');
    }

    /**
     * Update the specified event in storage.
     */
    public function update(Request $request, Event $event)
    {
        // Security check
        if ($event->business_id !== auth()->user()->business->id) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'description' => 'nullable|string',
            'banner_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:10240',
        ]);

        $data = [
            'title' => $request->title,
            'start_time' => Carbon::parse($request->start_time),
            'end_time' => Carbon::parse($request->end_time),
            'description' => $request->description,
        ];

        if ($request->hasFile('banner_image')) {
            // Delete old banner if exists
            if ($event->banner_image && Storage::disk('public')->exists($event->banner_image)) {
                Storage::disk('public')->delete($event->banner_image);
            }
            $data['banner_image'] = $request->file('banner_image')->store('event_banners', 'public');
        }

        $event->update($data);

        return redirect()->route('tenant.events.index')->with('success', 'Event updated successfully.');
    }

    /**
     * Remove the specified event from storage.
     */
    public function destroy(Event $event)
    {
        // Security check
        if ($event->business_id !== auth()->user()->business->id) {
            abort(403, 'Unauthorized action.');
        }

        // Check if there are existing reservations for this event
        if ($event->reservations()->count() > 0) {
            return redirect()->back()->with('error', 'Cannot delete this event because it has existing reservations.');
        }

        if ($event->banner_image && Storage::disk('public')->exists($event->banner_image)) {
            Storage::disk('public')->delete($event->banner_image);
        }

        $event->delete();

        return redirect()->route('tenant.events.index')->with('success', 'Event deleted successfully.');
    }
}
