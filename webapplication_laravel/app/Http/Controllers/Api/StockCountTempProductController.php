<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockCountProductEvent;
use App\Models\StockCountProject;
use App\Models\StockCountTempProduct;
use App\Services\StockCount\OfflineSubmission;
use App\Services\StockCount\ProductMatching;
use App\Services\StockCount\ProductPayload;
use App\Services\StockCount\ProjectAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StockCountTempProductController extends Controller
{
    public function __construct(private ProjectAccess $access, private OfflineSubmission $offline, private ProductMatching $matching) {}

    public function index(Request $request, StockCountProject $project)
    {
        $this->access->authorize($request->user(), $project);
        $filters = $request->validate(['status' => ['nullable', Rule::in(['pending', 'matched', 'approved', 'rejected'])], 'search' => ['nullable', 'string', 'max:255']]);

        return response()->json($project->tempProducts()
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['search'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$term.'%')->orWhere('barcode', 'like', '%'.$term.'%')->orWhere('sku', 'like', '%'.$term.'%')))
            ->orderByDesc('id')->paginate(30));
    }

    public function store(Request $request, StockCountProject $project)
    {
        $assignment = $this->access->authorize($request->user(), $project, true);
        abort_unless($assignment->can_create_products, 403, 'Product creation is disabled for this assignment.');
        $data = $request->validate(ProductPayload::rules());
        $payload = ProductPayload::canonical($data);
        $hash = OfflineSubmission::hash($payload);
        [$product, $replayed] = $this->offline->run(StockCountTempProduct::class, strtolower($data['uuid']), $project->id, $request->user()->id, $hash,
            function () use ($project, $request, $payload, $data, $hash) {
                $locked = $project->fresh();
                $assignment = $this->access->authorize($request->user(), $locked, true);
                abort_unless($assignment->can_create_products, 403);
                $product = $locked->tempProducts()->create($payload + ['uuid' => strtolower($data['uuid']), 'created_by' => $request->user()->id, 'submission_hash' => $hash]);
                $this->audit($product, $request, 'created', null);

                return $product->fresh();
            });

        return response()->json(['data' => $product, 'meta' => ['replayed' => $replayed]], $replayed ? 200 : 201);
    }

    public function show(Request $request, StockCountProject $project, int $product)
    {
        $this->access->authorize($request->user(), $project);

        return response()->json(['data' => $project->tempProducts()->findOrFail($product)->load('events')]);
    }

    public function update(Request $request, StockCountProject $project, int $product)
    {
        $this->access->authorize($request->user(), $project, true);
        $payload = ProductPayload::canonical($request->validate(ProductPayload::rules(false)), false);
        $product = $this->mutate($request, $project, $product, function ($temp, $locked) use ($request, $payload) {
            $assignment = $this->access->authorize($request->user(), $locked, true);
            abort_unless($assignment->can_edit_products, 403);
            if ((int) $temp->created_by !== (int) $request->user()->id) {
                $this->access->supervisor($request->user(), $locked, true);
            }
            abort_unless($temp->status === 'pending', 409, 'Only pending products may be edited.');
            $before = $temp->toArray();
            $temp->update($payload);
            $this->audit($temp, $request, 'updated', $before);
        });

        return response()->json(['data' => $product]);
    }

    public function matches(Request $request, StockCountProject $project, int $product)
    {
        $this->access->supervisor($request->user(), $project);

        return response()->json(['data' => $this->matching->candidates($project, $project->tempProducts()->findOrFail($product))]);
    }

    public function match(Request $request, StockCountProject $project, int $product)
    {
        $this->access->supervisor($request->user(), $project, true);
        $data = $request->validate(['stockflow_product_id' => ['required', 'integer']]);
        $product = $this->mutate($request, $project, $product, function ($temp, $locked) use ($request, $data) {
            $this->access->supervisor($request->user(), $locked, true);
            $official = $this->access->official($locked, $data['stockflow_product_id']);
            if ($temp->status === 'matched' && (int) $temp->stockflow_product_id === (int) $official->id) {
                return;
            }
            abort_unless($temp->status === 'pending', 409, 'Only pending products may be matched.');
            $before = $temp->toArray();
            $temp->update(['stockflow_product_id' => $official->id, 'status' => 'matched', 'matched_by' => $request->user()->id, 'matched_at' => now()]);
            $this->audit($temp, $request, 'matched', $before);
        });

        return response()->json(['data' => $product]);
    }

    public function approve(Request $request, StockCountProject $project, int $product)
    {
        $this->access->supervisor($request->user(), $project, true);
        $product = $this->mutate($request, $project, $product, function ($temp, $locked) use ($request) {
            $this->access->supervisor($request->user(), $locked, true);
            if ($temp->status === 'approved') {
                return;
            }
            abort_unless(in_array($temp->status, ['pending', 'matched'], true), 409, 'Product cannot be approved from this state.');
            if ($temp->stockflow_product_id) {
                $this->access->official($locked, $temp->stockflow_product_id);
            } else {
                $matches = $this->matching->candidates($locked, $temp);
                if ($matches) {
                    abort(response()->json(['message' => 'Review and explicitly match existing catalog candidates before approval.', 'matches' => $matches], 409));
                }
            }
            $before = $temp->toArray();
            $temp->update(['status' => 'approved', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
            $this->audit($temp, $request, 'approved', $before);
        });

        return response()->json(['data' => $product]);
    }

    public function reject(Request $request, StockCountProject $project, int $product)
    {
        $this->access->supervisor($request->user(), $project, true);
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $product = $this->mutate($request, $project, $product, function ($temp, $locked) use ($request, $data) {
            $this->access->supervisor($request->user(), $locked, true);
            abort_unless(in_array($temp->status, ['pending', 'matched'], true), 409, 'Product cannot be rejected from this state.');
            $before = $temp->toArray();
            $temp->update(['status' => 'rejected', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
            $this->audit($temp, $request, 'rejected', $before, $data['reason']);
        });

        return response()->json(['data' => $product]);
    }

    private function mutate(Request $request, StockCountProject $project, int $id, callable $action): StockCountTempProduct
    {
        return DB::transaction(function () use ($project, $id, $action) {
            $locked = StockCountProject::whereKey($project->id)->lockForUpdate()->firstOrFail();
            $temp = $locked->tempProducts()->whereKey($id)->lockForUpdate()->firstOrFail();
            $action($temp, $locked);

            return $temp->fresh();
        }, 3);
    }

    private function audit(StockCountTempProduct $product, Request $request, string $action, ?array $before, ?string $reason = null): void
    {
        StockCountProductEvent::create(['temp_product_id' => $product->id, 'user_id' => $request->user()->id, 'action' => $action, 'before' => $before, 'after' => $product->fresh()->toArray(), 'reason' => $reason]);
    }
}
