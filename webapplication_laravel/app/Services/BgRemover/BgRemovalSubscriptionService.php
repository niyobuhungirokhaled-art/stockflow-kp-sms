<?php

namespace App\Services\BgRemover;

use App\Models\BgRemovalPayment;
use App\Models\BgRemovalPlan;
use App\Models\BgRemovalSubscription;
use App\Models\BgRemovalUsageLog;
use App\Models\Business;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class BgRemovalSubscriptionService
{
    public const FREE_TRIAL_SLUG = 'free-trial';
    public const DEFAULT_FREE_IMAGES = 5;

    /**
     * Self-healing deployment helper: ensures all AI Background Remover tables
     * and default plans exist automatically so `git pull` on production works
     * even if `php artisan migrate` or `db:seed` hasn't been run yet.
     */
    public function ensureTablesAndDefaultPlansExist(): void
    {
        if (!Schema::hasTable('bg_removal_plans') || !Schema::hasTable('bg_removal_subscriptions')) {
            try {
                Artisan::call('migrate', [
                    '--path' => 'database/migrations/2026_10_18_100000_create_bg_removal_tables.php',
                    '--force' => true,
                ]);
            } catch (\Throwable $e) {
                // Ignore if migration is already running concurrently
            }
        }

        if (!Schema::hasTable('bg_removal_plans')) {
            return;
        }

        if (!BgRemovalPlan::whereIn('slug', ['starter', 'business', 'pro'])->exists()) {
            $defaults = [
                [
                    'slug' => self::FREE_TRIAL_SLUG,
                    'name' => 'Free Trial',
                    'description' => 'One-time 5 free images trial for every business.',
                    'price_tzs' => 0.00,
                    'image_limit' => self::DEFAULT_FREE_IMAGES,
                    'duration_days' => 3650,
                    'is_active' => false,
                    'sort_order' => 0,
                ],
                [
                    'slug' => 'starter',
                    'name' => 'Starter',
                    'description' => 'Great for small shops — up to 50 images per 30 days.',
                    'price_tzs' => 5000.00,
                    'image_limit' => 50,
                    'duration_days' => 30,
                    'is_active' => true,
                    'sort_order' => 1,
                ],
                [
                    'slug' => 'business',
                    'name' => 'Business',
                    'description' => 'Best for growing businesses — up to 250 images per 30 days.',
                    'price_tzs' => 15000.00,
                    'image_limit' => 250,
                    'duration_days' => 30,
                    'is_active' => true,
                    'sort_order' => 2,
                ],
                [
                    'slug' => 'pro',
                    'name' => 'Pro',
                    'description' => 'For high-volume catalogs — up to 1,000 images per 30 days.',
                    'price_tzs' => 30000.00,
                    'image_limit' => 1000,
                    'duration_days' => 30,
                    'is_active' => true,
                    'sort_order' => 3,
                ],
            ];

            foreach ($defaults as $planData) {
                BgRemovalPlan::firstOrCreate(
                    ['slug' => $planData['slug']],
                    $planData
                );
            }
        }
    }

    /**
     * Automatically grant a one-time 5-image Free Trial subscription to any business
     * that has never had an AI Background Remover subscription before.
     */
    public function ensureFreeTrialSubscription(Business $business): ?BgRemovalSubscription
    {
        $this->ensureTablesAndDefaultPlansExist();

        return DB::transaction(function () use ($business) {
            Business::whereKey($business->id)->lockForUpdate()->first();

            if (BgRemovalSubscription::where('business_id', $business->id)->exists()) {
                return $business->activeBgRemovalSubscription()->with('plan')->first();
            }

            $freePlan = BgRemovalPlan::firstOrCreate(
                ['slug' => self::FREE_TRIAL_SLUG],
                [
                    'name' => 'Free Trial',
                    'description' => 'One-time 5 free images trial for every business.',
                    'price_tzs' => 0.00,
                    'image_limit' => self::DEFAULT_FREE_IMAGES,
                    'duration_days' => 3650,
                    'is_active' => false,
                    'sort_order' => 0,
                ]
            );

            $subscription = BgRemovalSubscription::create([
                'business_id' => $business->id,
                'plan_id' => $freePlan->id,
                'status' => 'active',
                'starts_at' => now(),
                'ends_at' => now()->addDays(max(30, (int) $freePlan->duration_days)),
                'image_limit' => max(1, (int) $freePlan->image_limit),
                'images_reserved' => 0,
                'images_used' => 0,
                'auto_renew' => false,
            ]);

            return $subscription->load('plan');
        });
    }

    /**
     * Submit a manual payment request for SuperAdmin verification.
     */
    public function submitManualPayment(
        Business $business,
        User $user,
        BgRemovalPlan $plan,
        int $durationMonths,
        string $reference,
        string $paymentChannel = 'mobile_money',
        ?string $payerPhone = null,
        ?UploadedFile $receiptFile = null
    ): BgRemovalPayment {
        if (!$plan->is_active) {
            throw new RuntimeException('Kifurushi hiki kwa sasa hakipatikani.');
        }

        $durationMonths = max(1, min(12, $durationMonths));
        $amountTzs = round((float) $plan->price_tzs * $durationMonths, 2);

        $receiptPath = null;
        if ($receiptFile) {
            $receiptPath = $receiptFile->store(
                'bg-remover/receipts/' . $business->id,
                'local'
            );
        }

        return BgRemovalPayment::create([
            'business_id' => $business->id,
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'duration_months' => $durationMonths,
            'amount_tzs' => $amountTzs,
            'reference' => strtoupper(trim($reference)),
            'payment_channel' => $paymentChannel,
            'payer_phone' => $payerPhone,
            'receipt_path' => $receiptPath,
            'status' => 'pending',
        ]);
    }

    /**
     * Approve a pending payment and activate a fresh subscription period.
     * Unused quota from any prior subscription does NOT roll over.
     */
    public function approvePayment(BgRemovalPayment $payment, User $reviewer, ?string $adminNotes = null): BgRemovalSubscription
    {
        return DB::transaction(function () use ($payment, $reviewer, $adminNotes) {
            $lockedPayment = BgRemovalPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status !== 'pending') {
                throw new RuntimeException('Malipo haya tayari yamekwishashughulikiwa.');
            }

            $plan = BgRemovalPlan::findOrFail($lockedPayment->plan_id);
            $months = max(1, (int) $lockedPayment->duration_months);
            $totalDays = (int) $plan->duration_days * $months;
            $totalImageLimit = (int) $plan->image_limit * $months;

            // Expire any previous active subscriptions for this business (no rollover of unused quota)
            BgRemovalSubscription::where('business_id', $lockedPayment->business_id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->update([
                    'status' => 'expired',
                    'ends_at' => now(),
                ]);

            $subscription = BgRemovalSubscription::create([
                'business_id' => $lockedPayment->business_id,
                'plan_id' => $plan->id,
                'last_payment_id' => $lockedPayment->id,
                'status' => 'active',
                'starts_at' => now(),
                'ends_at' => now()->addDays($totalDays),
                'image_limit' => $totalImageLimit,
                'images_reserved' => 0,
                'images_used' => 0,
                'auto_renew' => false,
            ]);

            $lockedPayment->update([
                'subscription_id' => $subscription->id,
                'status' => 'paid',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'admin_notes' => $adminNotes ?? $lockedPayment->admin_notes,
            ]);

            return $subscription;
        });
    }

    /**
     * Record and immediately activate a manual payment entered by SuperAdmin.
     */
    public function createAdminDirectPayment(
        Business $business,
        BgRemovalPlan $plan,
        User $admin,
        int $durationMonths,
        float $amountTzs,
        string $reference,
        ?string $adminNotes = null
    ): BgRemovalSubscription {
        return DB::transaction(function () use ($business, $plan, $admin, $durationMonths, $amountTzs, $reference, $adminNotes) {
            $payment = BgRemovalPayment::create([
                'business_id' => $business->id,
                'user_id' => $admin->id,
                'plan_id' => $plan->id,
                'duration_months' => max(1, $durationMonths),
                'amount_tzs' => $amountTzs,
                'reference' => strtoupper(trim($reference)),
                'payment_channel' => 'manual_admin',
                'status' => 'pending',
                'admin_notes' => $adminNotes,
            ]);

            return $this->approvePayment($payment, $admin, $adminNotes);
        });
    }

    /**
     * Reject a pending payment without activating any subscription.
     */
    public function rejectPayment(BgRemovalPayment $payment, User $reviewer, ?string $reason = null): BgRemovalPayment
    {
        return DB::transaction(function () use ($payment, $reviewer, $reason) {
            $lockedPayment = BgRemovalPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status !== 'pending') {
                throw new RuntimeException('Malipo haya tayari yamekwishashughulikiwa.');
            }

            $lockedPayment->update([
                'status' => 'rejected',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'admin_notes' => $reason,
            ]);

            return $lockedPayment;
        });
    }

    /**
     * Refund a paid payment and cancel its linked subscription safely.
     */
    public function refundPayment(BgRemovalPayment $payment, User $reviewer, ?string $reason = null): BgRemovalPayment
    {
        return DB::transaction(function () use ($payment, $reviewer, $reason) {
            $lockedPayment = BgRemovalPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status !== 'paid') {
                throw new RuntimeException('Ni malipo yaliyothibitishwa (paid) pekee yanayoweza kurejeshwa (refunded).');
            }

            $lockedPayment->update([
                'status' => 'refunded',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'admin_notes' => $reason,
            ]);

            if ($lockedPayment->subscription_id) {
                $subscription = BgRemovalSubscription::whereKey($lockedPayment->subscription_id)->lockForUpdate()->first();
                if ($subscription && in_array($subscription->status, ['active', 'suspended'], true)) {
                    $subscription->update([
                        'status' => 'cancelled',
                        'ends_at' => now(),
                    ]);
                }
            }

            return $lockedPayment;
        });
    }

    /**
     * Allow SuperAdmin to suspend, reactivate, cancel, or adjust quota on a subscription.
     */
    public function adjustSubscription(
        BgRemovalSubscription $subscription,
        User $admin,
        string $status,
        int $imageLimit,
        ?string $endsAt = null,
        ?string $notes = null
    ): BgRemovalSubscription {
        return DB::transaction(function () use ($subscription, $admin, $status, $imageLimit, $endsAt, $notes) {
            $locked = BgRemovalSubscription::whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            $previousLimit = (int) $locked->image_limit;

            $updateData = [
                'status' => $status,
                'image_limit' => max(0, $imageLimit),
            ];

            if ($endsAt) {
                $updateData['ends_at'] = $endsAt;
            }

            $locked->update($updateData);

            if ($previousLimit !== $locked->image_limit || $notes) {
                BgRemovalUsageLog::create([
                    'business_id' => $locked->business_id,
                    'subscription_id' => $locked->id,
                    'user_id' => $admin->id,
                    'action' => 'admin_adjust',
                    'delta' => $locked->image_limit - $previousLimit,
                    'reserved_after' => $locked->images_reserved,
                    'used_after' => $locked->images_used,
                    'notes' => $notes ?: "SuperAdmin updated status={$status}, limit={$locked->image_limit}",
                ]);
            }

            return $locked;
        });
    }
}

