<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessBulkProductImages;
use App\Models\BulkProductImageImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BulkProductImageController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(auth()->user()?->isBusinessOwner(), 403);
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $branches = $request->user()->business->branches()->where('status', 'active')->get();
        $selectedBranch = (int) ($request->input('branch_id') ?: session('branch_id'));
        if (!$branches->contains('id', $selectedBranch)) {
            $selectedBranch = $branches->first()?->id;
        }
        $recentImports = BulkProductImageImport::where('user_id', $request->user()->id)
            ->where('business_id', $request->user()->business_id)->latest()->limit(10)->get(['token', 'status', 'created_at']);

        return view('tenant.inventory.bulk-images', compact('branches', 'selectedBranch', 'recentImports'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('business_id', $request->user()->business_id)->where('status', 'active')],
            'match_by' => ['required', Rule::in(['auto', 'sku', 'id'])],
            'file' => ['required', 'file', 'mimes:zip', 'max:204800'],
        ]);
        $token = (string) Str::uuid();
        $path = $request->file('file')->storeAs('bulk-product-images/' . $token, 'upload.zip', 'local');
        abort_unless($path, 500, 'Could not store ZIP.');
        try {
            $import = BulkProductImageImport::create([
                'token' => $token, 'business_id' => $request->user()->business_id,
                'branch_id' => $data['branch_id'], 'user_id' => $request->user()->id,
                'match_by' => $data['match_by'], 'archive_path' => $path,
                'status' => 'scanning', 'expires_at' => now('UTC')->addDay(),
            ]);
            $this->dispatchImport($import, 'scan');
        } catch (\Throwable $error) {
            Storage::disk('local')->deleteDirectory('bulk-product-images/' . $token);
            if (isset($import)) {
                $import->update(['status' => 'failed', 'error' => 'Could not start the import. Please upload again.']);
            }
            throw $error;
        }

        return response()->json(['token' => $token], 202);
    }

    public function show(Request $request, string $token)
    {
        $import = $this->ownedImport($request, $token);
        $counts = $import->items()->select('status', DB::raw('COUNT(*) as count'))->groupBy('status')->pluck('count', 'status');
        $expired = $import->previewHasExpired();
        $items = $import->items()->orderBy('id')->paginate(50);
        $items->getCollection()->transform(fn ($row) => [
            'filename' => $row->filename, 'product' => $row->product_name, 'product_id' => $row->product_id,
            'position' => $row->position, 'status' => $row->status, 'reason' => $row->reason,
            'replaces_existing' => (bool) $row->previous_path,
            'preview_url' => !$expired && $row->source_path && in_array($import->status, ['ready', 'scanning'])
                ? route('tenant.inventory.bulk-images.image', [$token, $row->id], false) : null,
        ]);

        return response()->json([
            'token' => $token, 'status' => $import->status, 'branch_id' => $import->branch_id,
            'expires_at' => $import->expires_at->toIso8601String(), 'expired' => $import->previewHasExpired(),
            'error' => $import->error, 'counts' => $counts, 'total' => $counts->sum(),
            'overwrites' => $import->items()->whereIn('status', ['matched', 'success', 'skipped', 'failed'])->whereNotNull('previous_path')->where('previous_path', '!=', '')->count(),
            'items' => $items,
        ]);
    }

    public function confirm(Request $request, string $token)
    {
        $import = $this->ownedImport($request, $token);
        $request->validate(['overwrite' => ['required', 'boolean']]);
        abort_if($import->previewHasExpired(), 422, 'Preview expired. Upload the ZIP again.');
        abort_unless($import->items()->where('status', 'matched')->exists(), 422, 'No matched images to save.');
        $changed = BulkProductImageImport::whereKey($import->id)->where('status', 'ready')->update([
            'status' => 'saving', 'overwrite' => $request->boolean('overwrite'), 'updated_at' => now(),
        ]);
        abort_unless($changed, 409, 'This import is already running or cannot be confirmed.');
        try {
            $this->dispatchImport($import, 'save');
        } catch (\Throwable $error) {
            BulkProductImageImport::whereKey($import->id)->where('status', 'saving')->update(['status' => 'ready']);
            throw $error;
        }
        return response()->json(['status' => 'saving'], 202);
    }

    public function image(Request $request, string $token, int $item)
    {
        $import = $this->ownedImport($request, $token);
        abort_if($import->previewHasExpired(), 410);
        $row = $import->items()->findOrFail($item);
        abort_unless($row->source_path && Storage::disk('local')->exists($row->source_path), 404);
        return response()->file(Storage::disk('local')->path($row->source_path), ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function report(Request $request, string $token)
    {
        $import = $this->ownedImport($request, $token);
        return response()->streamDownload(function () use ($import) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Filename', 'Product ID', 'Product', 'Image position', 'Status', 'Reason']);
            foreach ($import->items()->orderBy('id')->cursor() as $row) {
                $values = [$row->filename, $row->product_id, $row->product_name, $row->position, $row->status, $row->reason];
                fputcsv($out, array_map(fn ($value) => preg_match('/^[=+@\-\t\r\n]/', (string) $value) ? "'" . $value : $value, $values));
            }
            fclose($out);
        }, 'product-image-import-' . $import->token . '.csv', ['Content-Type' => 'text/csv']);
    }

    private function ownedImport(Request $request, string $token): BulkProductImageImport
    {
        $import = BulkProductImageImport::where('token', $token)->where('business_id', $request->user()->business_id)
            ->where('user_id', $request->user()->id)->firstOrFail();
        abort_unless($request->user()->business->branches()->whereKey($import->branch_id)->exists(), 404);
        return $import;
    }

    private function dispatchImport(BulkProductImageImport $import, string $operation): void
    {
        ProcessBulkProductImages::dispatch($import->id, $operation);
    }
}
