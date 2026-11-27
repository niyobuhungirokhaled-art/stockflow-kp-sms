<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\CustomerProspect;
use App\Models\CustomerVisit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerVisitController extends Controller
{
    public function index(Request $request): View
    {
        $query = CustomerVisit::query()->with(['prospect', 'visitor'])->latest('visit_date')->latest();

        if ($request->filled('prospect')) {
            $query->where('customer_prospect_id', $request->prospect);
        }

        if ($request->filled('interest_level')) {
            $query->where('interest_level', $request->interest_level);
        }

        if ($request->filled('feedback_sentiment')) {
            $query->where('feedback_sentiment', $request->feedback_sentiment);
        }

        if ($request->filled('outcome')) {
            $query->where('outcome', $request->outcome);
        }

        if ($request->filled('from')) {
            $query->whereDate('visit_date', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('visit_date', '<=', $request->to);
        }

        if ($request->filled('follow_up_due')) {
            $query->whereNotNull('follow_up_date')
                ->whereDate('follow_up_date', '<=', $request->follow_up_due)
                ->whereNotIn('outcome', ['converted', 'not_interested']);
        }

        return view('superadmin.customer-visits.index', [
            'visits' => $query->paginate(20)->withQueryString(),
            'options' => self::options(),
            'prospects' => CustomerProspect::orderBy('shop_name')->get(['id', 'shop_name']),
        ]);
    }

    public function create(Request $request): View
    {
        return view('superadmin.customer-visits.create', [
            'visit' => null,
            'selectedProspect' => $request->integer('customer_prospect_id') ?: null,
            'prospects' => CustomerProspect::orderBy('shop_name')->get(['id', 'shop_name']),
            'options' => self::options(),
        ]);
    }

    public function store(Request $request, ?CustomerProspect $customerProspect = null): RedirectResponse
    {
        $validated = $this->validateVisit($request, $customerProspect);
        $validated['customer_prospect_id'] = $customerProspect?->id ?? $validated['customer_prospect_id'];
        $validated['visited_by'] = auth()->id();

        $visit = CustomerVisit::create($validated);
        $this->syncProspectStatus($visit);

        return redirect()->route('superadmin.customer-prospects.show', $visit->prospect)
            ->with('success', 'Customer visit recorded successfully.');
    }

    public function show(CustomerVisit $customerVisit): View
    {
        $customerVisit->load(['prospect', 'visitor']);

        return view('superadmin.customer-visits.show', [
            'visit' => $customerVisit,
        ]);
    }

    public function edit(CustomerVisit $customerVisit): View
    {
        return view('superadmin.customer-visits.edit', [
            'visit' => $customerVisit,
            'selectedProspect' => $customerVisit->customer_prospect_id,
            'prospects' => CustomerProspect::orderBy('shop_name')->get(['id', 'shop_name']),
            'options' => self::options(),
        ]);
    }

    public function update(Request $request, CustomerVisit $customerVisit): RedirectResponse
    {
        $customerVisit->update($this->validateVisit($request));
        $this->syncProspectStatus($customerVisit->fresh('prospect'));

        return redirect()->route('superadmin.customer-prospects.show', $customerVisit->prospect)
            ->with('success', 'Customer visit updated successfully.');
    }

    public function destroy(CustomerVisit $customerVisit): RedirectResponse
    {
        $prospect = $customerVisit->prospect;
        $customerVisit->delete();
        $this->recalculateProspectStatus($prospect);

        return redirect()->route('superadmin.customer-prospects.show', $prospect)
            ->with('success', 'Customer visit deleted successfully.');
    }

    public static function options(): array
    {
        return [
            'sentiments' => [
                'positive' => 'Positive',
                'neutral' => 'Neutral',
                'negative' => 'Negative',
            ],
            'interestLevels' => [
                'high' => 'High',
                'medium' => 'Medium',
                'low' => 'Low',
            ],
            'outcomes' => [
                'interested' => 'Interested',
                'demo_requested' => 'Demo Requested',
                'follow_up' => 'Follow Up',
                'converted' => 'Converted',
                'not_interested' => 'Not Interested',
            ],
        ];
    }

    public function validateVisit(Request $request, ?CustomerProspect $customerProspect = null): array
    {
        $prospectRule = $customerProspect ? 'nullable' : 'required|exists:customer_prospects,id';

        return $request->validate([
            'customer_prospect_id' => $prospectRule,
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180',
            'visit_date' => 'required|date',
            'feedback' => 'nullable|string',
            'feedback_sentiment' => 'required|in:positive,neutral,negative',
            'interest_level' => 'required|in:high,medium,low',
            'outcome' => 'required|in:interested,demo_requested,follow_up,converted,not_interested',
            'next_action' => 'nullable|string',
            'follow_up_date' => 'nullable|date|after_or_equal:visit_date',
        ]);
    }

    public function syncProspectStatus(CustomerVisit $visit): void
    {
        if ($visit->outcome === 'converted') {
            $visit->prospect->update(['status' => 'converted']);
            return;
        }

        if ($visit->outcome === 'not_interested') {
            $visit->prospect->update(['status' => 'not_interested']);
            return;
        }

        if (in_array($visit->outcome, ['interested', 'demo_requested', 'follow_up'], true)
            && !in_array($visit->prospect->status, ['converted', 'not_interested'], true)) {
            $visit->prospect->update(['status' => 'follow_up']);
        }
    }

    public function recalculateProspectStatus(CustomerProspect $prospect): void
    {
        $latestVisit = $prospect->visits()->latest('visit_date')->latest()->first();

        if (!$latestVisit && $prospect->status !== 'converted') {
            $prospect->update(['status' => 'new']);
            return;
        }

        if (!$latestVisit) {
            return;
        }

        if ($latestVisit->outcome === 'converted') {
            $prospect->update(['status' => 'converted']);
            return;
        }

        if ($latestVisit->outcome === 'not_interested') {
            $prospect->update(['status' => 'not_interested']);
            return;
        }

        if ($prospect->status !== 'converted') {
            $prospect->update(['status' => 'follow_up']);
        }
    }
}
