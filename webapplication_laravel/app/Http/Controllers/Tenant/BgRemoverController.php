<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessBgRemovalJob;
use App\Models\BgRemovalJob;
use App\Models\BgRemovalPayment;
use App\Models\BgRemovalPlan;
use App\Models\BgRemovalSubscription;
use App\Models\Product;
use App\Models\ProductGalleryImage;
use App\Services\BgRemover\BgRemovalProcessorService;
use App\Services\BgRemover\BgRemovalQuotaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class BgRemoverController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $business = $user->business;

        $subService = app(\App\Services\BgRemover\BgRemovalSubscriptionService::class);
        $subService->ensureTablesAndDefaultPlansExist();

        // Automatically mark expired active subscriptions
        BgRemovalSubscription::where('business_id', $business->id)
            ->where('status', 'active')
            ->where('ends_at', '<=', now())
            ->update(['status' => 'expired']);

        // Grant one-time 5 free images if this business has never had any AI Background Remover subscription
        if (!BgRemovalSubscription::where('business_id', $business->id)->exists()) {
            $subService->ensureFreeTrialSubscription($business);
        }

        // If any queued jobs are waiting because no background queue worker daemon is running, process them now
        $stuckQueuedJobs = BgRemovalJob::where('business_id', $business->id)
            ->where('status', 'queued')
            ->whereNotNull('original_path')
            ->where('original_path', '!=', '')
            ->where('created_at', '<=', now()->subSeconds(2))
            ->limit(2)
            ->get();

        foreach ($stuckQueuedJobs as $stuckJob) {
            try {
                (new ProcessBgRemovalJob($stuckJob->id))->handle(
                    app(BgRemovalProcessorService::class),
                    app(BgRemovalQuotaService::class)
                );
            } catch (\Throwable $e) {
                // Quota release and failed status are already handled inside ProcessBgRemovalJob
            }
        }

        $subscription = $business->activeBgRemovalSubscription()->with('plan')->first();
        $latestSubscription = $subscription
            ?? $business->bgRemovalSubscriptions()->with('plan')->latest('id')->first();

        $plans = BgRemovalPlan::where('is_active', true)->orderBy('sort_order')->orderBy('price_tzs')->get();
        $pendingPayment = BgRemovalPayment::with('plan')
            ->where('business_id', $business->id)
            ->where('status', 'pending')
            ->latest('id')
            ->first();

        $jobs = BgRemovalJob::with('user:id,name')
            ->where('business_id', $business->id)
            ->latest('id')
            ->paginate(12);

        $products = Product::with(['branch:id,name', 'category:id,name'])
            ->where('business_id', $business->id)
            ->orderBy('name')
            ->limit(250)
            ->get(['id', 'business_id', 'branch_id', 'category_id', 'name', 'sku', 'barcode', 'image', 'sell_price']);

        return view('tenant.bg_remover.index', compact(
            'business',
            'subscription',
            'latestSubscription',
            'plans',
            'pendingPayment',
            'jobs',
            'products'
        ));
    }

    public function upload(
        Request $request,
        BgRemovalProcessorService $processor,
        BgRemovalQuotaService $quotaService
    ) {
        $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'image.required' => 'Please select an image to upload.',
            'image.mimes' => 'Image must be JPG, PNG, or WebP.',
            'image.max' => 'Image size must not exceed 10 MB.',
        ]);

        $user = $request->user();
        $business = $user->business;
        $uploadedFile = $request->file('image');

        app(\App\Services\BgRemover\BgRemovalSubscriptionService::class)->ensureTablesAndDefaultPlansExist();

        try {
            $meta = $processor->validateUploadedImage($uploadedFile);
        } catch (RuntimeException $e) {
            return $this->errorResponse($request, $e->getMessage(), 422);
        }

        // First reserve quota atomically and create job record
        try {
            $job = $quotaService->reserveQuotaAndCreateJob(
                $business,
                $user,
                $uploadedFile->getClientOriginalName() ?: ('image.' . $meta['ext']),
                '',
                $meta['size'],
                $meta['width'],
                $meta['height']
            );
        } catch (RuntimeException $e) {
            return $this->errorResponse($request, $e->getMessage(), 422);
        }

        // Store the uploaded file inside private local storage under the job's UUID
        $relativeDir = 'bg-remover/jobs/' . $business->id . '/' . $job->uuid;
        $storedPath = $uploadedFile->storeAs($relativeDir, 'original.' . $meta['ext'], 'local');

        if (!$storedPath) {
            $quotaService->releaseQuota($job, 'Failed to store uploaded image on server.');
            return $this->errorResponse($request, 'Failed to store uploaded image on server.', 500);
        }

        $job->update(['original_path' => $storedPath]);

        try {
            if (config('services.bg_remover.async_queue', false)) {
                ProcessBgRemovalJob::dispatch($job->id);
            } else {
                (new ProcessBgRemovalJob($job->id))->handle($processor, $quotaService);
            }
        } catch (\Throwable $e) {
            // ProcessBgRemovalJob::handle already releases quota and marks status=failed on error
        }

        $job->refresh();
        $subscription = BgRemovalSubscription::find($job->subscription_id);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'job' => $this->transformJob($job),
                'quota' => $subscription ? [
                    'image_limit' => $subscription->image_limit,
                    'images_used' => $subscription->images_used,
                    'images_reserved' => $subscription->images_reserved,
                    'remaining_images' => $subscription->remainingImages(),
                    'usage_percent' => $subscription->usagePercentage(),
                ] : null,
            ], 202);
        }

        return redirect()
            ->route('tenant.bg-remover.index')
            ->with('success', 'Picha imepokelewa na inachakatwa na AI Background Remover.');
    }

    public function status(
        Request $request,
        string $uuid,
        BgRemovalProcessorService $processor,
        BgRemovalQuotaService $quotaService
    ) {
        $job = $this->ownedJob($request, $uuid);

        if ($job->status === 'queued') {
            try {
                (new ProcessBgRemovalJob($job->id))->handle($processor, $quotaService);
            } catch (\Throwable $e) {
                // Quota release and error message are persisted by ProcessBgRemovalJob
            }
            $job->refresh();
        }

        $subscription = BgRemovalSubscription::find($job->subscription_id);

        return response()->json([
            'ok' => true,
            'job' => $this->transformJob($job),
            'quota' => $subscription ? [
                'image_limit' => $subscription->image_limit,
                'images_used' => $subscription->images_used,
                'images_reserved' => $subscription->images_reserved,
                'remaining_images' => $subscription->remainingImages(),
                'usage_percent' => $subscription->usagePercentage(),
            ] : null,
        ]);
    }

    public function saveEdit(Request $request, string $uuid)
    {
        $job = $this->ownedJob($request, $uuid);
        abort_if($job->filesHaveExpired(), 410, 'Picha hii imepitwa na muda wa hifadhi.');
        abort_unless($job->status === 'completed', 422, 'Picha bado haijakamilika kuchakatwa.');

        $request->validate([
            'transparent_image' => ['required', 'file', 'mimes:png', 'max:15360'],
            'white_image' => ['nullable', 'file', 'mimes:png', 'max:15360'],
        ], [
            'transparent_image.required' => 'Data ya picha iliyohaririwa haikupatikana.',
            'transparent_image.mimes' => 'Faili la mabadiliko lazima liwe PNG.',
        ]);

        $disk = Storage::disk('local');
        $baseDir = 'bg-remover/jobs/' . $job->business_id . '/' . $job->uuid;
        $transparentRelPath = $job->transparent_png_path ?: ($baseDir . '/transparent.png');
        $whiteBgRelPath = $job->white_bg_path ?: ($baseDir . '/white_bg.png');

        $transFile = $request->file('transparent_image');
        $disk->put($transparentRelPath, file_get_contents($transFile->getRealPath()));

        if ($request->hasFile('white_image')) {
            $whiteFile = $request->file('white_image');
            $disk->put($whiteBgRelPath, file_get_contents($whiteFile->getRealPath()));
        }

        $job->touch();
        $job->refresh();

        return response()->json([
            'ok' => true,
            'message' => app()->getLocale() === 'sw'
                ? 'Marekebisho ya picha yamehifadhiwa kikamilifu!'
                : 'Image edits saved successfully!',
            'job' => $this->transformJob($job),
        ]);
    }

    public function reprocess(Request $request, string $uuid, BgRemovalProcessorService $processor)
    {
        $job = $this->ownedJob($request, $uuid);
        abort_if($job->filesHaveExpired(), 410, 'Image files have expired.');

        try {
            $result = $processor->processJobImage($job);
            $job->update([
                'status' => 'completed',
                'transparent_png_path' => $result['transparent_path'],
                'white_bg_path' => $result['white_bg_path'],
                'processing_time_ms' => $result['processing_time_ms'],
                'width' => $result['width'],
                'height' => $result['height'],
            ]);
            $job->touch();
            $job->refresh();

            return response()->json([
                'ok' => true,
                'message' => app()->getLocale() === 'sw'
                    ? 'Picha imechakatwa upya na kusafishwa vizuri!'
                    : 'Image re-processed and cleaned successfully!',
                'job' => $this->transformJob($job),
            ]);
        } catch (\Throwable $e) {
            return $this->errorResponse($request, $e->getMessage(), 422);
        }
    }

    public function searchProducts(Request $request)
    {
        $business = $request->user()->business;
        $q = trim((string) $request->query('q', ''));

        $query = Product::with(['branch:id,name', 'category:id,name'])
            ->where('business_id', $business->id);

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', '%' . $q . '%')
                    ->orWhere('sku', 'like', '%' . $q . '%')
                    ->orWhere('barcode', 'like', '%' . $q . '%');
            });
        }

        $items = $query->orderBy('name')
            ->limit(50)
            ->get(['id', 'business_id', 'branch_id', 'category_id', 'name', 'sku', 'barcode', 'image', 'sell_price'])
            ->map(function (Product $p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'sku' => $p->sku,
                    'barcode' => $p->barcode,
                    'branch_name' => $p->branch?->name,
                    'category_name' => $p->category?->name,
                    'sell_price' => (float) $p->sell_price,
                    'image_url' => $p->image ? asset('storage/' . $p->image) : null,
                    'edit_url' => route('tenant.products.edit', $p->id, false),
                ];
            });

        return response()->json([
            'ok' => true,
            'products' => $items,
        ]);
    }

    public function linkProduct(Request $request, string $uuid)
    {
        $job = $this->ownedJob($request, $uuid);
        abort_if($job->filesHaveExpired(), 410, 'Image files have expired.');
        abort_unless($job->status === 'completed', 422, 'Image processing is not completed yet.');

        $business = $request->user()->business;

        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'variant' => ['nullable', 'in:white,transparent'],
            'target' => ['nullable', 'in:main,gallery'],
            'sync_matching' => ['nullable', 'boolean'],
            'transparent_image' => ['nullable', 'file', 'mimes:png', 'max:15360'],
            'white_image' => ['nullable', 'file', 'mimes:png', 'max:15360'],
        ]);

        $product = Product::with(['branch:id,name', 'category:id,name'])
            ->where('id', $validated['product_id'])
            ->where('business_id', $business->id)
            ->first();

        if (!$product) {
            return $this->errorResponse(
                $request,
                app()->getLocale() === 'sw' ? 'Bidhaa iliyochaguliwa haikupatikana.' : 'Selected product was not found.',
                404
            );
        }

        $localDisk = Storage::disk('local');
        $baseDir = 'bg-remover/jobs/' . $job->business_id . '/' . $job->uuid;
        $transparentRelPath = $job->transparent_png_path ?: ($baseDir . '/transparent.png');
        $whiteBgRelPath = $job->white_bg_path ?: ($baseDir . '/white_bg.png');

        // If user sent latest canvas edits along with the Link request, persist them first
        if ($request->hasFile('transparent_image')) {
            $transFile = $request->file('transparent_image');
            $localDisk->put($transparentRelPath, file_get_contents($transFile->getRealPath()));
        }
        if ($request->hasFile('white_image')) {
            $whiteFile = $request->file('white_image');
            $localDisk->put($whiteBgRelPath, file_get_contents($whiteFile->getRealPath()));
        }

        $variant = $validated['variant'] ?? 'white';
        $target = $validated['target'] ?? 'main';
        $syncMatching = (bool) ($validated['sync_matching'] ?? false);

        $sourceRelPath = $variant === 'transparent' ? $transparentRelPath : $whiteBgRelPath;
        if (!$localDisk->exists($sourceRelPath)) {
            $sourceRelPath = $localDisk->exists($transparentRelPath) ? $transparentRelPath : $whiteBgRelPath;
        }

        if (!$sourceRelPath || !$localDisk->exists($sourceRelPath)) {
            return $this->errorResponse(
                $request,
                app()->getLocale() === 'sw' ? 'Faili la picha halikupatikana kwenye server.' : 'Processed image file was not found on server.',
                404
            );
        }

        $publicRelPath = 'products/' . $business->id . '/bg-' . $job->uuid . '-' . $variant . '-' . time() . '.png';
        $imageBytes = $localDisk->get($sourceRelPath);

        if (!Storage::disk('public')->put($publicRelPath, $imageBytes)) {
            return $this->errorResponse(
                $request,
                app()->getLocale() === 'sw' ? 'Imeshindikana kuhifadhi picha kwenye bidhaa.' : 'Failed to store product image.',
                500
            );
        }

        $updatedCount = 1;
        $galleryPosition = null;

        if ($target === 'gallery') {
            $maxPosition = (int) ProductGalleryImage::where('product_id', $product->id)->max('position');
            $galleryPosition = max(2, min(10, $maxPosition + 1));
            ProductGalleryImage::updateOrCreate(
                ['product_id' => $product->id, 'position' => $galleryPosition],
                ['path' => $publicRelPath]
            );
        } else {
            $product->update(['image' => $publicRelPath]);

            if ($syncMatching) {
                $matchingQuery = Product::where('business_id', $business->id)
                    ->where('id', '!=', $product->id);

                if (filled($product->sku)) {
                    $matchingQuery->where(function ($q) use ($product) {
                        $q->where('sku', $product->sku)->orWhere('name', $product->name);
                    });
                } else {
                    $matchingQuery->where('name', $product->name);
                }

                $matchingProducts = $matchingQuery->get();
                foreach ($matchingProducts as $matchProd) {
                    $matchProd->update(['image' => $publicRelPath]);
                    $updatedCount++;
                }
            }
        }

        $linkedMeta = [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'branch_name' => $product->branch?->name,
            'variant' => $variant,
            'target' => $target,
            'gallery_position' => $galleryPosition,
            'updated_count' => $updatedCount,
            'image_url' => asset('storage/' . $publicRelPath),
            'edit_product_url' => route('tenant.products.edit', $product->id, false),
            'linked_at' => now()->toIso8601String(),
        ];

        $localDisk->put($baseDir . '/linked_product.json', json_encode($linkedMeta, JSON_PRETTY_PRINT));
        $job->touch();
        $job->refresh();

        $isSw = app()->getLocale() === 'sw';
        $message = $target === 'gallery'
            ? ($isSw
                ? "Picha imeongezwa kwenye Gallery ya bidhaa \"{$product->name}\" (Nafasi #{$galleryPosition})!"
                : "Image added to \"{$product->name}\" product gallery (Slot #{$galleryPosition})!")
            : ($isSw
                ? "Picha imeunganishwa moja kwa moja na bidhaa \"{$product->name}\"" . ($updatedCount > 1 ? " (matawi {$updatedCount})" : '') . "!"
                : "Image directly linked as main image for \"{$product->name}\"" . ($updatedCount > 1 ? " ({$updatedCount} branches)" : '') . "!");

        return response()->json([
            'ok' => true,
            'message' => $message,
            'linked_product' => $linkedMeta,
            'job' => $this->transformJob($job),
        ]);
    }

    public function preview(Request $request, string $uuid, string $variant)
    {
        $job = $this->ownedJob($request, $uuid);
        abort_if($job->filesHaveExpired(), 410, 'Picha hii imepitwa na muda wa hifadhi.');

        $path = match ($variant) {
            'original' => $job->original_path,
            'transparent' => $job->transparent_png_path,
            'white' => $job->white_bg_path,
            default => null,
        };

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $absPath = Storage::disk('local')->path($path);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($absPath) ?: 'image/png';

        return response()->file($absPath, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download(Request $request, string $uuid, string $variant)
    {
        $job = $this->ownedJob($request, $uuid);
        abort_if($job->filesHaveExpired(), 410, 'Picha hii imepitwa na muda wa hifadhi.');
        abort_unless($job->status === 'completed', 422, 'Picha bado haijakamilika kuchakatwa.');

        $path = match ($variant) {
            'transparent' => $job->transparent_png_path,
            'white' => $job->white_bg_path,
            default => null,
        };

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $baseName = Str::slug(pathinfo($job->original_filename, PATHINFO_FILENAME)) ?: 'stockflowkp-image';
        $suffix = $variant === 'white' ? 'white-bg' : 'transparent';
        $downloadName = "{$baseName}-{$suffix}.png";

        return Storage::disk('local')->download($path, $downloadName, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    protected function ownedJob(Request $request, string $uuid): BgRemovalJob
    {
        return BgRemovalJob::where('uuid', $uuid)
            ->where('business_id', $request->user()->business_id)
            ->firstOrFail();
    }

    protected function transformJob(BgRemovalJob $job): array
    {
        $completed = $job->status === 'completed' && !$job->filesHaveExpired();
        $disk = Storage::disk('local');
        $fileMtime = ($completed && $job->transparent_png_path && $disk->exists($job->transparent_png_path))
            ? (@filemtime($disk->path($job->transparent_png_path)) ?: time())
            : ($job->updated_at?->timestamp ?? time());

        return [
            'uuid' => $job->uuid,
            'original_filename' => $job->original_filename,
            'status' => $job->status,
            'quota_state' => $job->quota_state,
            'width' => $job->width,
            'height' => $job->height,
            'processing_time_ms' => $job->processing_time_ms,
            'error_message' => $job->error_message,
            'created_at_human' => $job->created_at?->diffForHumans(),
            'expires_at' => $job->expires_at?->toIso8601String(),
            'status_url' => route('tenant.bg-remover.status', $job->uuid, false),
            'save_edit_url' => route('tenant.bg-remover.save-edit', $job->uuid, false),
            'reprocess_url' => route('tenant.bg-remover.reprocess', $job->uuid, false),
            'link_product_url' => route('tenant.bg-remover.link-product', $job->uuid, false),
            'linked_product' => $job->linkedProductMeta(),
            'original_preview_url' => !$job->filesHaveExpired() && $job->original_path
                ? route('tenant.bg-remover.preview', [$job->uuid, 'original'], false) . '?v=' . $fileMtime
                : null,
            'transparent_preview_url' => $completed && $job->transparent_png_path
                ? route('tenant.bg-remover.preview', [$job->uuid, 'transparent'], false) . '?v=' . $fileMtime
                : null,
            'white_preview_url' => $completed && $job->white_bg_path
                ? route('tenant.bg-remover.preview', [$job->uuid, 'white'], false) . '?v=' . $fileMtime
                : null,
            'download_transparent_url' => $completed && $job->transparent_png_path
                ? route('tenant.bg-remover.download', [$job->uuid, 'transparent'], false)
                : null,
            'download_white_url' => $completed && $job->white_bg_path
                ? route('tenant.bg-remover.download', [$job->uuid, 'white'], false)
                : null,
        ];
    }

    protected function errorResponse(Request $request, string $message, int $status)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => false,
                'message' => $message,
            ], $status);
        }

        return back()->with('error', $message);
    }
}

