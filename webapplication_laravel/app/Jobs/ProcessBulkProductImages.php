<?php

namespace App\Jobs;

use App\Models\BulkProductImageImport;
use App\Services\Tenant\BulkProductImageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue, SerializesModels};
use Illuminate\Queue\Middleware\WithoutOverlapping;

class ProcessBulkProductImages implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 900;
    public $tries = 1;
    public $failOnTimeout = true;

    public function __construct(public int $importId, public string $operation)
    {
        $this->onConnection('bulk-product-images')->onQueue('bulk-product-images');
    }

    public function middleware(): array
    {
        return [(new WithoutOverlapping('bulk-product-images:' . $this->importId))->dontRelease()->expireAfter(960)];
    }

    public function handle(BulkProductImageService $service): void
    {
        $import = BulkProductImageImport::findOrFail($this->importId);
        if ($import->status !== ($this->operation === 'scan' ? 'scanning' : 'saving')) {
            return;
        }
        // Expiry applies to confirming the preview, not queue waiting/processing time.
        // Confirmation already validated the deadline before changing ready to saving.
        $this->operation === 'scan' ? $service->scan($import) : $service->save($import);
    }

    public function failed(?\Throwable $error): void
    {
        if ($import = BulkProductImageImport::find($this->importId)) {
            $message = $error && get_class($error) === \RuntimeException::class
                ? $error->getMessage() : 'Check the file limits and upload a new ZIP.';
            $import->update(['status' => 'failed', 'error' => 'Import stopped. ' . $message . ' Completed images remain saved.']);
            $import->items()->where('status', 'matched')->update(['status' => 'failed', 'reason' => 'Import stopped before this image was saved.']);
            app(BulkProductImageService::class)->cleanup($import);
        }
    }
}
