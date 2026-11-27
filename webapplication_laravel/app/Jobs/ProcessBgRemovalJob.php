<?php

namespace App\Jobs;

use App\Models\BgRemovalJob;
use App\Services\BgRemover\BgRemovalProcessorService;
use App\Services\BgRemover\BgRemovalQuotaService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

class ProcessBgRemovalJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 150;
    public int $tries = 2;
    public int $backoff = 5;
    public bool $failOnTimeout = true;

    public function __construct(public int $bgRemovalJobId)
    {
        $this->onConnection('bg-remover')->onQueue('bg-remover');
    }

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('bg-remover:' . $this->bgRemovalJobId))
                ->dontRelease()
                ->expireAfter(180),
        ];
    }

    public function handle(
        BgRemovalProcessorService $processor,
        BgRemovalQuotaService $quotaService
    ): void {
        $claimed = BgRemovalJob::where('id', $this->bgRemovalJobId)
            ->where('status', 'queued')
            ->update(['status' => 'processing']);

        if ($claimed === 0) {
            return;
        }

        $bgJob = BgRemovalJob::find($this->bgRemovalJobId);
        if (!$bgJob) {
            return;
        }

        try {
            $result = $processor->processJobImage($bgJob);

            $quotaService->confirmConsumption(
                $bgJob,
                $result['transparent_path'],
                $result['white_bg_path'],
                $result['processing_time_ms'],
                $result['width'],
                $result['height']
            );
        } catch (\Throwable $error) {
            // If executed synchronously (no queue worker) or on final queue retry, release reserved quota immediately
            if ($this->job === null || $this->attempts() >= $this->tries) {
                $quotaService->releaseQuota($bgJob, $error->getMessage());
            } else {
                $bgJob->update(['status' => 'queued']);
            }
            throw $error;
        }
    }

    public function failed(?\Throwable $error): void
    {
        $bgJob = BgRemovalJob::find($this->bgRemovalJobId);
        if ($bgJob && $bgJob->status !== 'completed') {
            $message = $error?->getMessage() ?: 'Uondoaji wa background umeshindikana. Nafasi ya picha yako imerudishwa.';
            app(BgRemovalQuotaService::class)->releaseQuota($bgJob, $message);
        }
    }
}

