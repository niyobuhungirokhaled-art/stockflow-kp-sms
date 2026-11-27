<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\{SalesLead, SalesLeadFollowUp};
use App\Services\Tenant\Leads\{LeadAccess, LeadService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SalesLeadController extends Controller
{
    public function __construct(private LeadAccess $access, private LeadService $service) {}
    private function json(Request $r): bool { return $r->is('api/*') || $r->expectsJson(); }
    private function record(Request $r, int $lead, string $action = 'view'): SalesLead
    {
        $this->access->authorize($r->user(), $action);
        return SalesLead::visibleTo($r->user())->findOrFail($lead);
    }
    private function summary($base): array
    {
        $total = (clone $base)->count();
        $won = (clone $base)->where('status', 'won')->count();
        return ['total_leads' => $total, 'won_leads' => $won,
            'pending_follow_ups' => SalesLeadFollowUp::whereIn('sales_lead_id', (clone $base)->select('id'))->whereNull('completed_at')->count(),
            'conversion_rate' => $total ? round($won * 100 / $total, 1) : 0];
    }
    public function index(Request $r)
    {
        $this->access->authorize($r->user());
        $filters = $r->validate([
            'search' => ['nullable', 'string', 'max:150'], 'status' => ['nullable', Rule::in(SalesLead::STATUSES)],
            'source' => ['nullable', Rule::in(SalesLead::SOURCES)], 'branch_id' => ['nullable', 'integer'],
            'assigned_to' => ['nullable', 'integer'], 'follow_up' => ['nullable', Rule::in(['due', 'upcoming'])],
        ]);
        $base = SalesLead::visibleTo($r->user());
        if (!empty($filters['branch_id'])) {
            abort_unless($this->service->branches($r->user())->whereKey($filters['branch_id'])->exists(), 403);
            $base->where('branch_id', $filters['branch_id']);
        }
        $stats = $this->summary($base);
        $leads = (clone $base)->with(['branch:id,name', 'assignee:id,name', 'nextFollowUp'])
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q->where('customer_name', 'like', '%'.$s.'%')->orWhere('phone', 'like', '%'.$s.'%')))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['source'] ?? null, fn ($q, $v) => $q->where('source', $v))
            ->when($filters['assigned_to'] ?? null, fn ($q, $v) => $q->where('assigned_to', $v))
            ->when($filters['follow_up'] ?? null, fn ($q, $v) => $q->whereHas('followUps', fn ($q) => $q->whereNull('completed_at')->where('scheduled_at', $v === 'due' ? '<=' : '>', now())))
            ->latest('id')->paginate(20)->withQueryString();
        if ($this->json($r)) return response()->json(['data' => $leads, 'dashboard' => $stats]);
        return view('tenant.leads.index', ['leads' => $leads, 'stats' => $stats, 'filters' => $filters,
            'branches' => $this->service->branches($r->user())->orderBy('name')->get(), 'access' => $this->access]);
    }
    public function dashboard(Request $r)
    {
        $this->access->authorize($r->user());
        return response()->json(['data' => $this->summary(SalesLead::visibleTo($r->user()))]);
    }
    public function options(Request $r)
    {
        $this->access->authorize($r->user());
        $data = $r->validate(['branch_id' => ['nullable', 'integer']]);
        return response()->json(['data' => $this->service->options($r->user(), $data['branch_id'] ?? null)]);
    }
    public function create(Request $r)
    {
        $this->access->authorize($r->user(), 'create');
        $data = $r->validate(['branch_id' => ['nullable', 'integer']]);
        $options = $this->service->options($r->user(), (int) old('branch_id', $data['branch_id'] ?? 0) ?: null);
        $lead = new SalesLead(['branch_id' => $options['branch_id'], 'source' => 'walk_in', 'status' => 'new', 'estimated_value' => 0]);
        $lead->setRelation('items', collect());
        return view('tenant.leads.form', compact('lead', 'options'));
    }
    public function edit(Request $r, int $lead)
    {
        $lead = $this->record($r, $lead, 'edit')->load('items');
        abort_if($lead->converted_at, 422, __('leads.already_converted'));
        $options = $this->service->options($r->user(), $lead->branch_id);
        return view('tenant.leads.form', compact('lead', 'options'));
    }
    public function store(Request $r)
    {
        $lead = $this->service->save($r->user(), $r->all());
        return $this->json($r) ? response()->json(['data' => $lead], 201)
            : redirect()->route('tenant.leads.show', $lead)->with('success', __('leads.created'));
    }
    public function update(Request $r, int $lead)
    {
        $lead = $this->service->save($r->user(), $r->all(), $this->record($r, $lead, 'edit'));
        return $this->json($r) ? response()->json(['data' => $lead])
            : redirect()->route('tenant.leads.show', $lead)->with('success', __('leads.updated'));
    }
    public function show(Request $r, int $lead)
    {
        $lead = $this->record($r, $lead)->load(['items', 'branch:id,name', 'assignee:id,name', 'creator:id,name', 'sale:id,sale_no,sale_status,payment_status,total']);
        $activities = $lead->activities()->with('creator:id,name')->paginate(20);
        $followUps = $lead->followUps()->orderByRaw('completed_at IS NOT NULL')->get();
        if ($this->json($r)) return response()->json(['data' => $lead, 'activities' => $activities, 'follow_ups' => $followUps,
            'can_edit' => $this->access->allows($r->user(), 'edit'), 'can_convert' => $this->access->canConvert($r->user())]);
        return view('tenant.leads.show', ['lead' => $lead, 'activities' => $activities, 'followUps' => $followUps, 'access' => $this->access]);
    }
    public function destroy(Request $r, int $lead)
    {
        $lead = $this->record($r, $lead, 'delete');
        abort_if($lead->converted_at, 422, __('leads.already_converted'));
        $lead->delete();
        return $this->json($r) ? response()->json(['message' => __('leads.deleted')])
            : redirect()->route('tenant.leads.index')->with('success', __('leads.deleted'));
    }
    public function status(Request $r, int $lead)
    {
        $lead = $this->record($r, $lead, 'edit');
        $data = $r->validate(['status' => ['required', Rule::in(SalesLead::STATUSES)]]);
        DB::transaction(function () use ($r, $lead, $data) {
            $lead = SalesLead::visibleTo($r->user())->lockForUpdate()->findOrFail($lead->id);
            $sale = $lead->sale;
            if ($sale && $sale->sale_status !== 'proforma' && $data['status'] !== 'won') {
                throw \Illuminate\Validation\ValidationException::withMessages(['status' => __('leads.sale_status_fixed')]);
            }
            if ($lead->status === $data['status']) return;
            $lead->update($data);
            if (in_array($lead->status, ['won', 'lost'])) $lead->followUps()->whereNull('completed_at')->update(['completed_at' => now()]);
            $this->service->activity($lead, $r->user(), 'system', __('leads.status_changed', ['status' => __('leads.'.$lead->status)]));
        });
        return $this->json($r) ? response()->json(['data' => $lead->fresh()]) : back()->with('success', __('leads.updated'));
    }

    public function activity(Request $r, int $lead)
    {
        $lead = $this->record($r, $lead, 'edit');
        $data = $r->validate(['type' => ['required', Rule::in(['call', 'whatsapp', 'message', 'note', 'meeting'])],
            'body' => ['required', 'string', 'max:5000', 'regex:/\S/u']]);
        $this->service->activity($lead, $r->user(), $data['type'], $data['body']);
        return $this->json($r) ? response()->json(['message' => __('leads.activity_saved')], 201) : back()->with('success', __('leads.activity_saved'));
    }
    public function activities(Request $r, int $lead)
    {
        $lead = $this->record($r, $lead);
        return response()->json(['data' => $lead->activities()->with('creator:id,name')->paginate(30)]);
    }
    public function followUps(Request $r)
    {
        $this->access->authorize($r->user());
        $r->validate(['due' => ['nullable', 'boolean']]);
        return response()->json(['data' => SalesLeadFollowUp::whereIn('sales_lead_id', SalesLead::visibleTo($r->user())->select('id'))
            ->whereNull('completed_at')->when($r->boolean('due'), fn ($q) => $q->where('scheduled_at', '<=', now()))
            ->with('lead:id,customer_name,phone,branch_id')->orderBy('scheduled_at')->paginate(30)]);
    }
    public function schedule(Request $r, int $lead)
    {
        $lead = $this->record($r, $lead, 'edit');
        abort_if(in_array($lead->status, ['won', 'lost']), 422, __('leads.closed_follow_up'));
        $data = $r->validate(['type' => ['required', Rule::in(['call', 'whatsapp', 'follow_up'])],
            'scheduled_at' => ['required', 'date', 'after_or_equal:now'], 'notes' => ['nullable', 'string', 'max:2000']]);
        $followUp = DB::transaction(function () use ($r, $lead, $data) {
            $followUp = $lead->followUps()->create($data + ['created_by' => $r->user()->id]);
            $this->service->activity($lead, $r->user(), 'system', __('leads.follow_up_scheduled', ['date' => $followUp->scheduled_at->format('d M Y H:i')]));
            return $followUp;
        });
        return $this->json($r) ? response()->json(['data' => $followUp], 201) : back()->with('success', __('leads.follow_up_saved'));
    }
    public function completeFollowUp(Request $r, int $lead, int $followUp)
    {
        $lead = $this->record($r, $lead, 'edit');
        DB::transaction(function () use ($r, $lead, $followUp) {
            $followUp = $lead->followUps()->lockForUpdate()->findOrFail($followUp);
            if ($followUp->completed_at) return;
            $followUp->update(['completed_at' => now()]);
            $this->service->activity($lead, $r->user(), 'system', __('leads.follow_up_completed'));
        });
        return $this->json($r) ? response()->json(['message' => __('leads.follow_up_completed')]) : back()->with('success', __('leads.follow_up_completed'));
    }
    public function convert(Request $r, int $lead)
    {
        $sale = $this->service->convert($r->user(), $this->record($r, $lead, 'edit'), $r->all());
        return $this->json($r) ? response()->json(['data' => $sale, 'sale_url' => route('tenant.sales.show', $sale)])
            : redirect()->route('tenant.leads.show', $lead)->with('success', __('leads.converted_activity', ['no' => $sale->sale_no]));
    }
}
