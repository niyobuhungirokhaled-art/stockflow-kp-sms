<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockCountProject;
use App\Models\StockCountTeamMember;
use App\Services\StockCount\ProjectAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StockCountProjectController extends Controller
{
    public function __construct(private ProjectAccess $access) {}

    public function index(Request $request)
    {
        $team = $this->access->team($request->user());

        $projects = StockCountProject::whereHas('members', fn ($q) => $q->where('team_member_id', $team->id))
            ->withCount('entries')->orderByDesc('id')->paginate(30);
        $projects->getCollection()->transform(fn ($project) => $this->present($project, $team->id));

        return response()->json($projects);
    }

    public function store(Request $request)
    {
        $team = $this->access->team($request->user());
        abort_unless(in_array($team->role, ['admin', 'supervisor'], true), 403, 'Counting administrator or supervisor required to create projects.');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('business_id', $request->input('business_id'))],
        ]);
        $project = DB::transaction(function () use ($data, $request, $team) {
            $project = StockCountProject::create($data + ['created_by' => $request->user()->id, 'status' => 'active']);
            $project->members()->create(['team_member_id' => $team->id, 'role' => 'supervisor']);

            return $project;
        });

        return response()->json(['data' => $project], 201);
    }

    public function show(Request $request, StockCountProject $project)
    {
        $this->access->authorize($request->user(), $project);
        $team = $this->access->team($request->user());
        $data = $this->present($project->loadCount('entries'), $team->id);
        $data['zones'] = $project->zones()->get();
        $assignments = DB::table('stock_count_shelf_assignments as sa')
            ->join('stock_count_project_members as pm', 'pm.id', '=', 'sa.project_member_id')
            ->where('pm.project_id', $project->id)->get(['sa.zone_id', 'pm.team_member_id']);
        $data['shelf_assignments_enabled'] = $assignments->isNotEmpty();
        foreach ($data['zones'] as $zone) {
            $zone->setAttribute('assigned_team_member_ids', $assignments->where('zone_id', $zone->id)->pluck('team_member_id')->values());
            $zone->setAttribute('assigned_to_me', $assignments->where('zone_id', $zone->id)->contains('team_member_id', $team->id));
        }
        $data['can_manage_shelves'] = $project->status === 'active'
            && ($data['my_assignment']['role'] ?? null) === 'supervisor'
            && in_array($team->role, ['admin', 'supervisor'], true);
        $data['members'] = DB::table('stock_count_project_members as pm')
            ->join('stock_count_team_members as tm', 'tm.id', '=', 'pm.team_member_id')
            ->join('users as u', 'u.id', '=', 'tm.user_id')->where('pm.project_id', $project->id)
            ->select(['pm.team_member_id', 'pm.role', 'pm.can_create_products', 'pm.can_edit_products', 'pm.can_count', 'u.name', 'tm.employee_code', 'tm.status', 'tm.role as team_role'])->orderBy('u.name')->get();

        return response()->json(['data' => $data]);
    }

    public function update(Request $request, StockCountProject $project)
    {
        $this->access->supervisor($request->user(), $project);
        $data = $request->validate(['name' => ['sometimes', 'required', 'string', 'max:255'], 'status' => ['sometimes', Rule::in(['active', 'closed'])]]);
        DB::transaction(function () use ($request, $project, $data) {
            $locked = StockCountProject::whereKey($project->id)->lockForUpdate()->firstOrFail();
            $this->access->supervisor($request->user(), $locked);
            $locked->update($data);
        });

        return response()->json(['data' => $project->fresh()]);
    }

    public function assign(Request $request, StockCountProject $project)
    {
        $this->access->supervisor($request->user(), $project, true);
        $data = $request->validate([
            'team_member_id' => ['required', 'integer', 'exists:stock_count_team_members,id'],
            'role' => ['required', Rule::in(['supervisor', 'counter'])],
            'can_create_products' => ['sometimes', 'boolean'], 'can_edit_products' => ['sometimes', 'boolean'], 'can_count' => ['sometimes', 'boolean'],
        ]);
        $assignment = DB::transaction(function () use ($project, $request, $data) {
            $locked = StockCountProject::whereKey($project->id)->lockForUpdate()->firstOrFail();
            $this->access->supervisor($request->user(), $locked, true);
            $team = StockCountTeamMember::whereKey($data['team_member_id'])->where('status', 'active')
                ->whereHas('user', fn ($q) => $q->where('status', 'active'))->firstOrFail();
            abort_if($data['role'] === 'supervisor' && ! in_array($team->role, ['admin', 'supervisor'], true), 422, 'Team role must allow supervision.');
            abort_if((int) $team->user_id === (int) $request->user()->id && $data['role'] !== 'supervisor', 422, 'Cannot demote your own project supervision.');

            return $locked->members()->updateOrCreate(['team_member_id' => $team->id], $data);
        });

        return response()->json(['data' => $assignment]);
    }

    public function zone(Request $request, StockCountProject $project)
    {
        $this->access->supervisor($request->user(), $project, true);
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);
        $zone = DB::transaction(function () use ($project, $request, $data) {
            $locked = StockCountProject::whereKey($project->id)->lockForUpdate()->firstOrFail();
            $this->access->supervisor($request->user(), $locked, true);

            return $locked->zones()->firstOrCreate($data);
        });

        return response()->json(['data' => $zone], $zone->wasRecentlyCreated ? 201 : 200);
    }

    public function assignZone(Request $request, StockCountProject $project, int $zone)
    {
        $this->access->supervisor($request->user(), $project, true);
        $data = $request->validate(['team_member_ids' => ['present', 'array'], 'team_member_ids.*' => ['required', 'integer', 'distinct']]);
        DB::transaction(function () use ($request, $project, $zone, $data) {
            $locked = StockCountProject::whereKey($project->id)->lockForUpdate()->firstOrFail();
            $this->access->supervisor($request->user(), $locked, true);
            $locked->zones()->findOrFail($zone);
            $members = $locked->members()->whereIn('team_member_id', $data['team_member_ids'])
                ->whereHas('teamMember', fn ($q) => $q->where('status', 'active'))->get();
            abort_unless($members->count() === count($data['team_member_ids']), 422, 'Select active members assigned to this project.');
            DB::table('stock_count_shelf_assignments')->where('zone_id', $zone)->delete();
            foreach ($members as $member) {
                DB::table('stock_count_shelf_assignments')->insert(['zone_id' => $zone, 'project_member_id' => $member->id]);
            }
        });

        return response()->json(['message' => 'Shelf assignments saved.']);
    }

    public function updateZone(Request $request, StockCountProject $project, int $zone)
    {
        $this->access->supervisor($request->user(), $project, true);
        $data = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('stock_count_zones', 'name')->where('project_id', $project->id)->ignore($zone)]]);
        $shelf = DB::transaction(function () use ($request, $project, $zone, $data) {
            $locked = StockCountProject::whereKey($project->id)->lockForUpdate()->firstOrFail();
            $this->access->supervisor($request->user(), $locked, true);
            $shelf = $locked->zones()->findOrFail($zone);
            $shelf->update($data);

            return $shelf;
        });

        return response()->json(['data' => $shelf]);
    }

    public function options(Request $request)
    {
        $team = $this->access->team($request->user());
        abort_unless(in_array($team->role, ['admin', 'supervisor'], true), 403);
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        // Internal counting supervisors need client selectors, not tenant credentials.
        $businesses = DB::table('businesses')->select('id', 'name')
            ->when($data['search'] ?? null, fn ($q, $search) => $q->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')->paginate(50);
        $branches = DB::table('branches')->whereIn('business_id', $businesses->getCollection()->pluck('id'))
            ->select('id', 'business_id', 'name')->orderBy('name')->get()->groupBy('business_id');
        $businesses->getCollection()->transform(function ($business) use ($branches) {
            $business->branches = $branches->get($business->id, collect())->values();

            return $business;
        });

        return response()->json($businesses);
    }

    public function teamOptions(Request $request, StockCountProject $project)
    {
        $this->access->supervisor($request->user(), $project);
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $members = DB::table('stock_count_team_members as tm')->join('users as u', 'u.id', '=', 'tm.user_id')
            ->where('tm.status', 'active')->where('u.status', 'active')
            ->select('tm.id', 'tm.role', 'tm.employee_code', 'u.name')
            ->when($data['search'] ?? null, fn ($q, $search) => $q->where(fn ($q) => $q->where('u.name', 'like', '%'.$search.'%')->orWhere('tm.employee_code', 'like', '%'.$search.'%')))
            ->orderBy('u.name')->paginate(50);

        return response()->json($members);
    }

    private function present(StockCountProject $project, int $teamId): array
    {
        $data = $project->toArray();
        $data['business_name'] = DB::table('businesses')->where('id', $project->business_id)->value('name');
        $data['branch_name'] = DB::table('branches')->where('id', $project->branch_id)->value('name');
        $data['my_assignment'] = $project->members()->where('team_member_id', $teamId)->first();

        return $data;
    }

    public function summary(Request $request, StockCountProject $project)
    {
        $this->access->authorize($request->user(), $project);
        $official = 'COALESCE(e.official_product_id, t.stockflow_product_id)';
        $temp = "CASE WHEN {$official} IS NULL THEN e.temp_product_id ELSE NULL END";
        $products = DB::table('stock_count_entries as e')
            ->leftJoin('stock_count_temp_products as t', function ($join) {
                $join->on('t.id', '=', 'e.temp_product_id')->on('t.project_id', '=', 'e.project_id');
            })->leftJoin('products as o', 'o.id', '=', DB::raw($official))
            ->where('e.project_id', $project->id)
            ->selectRaw("{$temp} AS temp_product_id, {$official} AS official_product_id, COALESCE(o.name, t.name) AS name, SUM(e.quantity) AS quantity, COUNT(*) AS events")
            ->groupByRaw("{$temp}, {$official}, COALESCE(o.name, t.name)")->get();
        $keys = $project->tempProducts()->get(['id', 'stockflow_product_id'])->map(fn ($p) => $p->stockflow_product_id ? 'o:'.$p->stockflow_product_id : 't:'.$p->id);
        $countedKeys = $products->map(fn ($p) => $p->official_product_id ? 'o:'.$p->official_product_id : 't:'.$p->temp_product_id);
        $members = DB::table('stock_count_entries as e')->join('users as u', 'u.id', '=', 'e.user_id')
            ->where('e.project_id', $project->id)->selectRaw('e.user_id, u.name, COUNT(*) AS events, SUM(e.quantity) AS quantity')
            ->groupBy('e.user_id', 'u.name')->orderByDesc('events')->get();
        $quantity = (string) ($project->entries()->sum('quantity') ?? '0');
        $total = $keys->merge($countedKeys)->unique()->count();

        return response()->json(['data' => [
            'total_products' => $total, 'counted_products' => $countedKeys->unique()->count(),
            'total_quantity' => $quantity, 'events' => (int) $project->entries()->count(),
            'progress' => $total ? round($countedKeys->unique()->count() / $total * 100) : 0,
            'products' => $products->map(function ($row) {
                $row->quantity = (string) $row->quantity;

                return $row;
            }),
            'members' => $members->map(function ($row) {
                $row->quantity = (string) $row->quantity;

                return $row;
            }),
        ]]);
    }
}
