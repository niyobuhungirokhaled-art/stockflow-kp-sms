<?php

namespace Tests\Unit;

use App\Models\Business;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Tenant\Accounting\AccountingAccess;
use Tests\TestCase;

class AccountingAccessTest extends TestCase
{
    public function test_latest_subscription_plan_controls_access_instead_of_stale_business_plan(): void
    {
        $business = new Business;
        $business->setRelation('plan', new Plan(['name' => 'Enterprise']));
        $subscription = (new Subscription(['status' => 'active']))->setRelation('plan', new Plan(['name' => 'Professional']));
        $business->setRelation('activeSubscription', $subscription);
        $user = (new User(['role' => 'business_owner']))->setRelation('business', $business);
        $access = new AccountingAccess;
        $this->assertFalse($access->canView($user));
        $subscription->setRelation('plan', new Plan(['name' => 'Enterprise']));
        $this->assertTrue($access->canManage($user));
        foreach (['expired', 'cancelled', 'pending'] as $status) {
            $subscription->status = $status;
            $this->assertFalse($access->canView($user));
        }
        $subscription->setDateFormat('Y-m-d H:i:s');
        $subscription->status = 'active';
        $subscription->end_date = now()->subDay();
        $this->assertFalse($access->canView($user));
        $subscription->status = 'trial';
        $subscription->trial_ends_at = now()->addDay();
        $this->assertTrue($access->canView($user));
        $subscription->trial_ends_at = now()->subDay();
        $this->assertFalse($access->canView($user));
        $business->setRelation('activeSubscription', null);
        $this->assertFalse($access->canView($user));
        $this->assertFalse($access->canView(null));
    }
}
