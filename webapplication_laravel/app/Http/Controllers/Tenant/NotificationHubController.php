<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Models\ReservationHotel;
use Illuminate\Http\Request;

class NotificationHubController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $businessId = $business?->id;
        $branchId = session('branch_id', $user->branch_id ?? $business?->branches()?->first()?->id);

        $totalUnreadCount = $user->unreadNotifications()->count();

        // Room service / Service requests counts
        $pendingRoomServiceCount = ServiceRequest::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->where('status', 'pending')
            ->count();

        $urgentRoomServiceCount = ServiceRequest::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereIn('priority', ['urgent', 'high'])
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->count();

        // Hotel Reservations counts & list
        $pendingReservationCount = ReservationHotel::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->where('status', 'pending')
            ->count();

        $hotelReservations = ReservationHotel::with('guest')
            ->where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->where('status', 'pending')
            ->latest()
            ->get();

        $notifications = $user->notifications()->latest()->paginate(20);

        return view('tenant.notifications.index', compact(
            'totalUnreadCount',
            'pendingRoomServiceCount',
            'urgentRoomServiceCount',
            'pendingReservationCount',
            'hotelReservations',
            'notifications'
        ));
    }

    public function markAllRead(Request $request)
    {
        auth()->user()->unreadNotifications->markAsRead();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Taarifa zote zimetiwa alama ya kusomwa.']);
        }

        return redirect()->back()->with('success', 'Taarifa zote zimetiwa alama ya kusomwa kikamilifu!');
    }

    public function markRead(Request $request, $id)
    {
        $notification = auth()->user()->notifications()->where('id', $id)->first();
        if ($notification) {
            $notification->markAsRead();
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back()->with('success', 'Taarifa imetiwa alama ya kusomwa.');
    }

    public function clearAllRead(Request $request)
    {
        auth()->user()->readNotifications()->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Taarifa zilizosomwa zimefutwa.']);
        }

        return redirect()->back()->with('success', 'Taarifa zilizosomwa zimefutwa kikamilifu!');
    }
}
