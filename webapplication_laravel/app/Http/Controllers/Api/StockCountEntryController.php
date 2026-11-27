<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockCountEntry;
use App\Models\StockCountProject;
use App\Services\StockCount\OfflineSubmission;
use App\Services\StockCount\ProjectAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StockCountEntryController extends Controller
{
    public function __construct(private ProjectAccess $access, private OfflineSubmission $offline) {}

    public function index(Request $request, StockCountProject $project)
    {
        $this->access->authorize($request->user(), $project);

        $request->validate(['mine' => ['sometimes', 'boolean']]);

        $entries = $project->entries()
            ->with(['tempProduct:id,name,barcode,unit', 'officialProduct:id,name,barcode,unit_id', 'officialProduct.unit:id,name', 'user:id,name', 'zone:id,name'])
            ->when($request->boolean('mine'), fn ($q) => $q->where('user_id', $request->user()->id))
            ->orderByDesc('id')->paginate(50);
        $entries->getCollection()->transform(function ($entry) {
            $product = $entry->tempProduct ?? $entry->officialProduct;
            $entry->setAttribute('product_name', $product?->name);
            $entry->setAttribute('product_barcode', $product?->barcode);
            $entry->setAttribute('product_unit', $entry->tempProduct?->unit ?? $entry->officialProduct?->unit?->name);
            $entry->setAttribute('counter_name', $entry->user?->name);
            $entry->setAttribute('shelf_name', $entry->zone?->name);
            $entry->unsetRelation('user');
            $entry->unsetRelation('zone');
            $entry->unsetRelation('tempProduct');
            $entry->unsetRelation('officialProduct');

            return $entry;
        });

        return response()->json($entries);
    }

    public function store(Request $request, StockCountProject $project)
    {
        $member = $this->access->authorize($request->user(), $project, true);
        abort_unless($member->can_count, 403, 'Counting is disabled for this assignment.');
        $data = $request->validate([
            'uuid' => ['required', 'uuid'], 'temp_product_id' => ['nullable', 'integer', 'min:1'], 'official_product_id' => ['nullable', 'integer', 'min:1'],
            'device_id' => ['required', 'string', 'max:100'], 'zone_id' => ['nullable', 'integer', 'min:1'],
            'quantity' => ['required', 'regex:/^\d{1,12}(\.\d{1,3})?$/'], 'counted_at' => ['required', 'date', 'before_or_equal:now'],
            'user_id' => ['prohibited'], 'project_id' => ['prohibited'],
        ]);
        abort_unless(isset($data['temp_product_id']) xor isset($data['official_product_id']), 422, 'Exactly one product source is required.');
        $parts = explode('.', (string) $data['quantity']);
        $payload = [
            'temp_product_id' => isset($data['temp_product_id']) ? (int) $data['temp_product_id'] : null,
            'official_product_id' => isset($data['official_product_id']) ? (int) $data['official_product_id'] : null,
            'device_id' => $data['device_id'], 'zone_id' => isset($data['zone_id']) ? (int) $data['zone_id'] : null,
            'quantity' => (ltrim($parts[0], '0') ?: '0').'.'.str_pad($parts[1] ?? '', 3, '0'),
            'counted_at' => Carbon::parse($data['counted_at'])->utc()->format('Y-m-d H:i:s'),
        ];
        $hash = OfflineSubmission::hash($payload);
        [$entry, $replayed] = $this->offline->run(StockCountEntry::class, strtolower($data['uuid']), $project->id, $request->user()->id, $hash,
            function () use ($request, $project, $data, $payload, $hash) {
                $locked = $project->fresh();
                abort_unless($this->access->authorize($request->user(), $locked, true)->can_count, 403);
                if ($payload['temp_product_id']) {
                    $temp = $locked->tempProducts()->findOrFail($payload['temp_product_id']);
                    abort_if($temp->status === 'rejected', 409, 'Rejected product cannot be counted.');
                } else {
                    $this->access->official($locked, $payload['official_product_id']);
                }
                if ($payload['zone_id']) {
                    $locked->zones()->findOrFail($payload['zone_id']);
                }
                $assignment = $this->access->authorize($request->user(), $locked, true);
                $shelvesAssigned = DB::table('stock_count_shelf_assignments as sa')
                    ->join('stock_count_zones as z', 'z.id', '=', 'sa.zone_id')->where('z.project_id', $locked->id)->exists();
                if ($shelvesAssigned && $assignment->role !== 'supervisor') {
                    abort_unless(DB::table('stock_count_shelf_assignments')->where('zone_id', $payload['zone_id'])
                        ->where('project_member_id', $assignment->id)->exists(), 403, 'You can only count shelves assigned to you.');
                }

                return $locked->entries()->create($payload + ['uuid' => strtolower($data['uuid']), 'user_id' => $request->user()->id, 'submission_hash' => $hash]);
            });

        return response()->json(['data' => $entry, 'meta' => ['replayed' => $replayed]], $replayed ? 200 : 201);
    }

    public function totals(Request $request, StockCountProject $project)
    {
        $this->access->authorize($request->user(), $project);
        $official = 'COALESCE(e.official_product_id, t.stockflow_product_id)';
        $temp = "CASE WHEN {$official} IS NULL THEN e.temp_product_id ELSE NULL END";
        $base = DB::table('stock_count_entries as e')
            ->leftJoin('stock_count_temp_products as t', function ($join) {
                $join->on('t.id', '=', 'e.temp_product_id')->on('t.project_id', '=', 'e.project_id');
            })->where('e.project_id', $project->id);
        $columns = "{$temp} AS temp_product_id, {$official} AS official_product_id, SUM(e.quantity) AS quantity, COUNT(*) AS events";
        $totals = (clone $base)->selectRaw($columns)->groupByRaw("{$temp}, {$official}")
            ->orderBy('temp_product_id')->orderBy('official_product_id')->get();
        $zones = (clone $base)->selectRaw($columns.', e.zone_id, COUNT(DISTINCT e.user_id) AS counters')
            ->groupByRaw("{$temp}, {$official}, e.zone_id")
            ->orderBy('temp_product_id')->orderBy('official_product_id')->orderBy('zone_id')->get();
        $serialize = function ($row) {
            $row->quantity = (string) $row->quantity;

            return (array) $row;
        };

        return response()->json(['data' => [
            'totals' => $totals->map($serialize),
            'zones' => $zones->map(fn ($row) => $serialize($row) + ['needs_duplicate_review' => (int) $row->events > 1]),
        ]]);
    }
}
