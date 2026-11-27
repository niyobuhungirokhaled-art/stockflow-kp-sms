<?php

namespace App\Console\Commands;

use App\Models\BgRemovalJob;
use App\Services\BgRemover\BgRemovalProcessorService;
use App\Services\BgRemover\BgRemovalQuotaService;
use Illuminate\Console\Command;

class CleanupBgRemovalFiles extends Command
{
    protected $signature = 'bg-remover:cleanup-files';
    protected $description = 'Release stuck reserved quotas and remove expired AI Background Remover image files';

    public function handle(
        BgRemovalProcessorService $processor,
        BgRemovalQuotaService $quotaService
    ): int {
        // 1. Release stuck jobs that have been queued/processing for more than 30 minutes
        BgRemovalJob::whereIn('status', ['queued', 'processing'])
            ->where('quota_state', 'reserved')
            ->where('created_at', '<', now()->subMinutes(30))
            ->chunkById(100, function ($stuckJobs) use ($quotaService) {
                foreach ($stuckJobs as $job) {
                    $quotaService->releaseQuota($job, 'Muda wa kuchakata picha ulipita kiwango (timeout). Nafasi imerudishwa.');
                }
            });

        // 2. Delete files for jobs past expires_at while preserving the history row
        BgRemovalJob::whereIn('status', ['completed', 'failed'])
            ->where('expires_at', '<', now())
            ->where(function ($query) {
                $query->whereNotNull('original_path')
                    ->orWhereNotNull('transparent_png_path')
                    ->orWhereNotNull('white_bg_path');
            })
            ->chunkById(100, function ($expiredJobs) use ($processor) {
                foreach ($expiredJobs as $job) {
                    $processor->cleanupJobFiles($job);
                    $job->update([
                        'original_path' => null,
                        'transparent_png_path' => null,
                        'white_bg_path' => null,
                        'status' => $job->status === 'completed' ? 'expired' : $job->status,
                    ]);
                }
            });

        return self::SUCCESS;
    }
}

