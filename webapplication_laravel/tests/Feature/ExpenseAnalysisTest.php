<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\ExpenseAnalysisController;
use App\Services\Tenant\Accounting\AccountingAccess;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\Support\StockLifecycleTestCase;

class ExpenseAnalysisTest extends StockLifecycleTestCase
{
    public function test_analysis_scopes_business_branch_dates_and_excludes_reversed_expenses(): void
    {
        Schema::table('branches', fn (Blueprint $table) => $table->string('status')->default('active'));
        Schema::table('expenses', fn (Blueprint $table) => $table->timestamp('reversed_at')->nullable());
        foreach ([[1, 1, 100, 'Rent', null], [1, 1, 40, 'Rent', null], [1, 1, 200, 'Rent', '2026-11-05'], [2, 1, 500, 'Rent', null], [1, 2, 300, 'Rent', null]] as [$business, $branch, $amount, $category, $reversed]) {
            DB::table('expenses')->insert(['business_id' => $business, 'branch_id' => $branch, 'title' => 'Cost', 'amount' => $amount, 'category' => $category, 'expense_date' => '2026-11-10', 'reversed_at' => $reversed]);
        }
        $request = Request::create('/', 'GET', ['from' => '2026-11-01', 'to' => '2026-11-30', 'branch_id' => 1]);
        $request->setUserResolver(fn () => auth()->user());
        $access = \Mockery::mock(AccountingAccess::class);
        $access->shouldReceive('availableTo')->once()->andReturnTrue();
        $data = (new ExpenseAnalysisController)->index($request, $access)->getData();
        $this->assertSame(140.0, $data['total']);
        $this->assertSame(2, $data['count']);
        $this->assertSame('Rent', $data['categories']->first()->category);
        $this->assertCount(2, $data['expenses']);
        $this->assertTrue($data['daily']);
        $this->assertSame(140.0, $data['trend']->get('2026-11-10'));
        $this->assertSame(0.0, $data['trend']->get('2026-11-09'));

        auth()->user()->role = 'seller';
        $staffRequest = Request::create('/', 'GET', ['from' => '2026-11-01', 'to' => '2026-11-30']);
        $staffRequest->setUserResolver(fn () => auth()->user());
        $staffAccess = \Mockery::mock(AccountingAccess::class);
        $staffAccess->shouldReceive('availableTo')->once()->andReturnTrue();
        $staffData = (new ExpenseAnalysisController)->index($staffRequest, $staffAccess)->getData();
        $this->assertSame(140.0, $staffData['total']);
        $this->assertCount(1, $staffData['branches']);

        $blockedAccess = \Mockery::mock(AccountingAccess::class);
        $blockedAccess->shouldReceive('availableTo')->once()->andReturnFalse();
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        (new ExpenseAnalysisController)->index($staffRequest, $blockedAccess);
    }
}
