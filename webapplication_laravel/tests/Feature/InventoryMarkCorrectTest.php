<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\InventoryController;
use App\Models\Business;
use App\Models\ProductStock;
use App\Models\User;
use App\Services\StockFlowKP\StockService;
use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\PresenceVerifierInterface;
use Illuminate\Validation\ValidationException;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class InventoryMarkCorrectTest extends TestCase
{
    private function signIn(string $role): void
    {
        $user = new User(['role' => $role]);
        $user->id = 7;
        $business = new Business;
        $business->id = 3;
        $user->setRelation('business', $business);
        $this->actingAs($user);
    }

    private function allowBranch(): void
    {
        $verifier = Mockery::mock(PresenceVerifierInterface::class);
        $verifier->shouldReceive('getCount')->with('branches', 'id', 9, null, null, ['business_id' => 3])->andReturn(1);
        Validator::setPresenceVerifier($verifier);
    }

    public function test_staff_cannot_mark_selected_stock_correct(): void
    {
        $this->signIn('seller');
        $service = Mockery::mock(StockService::class);
        $service->shouldNotReceive('getOrCreateStock');
        try {
            (new InventoryController($service))->markSelectedCorrect(Request::create('/', 'POST'));
            $this->fail('Non-owner was allowed to change stock status.');
        } catch (HttpException $error) {
            $this->assertSame(403, $error->getStatusCode());
        }
    }

    public function test_owner_must_select_products(): void
    {
        $this->signIn('business_owner');
        $service = Mockery::mock(StockService::class);
        $service->shouldNotReceive('getOrCreateStock');
        try {
            (new InventoryController($service))->markSelectedCorrect(Request::create('/', 'POST', ['product_ids' => []]));
            $this->fail('Empty selection was accepted.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('product_ids', $error->errors());
        }
    }

    public function test_owner_marks_only_eligible_selected_products_and_records_checker(): void
    {
        $this->signIn('business_owner');
        $this->allowBranch();
        $service = Mockery::mock(StockService::class);
        foreach ([11, 12] as $id) {
            $stock = Mockery::mock(ProductStock::class);
            $stock->shouldReceive('update')->once()->with(Mockery::on(fn ($data) =>
                $data['is_stock_correct'] === true && $data['stock_checked_by'] === 7
                && isset($data['stock_checked_at']) && !isset($data['quantity'])
            ))->andReturn(true);
            $service->shouldReceive('getOrCreateStock')->once()->with($id, 9, 3)->andReturn($stock);
        }
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($callback) => $callback());

        $this->withProductIds([11, 12], function () use ($service) {
            $response = (new InventoryController($service))->markSelectedCorrect(Request::create('/', 'POST', [
                'branch_id' => 9, 'product_ids' => [11, 12],
            ]));
            $this->assertSame(302, $response->getStatusCode());
            $this->assertSame('2 selected products marked as Correct.', session('success'));
        });
    }

    public function test_selection_outside_branch_or_business_is_rejected_before_updates(): void
    {
        $this->signIn('business_owner');
        $this->allowBranch();
        $service = Mockery::mock(StockService::class);
        $service->shouldNotReceive('getOrCreateStock');
        $this->withProductIds([11], function () use ($service) {
            $this->expectException(ValidationException::class);
            (new InventoryController($service))->markSelectedCorrect(Request::create('/', 'POST', [
                'branch_id' => 9, 'product_ids' => [11, 12],
            ]));
        });
    }

    private function withProductIds(array $ids, callable $callback): void
    {
        DB::shouldReceive('raw')->andReturnUsing(fn ($value) => new \Illuminate\Database\Query\Expression($value));
        $originalResolver = Model::getConnectionResolver();
        $connection = Mockery::mock(MySqlConnection::class . '[select]', [null, 'testing']);
        $connection->shouldReceive('select')->once()->withArgs(function ($sql, $bindings) {
            $this->assertStringContainsString('`business_id` = ?', $sql);
            $this->assertStringContainsString('`branch_id` = ?', $sql);
            $this->assertStringContainsString('`product_stocks`.`product_id` = `products`.`id`', $sql);
            $this->assertSame([3, 'active', 11, 12, 9, 9, 0], $bindings);

            return true;
        })->andReturn(array_map(fn ($id) => (object) ['id' => $id], $ids));
        Model::setConnectionResolver(new ConnectionResolver(['' => $connection]));
        try {
            $callback();
        } finally {
            Model::setConnectionResolver($originalResolver);
        }
    }
}
