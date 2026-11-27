<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\CustomerProspect;
use App\Models\CustomerVisit;
use App\Services\MshastraSmsService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class CustomerProspectController extends Controller
{
    public function index(Request $request): View
    {
        $query = CustomerProspect::query()
            ->with(['latestVisit.visitor'])
            ->withCount('visits');

        $this->applyFilters($query, $request);

        $prospects = $query->latest()->paginate(15)->withQueryString();
        $summary = $this->summary();
        $filterOptions = $this->filterOptions();

        return view('superadmin.customer-prospects.index', compact('prospects', 'summary', 'filterOptions'));
    }

    public function create(): View
    {
        return view('superadmin.customer-prospects.create', [
            'prospect' => null,
            'options' => $this->options(),
        ]);
    }

    public function sendSms(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'select_all' => ['required', 'boolean'],
            'prospect_ids' => ['required_if:select_all,0', 'array', 'min:1'],
            'prospect_ids.*' => ['integer', 'distinct', 'exists:customer_prospects,id'],
            'message' => ['required', 'string', 'max:1600'],
            'submission_token' => ['required', 'uuid'],
            'search' => ['nullable', 'string', 'max:255'],
            'area' => ['nullable', 'string', 'max:255'],
            'business_type' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:new,follow_up,converted,not_interested'],
            'interest_level' => ['nullable', 'in:high,medium,low'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'follow_up_due' => ['nullable', 'string', 'max:20', function ($attribute, $value, $fail) {
                if ($value !== 'overdue' && !validator(['date' => $value], ['date' => 'date_format:Y-m-d'])->passes()) {
                    $fail('Follow-up due must be a valid date or overdue.');
                }
            }],
        ]);

        $query = CustomerProspect::query();
        if ($request->boolean('select_all')) {
            $this->applyFilters($query, $request);
        } else {
            $query->whereIn('id', $data['prospect_ids']);
        }

        $phones = [];
        $skipped = 0;
        foreach ($query->orderBy('id')->cursor() as $prospect) {
            $phone = MshastraSmsService::formatPhoneNumber($prospect->owner_phone);
            if (!$phone || isset($phones[$phone])) {
                $skipped++;
                continue;
            }
            $phones[$phone] = $phone;
        }
        if (!$phones) {
            return back()->withErrors(['prospect_ids' => 'Hakuna namba halali za simu kwa wateja uliochagua.'])->withInput();
        }

        // A repeated browser submission must not send the same campaign twice.
        if (!Cache::add('prospect-sms:'.auth()->id().':'.$data['submission_token'], true, now()->addDay())) {
            return back()->withErrors(['message' => 'Ujumbe huu tayari uliwasilishwa. Angalia matokeo kabla ya kutuma tena.'])->withInput();
        }

        $reason = null;
        $report = null;
        $result = MshastraSmsService::sendSms(array_values($phones), $data['message'], $reason, $report);
        $accepted = $report['accepted'] ?? 0;
        $summary = "Mshastra imekubali SMS kwa namba {$accepted} kati ya ".count($phones).". Rekodi {$skipped} zimerukwa kwa namba isiyo halali au inayojirudia.";
        $redirect = redirect()->route('superadmin.customer-prospects.index', $request->only([
            'search', 'area', 'business_type', 'status', 'interest_level', 'from', 'to', 'follow_up_due',
        ]));
        if ($result === false) {
            return $redirect->with('sms_warning', $summary.' '.($reason ?? 'Baadhi ya matokeo hayajathibitishwa. Usitume kundi lote tena bila kuhakiki ili kuepuka ujumbe kurudiwa.'))
                ->withInput($request->only(['message', 'prospect_ids']));
        }

        return $redirect->with('success', $summary);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProspect($request);
        $validated['created_by'] = auth()->id();

        $prospect = CustomerProspect::create($validated);

        return redirect()->route('superadmin.customer-prospects.show', $prospect)
            ->with('success', 'Customer prospect created successfully.');
    }

    public function show(CustomerProspect $customerProspect): View
    {
        $customerProspect->load(['creator', 'visits.visitor']);
        $visits = $customerProspect->visits()
            ->with('visitor')
            ->latest('visit_date')
            ->latest()
            ->get();

        $sentimentCounts = $customerProspect->visits()
            ->select('feedback_sentiment', DB::raw('count(*) as total'))
            ->groupBy('feedback_sentiment')
            ->pluck('total', 'feedback_sentiment');

        return view('superadmin.customer-prospects.show', [
            'prospect' => $customerProspect,
            'visits' => $visits,
            'sentimentCounts' => $sentimentCounts,
            'visitOptions' => CustomerVisitController::options(),
        ]);
    }

    public function edit(CustomerProspect $customerProspect): View
    {
        return view('superadmin.customer-prospects.edit', [
            'prospect' => $customerProspect,
            'options' => $this->options(),
        ]);
    }

    public function update(Request $request, CustomerProspect $customerProspect): RedirectResponse
    {
        $customerProspect->update($this->validateProspect($request));

        return redirect()->route('superadmin.customer-prospects.show', $customerProspect)
            ->with('success', 'Customer prospect updated successfully.');
    }

    public function destroy(CustomerProspect $customerProspect): RedirectResponse
    {
        $customerProspect->delete();

        return redirect()->route('superadmin.customer-prospects.index')
            ->with('success', 'Customer prospect deleted successfully.');
    }

    private function applyFilters(Builder $query, Request $request): void
    {
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function (Builder $query) use ($search) {
                $query->where('shop_name', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%")
                    ->orWhere('owner_phone', 'like', "%{$search}%")
                    ->orWhere('owner_email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('area')) {
            $query->where('area_address', 'like', "%{$request->area}%");
        }

        if ($request->filled('business_type')) {
            $query->where('business_type', $request->business_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('interest_level')) {
            $query->whereHas('visits', fn (Builder $visit) => $visit->where('interest_level', $request->interest_level));
        }

        if ($request->filled('from')) {
            $query->whereHas('visits', fn (Builder $visit) => $visit->whereDate('visit_date', '>=', $request->from));
        }

        if ($request->filled('to')) {
            $query->whereHas('visits', fn (Builder $visit) => $visit->whereDate('visit_date', '<=', $request->to));
        }

        if ($request->filled('follow_up_due')) {
            $date = $request->follow_up_due === 'overdue' ? now()->toDateString() : $request->follow_up_due;
            $query->whereHas('visits', function (Builder $visit) use ($request, $date) {
                $operator = $request->follow_up_due === 'overdue' ? '<' : '<=';
                $visit->whereNotNull('follow_up_date')
                    ->whereDate('follow_up_date', $operator, $date)
                    ->whereNotIn('outcome', ['converted', 'not_interested']);
            });
        }
    }

    private function summary(): array
    {
        $total = CustomerProspect::has('visits')->count();
        $converted = CustomerProspect::where('status', 'converted')->count();
        $visitsThisMonth = CustomerVisit::whereBetween('visit_date', [
            Carbon::now()->startOfMonth()->toDateString(),
            Carbon::now()->endOfMonth()->toDateString(),
        ])->count();
        $overdueFollowUps = CustomerVisit::whereNotNull('follow_up_date')
            ->whereDate('follow_up_date', '<', now()->toDateString())
            ->whereNotIn('outcome', ['converted', 'not_interested'])
            ->count();

        $sentiments = CustomerVisit::select('feedback_sentiment', DB::raw('count(*) as total'))
            ->groupBy('feedback_sentiment')
            ->pluck('total', 'feedback_sentiment');

        return [
            'total' => $total,
            'visits_this_month' => $visitsThisMonth,
            'overdue_follow_ups' => $overdueFollowUps,
            'converted' => $converted,
            'conversion_rate' => $total > 0 ? round(($converted / $total) * 100, 1) : 0,
            'positive' => $sentiments->get('positive', 0),
            'neutral' => $sentiments->get('neutral', 0),
            'negative' => $sentiments->get('negative', 0),
        ];
    }

    public function validateProspect(Request $request): array
    {
        return $request->validate([
            'customer_name' => 'required|string|max:255',
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180',
            'shop_name' => 'required|string|max:255',
            'owner_name' => 'nullable|string|max:255',
            'owner_phone' => 'nullable|string|max:50',
            'owner_email' => 'nullable|email|max:255',
            'owner_role' => 'required|in:owner,manager,supervisor,other',
            'area_address' => 'nullable|string',
            'business_type' => 'nullable|string|max:255',
            'products_services' => 'nullable|string',
            'status' => 'required|in:new,follow_up,converted,not_interested',
        ]);
    }

    private function filterOptions(): array
    {
        return [
            'businessTypes' => CustomerProspect::whereNotNull('business_type')
                ->distinct()
                ->orderBy('business_type')
                ->pluck('business_type'),
            'statuses' => $this->options()['statuses'],
            'interestLevels' => CustomerVisitController::options()['interestLevels'],
        ];
    }

    private function options(): array
    {
        return [
            'ownerRoles' => [
                'owner' => 'Owner',
                'manager' => 'Manager',
                'supervisor' => 'Supervisor',
                'other' => 'Other',
            ],
            'statuses' => [
                'new' => 'New',
                'follow_up' => 'Follow Up',
                'converted' => 'Converted',
                'not_interested' => 'Not Interested',
            ],
        ];
    }
}
