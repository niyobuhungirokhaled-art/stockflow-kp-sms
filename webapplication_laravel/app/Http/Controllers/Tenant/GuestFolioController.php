<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\GuestFolio;
use Illuminate\Http\Request;

class GuestFolioController extends Controller
{
    /**
     * Display a listing of Guest Folios.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() 
            && !$user->hasPermission('view_checkins') 
            && !$user->hasPermission('manage_checkins') 
            && !$user->hasPermission('manage_reservations')
            && !$user->hasPermission('view_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()?->id;

        $query = GuestFolio::with(['guest', 'checkIn.room', 'reservation', 'creator'])
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId);

        // Search filter (folio_number, guest name, booking number, room number)
        if ($request->filled('search')) {
            $search = trim($request->get('search'));
            $query->where(function ($q) use ($search) {
                $q->where('folio_number', 'like', "%{$search}%")
                  ->orWhereHas('guest', function ($gQ) use ($search) {
                      $gQ->where('full_name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  })
                  ->orWhereHas('reservation', function ($rQ) use ($search) {
                      $rQ->where('booking_number', 'like', "%{$search}%");
                  })
                  ->orWhereHas('checkIn.room', function ($roomQ) use ($search) {
                      $roomQ->where('room_number', 'like', "%{$search}%");
                  });
            });
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        // Summary Stats
        $baseStatsQuery = GuestFolio::where('business_id', $business->id)->where('branch_id', $branchId);
        $totalFolios = (clone $baseStatsQuery)->count();
        $openFolios = (clone $baseStatsQuery)->where('status', GuestFolio::STATUS_OPEN)->count();
        $totalCharges = (clone $baseStatsQuery)->sum('charges_total');
        $totalBalance = (clone $baseStatsQuery)->where('status', GuestFolio::STATUS_OPEN)->sum('balance_due');

        $folios = $query->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('tenant.guest-folios.index', compact(
            'folios',
            'totalFolios',
            'openFolios',
            'totalCharges',
            'totalBalance'
        ));
    }

    /**
     * Display the specified Guest Folio details.
     */
    public function show(GuestFolio $guestFolio)
    {
        $user = auth()->user();
        if ($guestFolio->business_id !== $user->business->id) {
            abort(403, 'Unauthorized access.');
        }

        $guestFolio->load([
            'business',
            'branch',
            'guest',
            'checkIn.room.roomType',
            'checkIn.checkedInBy',
            'reservation',
            'creator',
            'closedBy',
            'items' => function ($q) {
                $q->orderBy('created_at', 'asc');
            },
            'items.room',
            'items.postedBy',
            'items.voidedBy',
            'paymentAllocations' => function ($q) {
                $q->orderBy('payment_date', 'asc');
            },
            'paymentAllocations.receiver',
            'paymentAllocations.voidedBy',
        ]);

        return view('tenant.guest-folios.show', compact('guestFolio'));
    }

    /**
     * Export / Print Guest Folio as a PDF document.
     */
    public function downloadPdf(GuestFolio $guestFolio)
    {
        $user = auth()->user();
        if ($guestFolio->business_id !== $user->business->id) {
            abort(403, 'Unauthorized access.');
        }

        $guestFolio->load([
            'business',
            'branch',
            'guest',
            'checkIn.room.roomType',
            'reservation',
            'creator',
            'items' => function ($q) {
                $q->where('status', '!=', \App\Models\GuestFolioItem::STATUS_VOIDED)->orderBy('created_at', 'asc');
            },
            'items.room',
            'paymentAllocations' => function ($q) {
                $q->where('status', '!=', 'voided')->orderBy('payment_date', 'asc');
            },
        ]);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('tenant.guest-folios.pdf', compact('guestFolio'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream("GuestFolio_{$guestFolio->folio_number}.pdf");
    }

    /**
     * Receive and record a payment allocation for a Guest Folio.
     */
    public function storePayment(Request $request, GuestFolio $guestFolio, \App\Services\GuestFolioPaymentService $paymentService)
    {
        $user = auth()->user();
        if ($guestFolio->business_id !== $user->business->id) {
            abort(403, 'Unauthorized access.');
        }

        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_checkins') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'amount' => 'required|numeric|gt:0',
            'payment_method' => 'required|string',
            'reference_number' => 'nullable|string|max:100',
            'payment_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'provider' => 'nullable|string',
            'payer_phone' => 'nullable|string',
        ]);

        $metadata = null;
        if ($request->filled('provider') || $request->filled('payer_phone')) {
            $metadata = array_filter([
                'provider' => $request->get('provider'),
                'payer_phone' => $request->get('payer_phone'),
            ]);
        }

        try {
            $paymentService->recordPayment($guestFolio, [
                'amount' => $request->get('amount'),
                'payment_method' => $request->get('payment_method'),
                'reference_number' => $request->get('reference_number'),
                'payment_date' => $request->get('payment_date') ?? now(),
                'notes' => $request->get('notes'),
                'metadata' => $metadata,
            ], $user->id);

            return redirect()->back()->with('success', 'Payment of ' . number_format($request->amount, 2) . ' ' . $guestFolio->currency . ' received and allocated successfully.');
        } catch (\Illuminate\Database\QueryException $e) {
            $msg = str_contains($e->getMessage(), 'Duplicate entry')
                ? 'A payment with this reference number has already been recorded.'
                : 'Database error while processing payment allocation.';
            return redirect()->back()->withInput()->with('error', $msg);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Void a payment allocation for a Guest Folio.
     */
    public function voidPayment(Request $request, \App\Models\GuestFolioPaymentAllocation $allocation, \App\Services\GuestFolioPaymentService $paymentService)
    {
        $user = auth()->user();
        if ($allocation->business_id !== $user->business->id) {
            abort(403, 'Unauthorized access.');
        }

        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_checkins') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'void_reason' => 'required|string|max:255',
        ]);

        try {
            $paymentService->voidAllocation($allocation, $request->get('void_reason'), $user->id);
            return redirect()->back()->with('success', 'Payment allocation voided successfully.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Post a manual service or order charge to a Guest Folio.
     */
    public function storeCharge(Request $request, GuestFolio $guestFolio, \App\Services\GuestFolioPostingService $postingService)
    {
        $user = auth()->user();
        if ($guestFolio->business_id !== $user->business->id) {
            abort(403, 'Unauthorized access.');
        }

        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_checkins') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'description' => 'required|string|max:255',
            'category' => 'required|string',
            'quantity' => 'required|numeric|gt:0',
            'unit_price' => 'required|numeric|gte:0',
            'service_date' => 'nullable|date',
        ]);

        try {
            $postingService->postCharge($guestFolio, [
                'category' => $request->get('category'),
                'description' => $request->get('description'),
                'quantity' => (float)$request->get('quantity', 1),
                'unit_price' => (float)$request->get('unit_price', 0),
                'total_amount' => (float)$request->get('quantity', 1) * (float)$request->get('unit_price', 0),
                'service_date' => $request->get('service_date') ?? now()->toDateString(),
            ], $user->id);

            return redirect()->back()->with('success', 'Manual service/order charge of ' . number_format((float)$request->get('quantity', 1) * (float)$request->get('unit_price', 0), 2) . ' ' . $guestFolio->currency . ' posted to Guest Folio successfully.');
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }
}
