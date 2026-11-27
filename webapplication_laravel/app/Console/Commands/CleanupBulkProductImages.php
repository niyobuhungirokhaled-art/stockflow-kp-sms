<?php

namespace App\Console\Commands;

use App\Models\BulkProductImageImport;
use App\Services\Tenant\BulkProductImageService;
use Illuminate\Console\Command;

class CleanupBulkProductImages extends Command
{
    protected $signature = 'inventory:cleanup-image-imports';
    protected $description = 'Remove expired private bulk image uploads and old import reports';

    public function handle(BulkProductImageService $service): int
    {
        BulkProductImageImport::whereNotIn('status', ['scanning', 'saving'])
            ->where('expires_at', '<', now('UTC')->subHour())
            ->chunkById(100, function ($imports) use ($service) {
                foreach ($imports as $import) {
                    $service->cleanup($import);
                    $import->update(['archive_path' => null]);
                    if ($import->status === 'ready') {
                        $import->update(['status' => 'expired']);
                    }
                    if ($import->created_at->lt(now()->subDays(30))) {
                        $import->delete();
                    }
                }
            });
        return self::SUCCESS;
    }
}
