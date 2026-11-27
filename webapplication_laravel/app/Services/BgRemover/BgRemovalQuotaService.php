<?php

namespace App\Services\BgRemover;

use App\Models\BgRemovalJob;
use App\Models\BgRemovalSubscription;
use App\Models\BgRemovalUsageLog;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class BgRemovalQuotaService
{
    /**
     * Atomically verify active subscription & available quota, reserve 1 image slot,
     * and create the BgRemovalJob record inside a database transaction with row-level locking.
     */
    public function reserveQuotaAndCreateJob(
        Business $business,
        User $user,
        string $originalFilename,
        string $originalPath,
        int $fileSizeBytes,
        ?int $width = null,
        ?int $height = null
    ): BgRemovalJob {
        $expiredAny = BgRemovalSubscription::where('business_id', $business->id)
            ->where('status', 'active')
            ->where('ends_at', '<=', now())
            ->update(['status' => 'expired']);

        if (!BgRemovalSubscription::where('business_id', $business->id)->exists()) {
            app(BgRemovalSubscriptionService::class)->ensureFreeTrialSubscription($business);
        }

        return DB::transaction(function () use (
            $business,
            $user,
            $originalFilename,
            $originalPath,
            $fileSizeBytes,
            $width,
            $height,
            $expiredAny
        ) {
            $subscription = BgRemovalSubscription::with('plan')
                ->where('business_id', $business->id)
                ->where('status', 'active')
                ->where('ends_at', '>', now())
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (!$subscription) {
                if ($expiredAny > 0 || BgRemovalSubscription::where('business_id', $business->id)->where('status', 'expired')->exists()) {
                    throw new RuntimeException('Muda wa kifurushi chako cha AI Background Remover umeisha. Tafadhali huisha (renew) kifurushi chako.');
                }
                throw new RuntimeException('Biashara yako haina kifurushi hai cha AI Background Remover. Tafadhali chagua kifurushi na ulipie kwanza.');
            }

            $committed = (int) $subscription->images_used + (int) $subscription->images_reserved;
            if ($committed >= (int) $subscription->image_limit) {
                if ($subscription->plan?->slug === BgRemovalSubscriptionService::FREE_TRIAL_SLUG) {
                    throw new RuntimeException('Umemaliza picha zako ' . $subscription->image_limit . ' za bure (Free Trial). Tafadhali chagua kifurushi (Starter, Business, au Pro) na ulipie ili uendelee.');
                }
                throw new RuntimeException('Kiwango cha picha za kifurushi chako kimefikia ukomo (' . $subscription->image_limit . ' picha). Tafadhali huisha au pandisha kifurushi.');
            }

            $subscription->increment('images_reserved');
            $subscription->refresh();

            $retentionHours = max(1, (int) config('services.bg_remover.retention_hours', 72));

            $job = BgRemovalJob::create([
                'uuid' => (string) Str::uuid(),
                'business_id' => $business->id,
                'user_id' => $user->id,
                'subscription_id' => $subscription->id,
                'original_filename' => mb_substr($originalFilename, 0, 512),
                'original_path' => $originalPath,
                'status' => 'queued',
                'quota_state' => 'reserved',
                'file_size_bytes' => $fileSizeBytes,
                'width' => $width,
                'height' => $height,
                'expires_at' => now()->addHours($retentionHours),
            ]);

            BgRemovalUsageLog::create([
                'business_id' => $business->id,
                'subscription_id' => $subscription->id,
                'job_id' => $job->id,
                'user_id' => $user->id,
                'action' => 'reserve',
                'delta' => 1,
                'reserved_after' => $subscription->images_reserved,
                'used_after' => $subscription->images_used,
                'notes' => 'Quota reserved for ' . mb_substr($originalFilename, 0, 120),
            ]);

            return $job;
        });
    }

    /**
     * Atomically convert a reserved quota slot into a permanently consumed image count
     * when background removal succeeds. Idempotent if called multiple times.
     */
    public function confirmConsumption(
        BgRemovalJob $job,
        string $transparentPngPath,
        string $whiteBgPath,
        int $processingTimeMs,
        ?int $width = null,
        ?int $height = null
    ): BgRemovalJob {
        return DB::transaction(function () use (
            $job,
            $transparentPngPath,
            $whiteBgPath,
            $processingTimeMs,
            $width,
            $height
        ) {
            $lockedJob = BgRemovalJob::whereKey($job->id)->lockForUpdate()->firstOrFail();

            if ($lockedJob->quota_state === 'consumed') {
                return $lockedJob;
            }

            $subscription = BgRemovalSubscription::whereKey($lockedJob->subscription_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedJob->quota_state === 'reserved') {
                $newReserved = max(0, (int) $subscription->images_reserved - 1);
                $newUsed = (int) $subscription->images_used + 1;

                $subscription->update([
                    'images_reserved' => $newReserved,
                    'images_used' => $newUsed,
                ]);
            }

            $lockedJob->update([
                'transparent_png_path' => $transparentPngPath,
                'white_bg_path' => $whiteBgPath,
                'status' => 'completed',
                'quota_state' => 'consumed',
                'processing_time_ms' => $processingTimeMs,
                'width' => $width ?? $lockedJob->width,
                'height' => $height ?? $lockedJob->height,
                'error_message' => null,
            ]);

            BgRemovalUsageLog::create([
                'business_id' => $lockedJob->business_id,
                'subscription_id' => $subscription->id,
                'job_id' => $lockedJob->id,
                'user_id' => $lockedJob->user_id,
                'action' => 'consume',
                'delta' => 1,
                'reserved_after' => $subscription->images_reserved,
                'used_after' => $subscription->images_used,
                'notes' => 'Image processed successfully (' . $processingTimeMs . 'ms)',
            ]);

            return $lockedJob;
        });
    }

    /**
     * Atomically release a reserved quota slot when image processing fails.
     * Idempotent so retries or timeout hooks never double-release.
     */
    public function releaseQuota(BgRemovalJob $job, string $errorMessage): BgRemovalJob
    {
        return DB::transaction(function () use ($job, $errorMessage) {
            $lockedJob = BgRemovalJob::whereKey($job->id)->lockForUpdate()->firstOrFail();

            if ($lockedJob->quota_state !== 'reserved') {
                if ($lockedJob->status !== 'completed') {
                    $lockedJob->update([
                        'status' => 'failed',
                        'error_message' => mb_substr($errorMessage, 0, 1000),
                    ]);
                }
                return $lockedJob;
            }

            $subscription = BgRemovalSubscription::whereKey($lockedJob->subscription_id)
                ->lockForUpdate()
                ->first();

            if ($subscription) {
                $newReserved = max(0, (int) $subscription->images_reserved - 1);
                $subscription->update([
                    'images_reserved' => $newReserved,
                ]);

                BgRemovalUsageLog::create([
                    'business_id' => $lockedJob->business_id,
                    'subscription_id' => $subscription->id,
                    'job_id' => $lockedJob->id,
                    'user_id' => $lockedJob->user_id,
                    'action' => 'release',
                    'delta' => -1,
                    'reserved_after' => $subscription->images_reserved,
                    'used_after' => $subscription->images_used,
                    'notes' => 'Quota released due to failed job: ' . mb_substr($errorMessage, 0, 140),
                ]);
            }

            $lockedJob->update([
                'status' => 'failed',
                'quota_state' => 'released',
                'error_message' => mb_substr($errorMessage, 0, 1000),
            ]);

            return $lockedJob;
        });
    }
}
