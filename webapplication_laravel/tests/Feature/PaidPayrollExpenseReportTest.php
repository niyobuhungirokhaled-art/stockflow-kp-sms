<?php
namespace Tests\Feature;

use App\Services\Tenant\Reports\ExpenseReportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\Support\StockLifecycleTestCase;

class PaidPayrollExpenseReportTest extends StockLifecycleTestCase
{
    public function test_paid_salary_totals_follow_business_branch_and_payment_date(): void
    {
        app()->setLocale('en');
        Schema::create('payroll_items', function (Blueprint $t) {
            $t->id(); $t->integer('business_id'); $t->integer('branch_id');
        });
        Schema::create('payroll_payments', function (Blueprint $t) {
            $t->id(); $t->integer('business_id'); $t->integer('payroll_item_id');
            $t->decimal('amount', 18, 2); $t->date('payment_date');
        });
        foreach ([[1,1,1], [2,1,2], [3,2,1], [4,1,1]] as [$id,$business,$branch]) {
            DB::table('payroll_items')->insert(['id'=>$id,'business_id'=>$business,'branch_id'=>$branch]);
        }
        foreach ([[1,1,100,'2026-11-10'], [1,1,50,'2026-11-20'], [1,1,70,'2026-10-20'], [1,2,200,'2026-11-10'], [2,3,500,'2026-11-10']] as [$business,$item,$amount,$date]) {
            DB::table('payroll_payments')->insert(['business_id'=>$business,'payroll_item_id'=>$item,'amount'=>$amount,'payment_date'=>$date]);
        }
        DB::table('expenses')->insert(['business_id'=>1,'branch_id'=>1,'title'=>'Rent','category'=>'Rent','amount'=>25,'expense_date'=>'2026-11-10']);
        $service = new ExpenseReportService;
        $filters = ['branch_id'=>1,'date_range'=>'custom','from_date'=>'2026-11-01','to_date'=>'2026-11-30'];
        $summary = $service->getExpenseSummary($filters, true);
        $this->assertEquals(175, $summary['total_amount']);
        $this->assertEquals(3, $summary['count']);
        $categories = $service->getExpensesByCategory($filters, true);
        $this->assertSame('Paid salaries', $categories->first()->category);
        $this->assertEquals(150, $categories->first()->total_amount);
        $this->assertEquals(2, $categories->first()->expense_count);
        $this->assertEquals(175, $categories->sum('total_amount'));
        $this->assertEquals(25, $service->getExpenseSummary($filters)['total_amount']);
        unset($filters['branch_id']);
        $this->assertEquals(375, $service->getExpenseSummary($filters, true)['total_amount']);
        Schema::drop('payroll_payments');
        $this->assertEquals(25, $service->getExpenseSummary($filters, true)['total_amount']);
    }
}
