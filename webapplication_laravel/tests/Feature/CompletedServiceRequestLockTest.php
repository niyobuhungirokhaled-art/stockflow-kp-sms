<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\ServiceRequestController;
use App\Models\{Business, ServiceRequest, User};
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class CompletedServiceRequestLockTest extends TestCase
{
    private ServiceRequest $job;

    protected function setUp(): void
    {
        parent::setUp();
        $owner = (new User)->forceFill(['id' => 1, 'business_id' => 1, 'role' => 'business_owner']);
        $owner->setRelation('business', (new Business)->forceFill(['id' => 1])->setRelation('activeSubscription', null));
        $this->actingAs($owner);
        $this->app['request']->setLaravelSession($this->app['session']->driver());
        $this->job = (new ServiceRequest)->forceFill([
            'id' => 30, 'business_id' => 1, 'status' => 'completed',
            'service_price' => 10000, 'labour_cost' => 2000,
        ]);
    }

    public static function lockedActions(): array
    {
        return array_map(fn ($action) => [$action], [
            'edit', 'update', 'getDispatchData', 'dispatch',
            'recordLabourPayment', 'updateMaterial', 'showDispatchForm', 'updateStatus',
        ]);
    }

    /** @dataProvider lockedActions */
    public function test_completed_request_rejects_actions_before_validation_or_writes(string $action): void
    {
        $original = $this->job->getAttributes();
        $request = Request::create('/', 'POST', [
            'status' => 'pending', 'service_price' => 1, 'labour_cost' => 1,
        ]);
        $args = match ($action) {
            'update', 'dispatch', 'recordLabourPayment', 'updateStatus' => [$request, $this->job],
            'updateMaterial' => [$request, $this->job, 9],
            default => [$this->job],
        };
        try {
            (new ServiceRequestController)->{$action}(...$args);
            $this->fail('A completed request must be locked.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
            $this->assertSame(__('service_request_show.completed_locked'), $e->getMessage());
        }
        $this->assertSame($original, $this->job->getAttributes());
    }

    public function test_customer_debt_payment_form_remains_available_after_completion(): void
    {
        $view = (new ServiceRequestController)->showPaymentForm($this->job);
        $this->assertSame('tenant.service-requests.payment', $view->name());
        $this->assertSame($this->job, $view->getData()['service_request']);
    }

    public function test_unfinished_requests_remain_editable(): void
    {
        foreach (['pending', 'in_progress', 'cancelled'] as $status) {
            $this->job->status = $status;
            $this->job->ensureEditable();
            $this->assertFalse($this->job->isCompleted());
        }
    }

    public function test_completed_lock_does_not_expose_another_business_request(): void
    {
        $this->job->business_id = 2;
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(0);
        try {
            (new ServiceRequestController)->edit($this->job);
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
            throw $e;
        }
    }
    public function test_owner_must_explicitly_unlock_and_saving_can_relock_the_request(): void
    {
        $this->assertFalse($this->job->isUnlockedForOwner());
        $response = (new ServiceRequestController)->unlock($this->job);
        $this->assertSame(route('tenant.service-requests.edit', $this->job), $response->getTargetUrl());
        $this->assertTrue($this->job->isUnlockedForOwner());
        $this->job->ensureEditable(true);
        $this->assertSame('completed', $this->job->status);
        $this->job->lockAfterEditing();
        $this->assertFalse($this->job->isUnlockedForOwner());
        $this->expectException(HttpException::class);
        $this->job->ensureEditable(true);
    }

    public function test_owner_unlock_expires_and_is_limited_to_one_request(): void
    {
        $this->job->unlockForOwner();
        $other = (new ServiceRequest)->forceFill(['id' => 31, 'business_id' => 1, 'status' => 'completed']);
        $this->assertFalse($other->isUnlockedForOwner());
        $this->travel(16)->minutes();
        $this->assertFalse($this->job->isUnlockedForOwner());
        $this->travelBack();
    }

    public function test_another_owner_session_cannot_use_the_first_owners_unlock(): void
    {
        $this->job->unlockForOwner();
        $this->actingAs((new User)->forceFill(['id' => 2, 'business_id' => 1, 'role' => 'business_owner']));
        $this->assertFalse($this->job->isUnlockedForOwner());
    }

    public function test_staff_cannot_unlock_even_with_an_owners_unlock_in_session(): void
    {
        $this->job->unlockForOwner();
        $this->actingAs((new User)->forceFill(['id' => 1, 'business_id' => 1, 'role' => 'manager']));
        $this->assertFalse($this->job->isUnlockedForOwner());
        $this->expectException(HttpException::class);
        (new ServiceRequestController)->unlock($this->job);
    }

    public function test_owner_cannot_unlock_another_business_request(): void
    {
        $this->job->business_id = 2;
        $this->expectException(HttpException::class);
        (new ServiceRequestController)->unlock($this->job);
    }

    public function test_unlock_does_not_allow_reopening_a_completed_request(): void
    {
        $this->job->unlockForOwner();
        $this->expectException(HttpException::class);
        $this->job->ensureEditable();
    }

    public function test_unlock_action_is_visible_only_to_the_business_owner(): void
    {
        $html = view('tenant.service-requests.partials.unlock', [
            'lockedRequest' => $this->job, 'unlockButtonClass' => 'btn',
        ])->render();
        $this->assertStringContainsString(route('tenant.service-requests.unlock', $this->job), $html);
        $this->actingAs((new User)->forceFill(['id' => 2, 'business_id' => 1, 'role' => 'manager']));
        $html = view('tenant.service-requests.partials.unlock', [
            'lockedRequest' => $this->job, 'unlockButtonClass' => 'btn',
        ])->render();
        $this->assertStringNotContainsString('<form', $html);
        $this->assertStringNotContainsString('<a ', $html);
    }

}
