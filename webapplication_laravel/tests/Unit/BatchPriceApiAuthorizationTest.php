<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\BatchPriceController;
use App\Models\User;
use App\Services\StockFlowKP\BatchPriceService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class BatchPriceApiAuthorizationTest extends TestCase
{
    private function request(User $user, array $data = []): Request
    {
        $request = Request::create('/api/purchase-batches/1/prices', 'PATCH', array_merge([
            'buy_price' => '150', 'expected_buy_price' => '100',
            'sell_price' => '275', 'expected_sell_price' => '250', 'reason' => 'Correct cost',
        ], $data));
        $request->setUserResolver(fn () => $user);
        return $request;
    }

    public function test_staff_without_purchase_permission_is_forbidden_before_batch_lookup(): void
    {
        $user = new User(['role' => 'seller']);
        $user->setRelation('permissions', collect());
        try {
            (new BatchPriceController)->update($this->request($user), 1, new BatchPriceService);
            $this->fail('Expected forbidden response.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_staff_without_assigned_branch_cannot_update_any_batch(): void
    {
        $user = new User(['role' => 'store_keeper', 'business_id' => 1]);
        $user->setRelation('permissions', collect([(object) ['name' => 'manage_purchases']]));
        try {
            (new BatchPriceController)->update($this->request($user), 1, new BatchPriceService);
            $this->fail('Expected forbidden response.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_invalid_prices_and_blank_reason_are_rejected_before_batch_lookup(): void
    {
        $user = new User(['role' => 'business_owner', 'business_id' => 1]);
        try {
            (new BatchPriceController)->update($this->request($user, [
                'buy_price' => -1, 'sell_price' => '12.345', 'reason' => '  ',
            ]), 1, new BatchPriceService);
            $this->fail('Expected validation failure.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('buy_price', $e->errors());
            $this->assertArrayHasKey('sell_price', $e->errors());
            $this->assertArrayHasKey('reason', $e->errors());
        }
    }
}
