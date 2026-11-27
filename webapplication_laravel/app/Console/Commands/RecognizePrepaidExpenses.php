<?php

namespace App\Console\Commands;

use App\Models\Expense;
use App\Models\User;
use App\Services\Tenant\Accounting\AccountingAccess;
use App\Services\Tenant\Accounting\PrepaidExpenseService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RecognizePrepaidExpenses extends Command
{
    protected $signature = 'expenses:recognize-prepaid';

    protected $description = 'Post due monthly prepaid expenses once, without another cash payment';

    public function handle(PrepaidExpenseService $service): int
    {
        $failed = 0;
        Expense::where('is_prepaid', true)->whereNull('reversed_at')
            ->whereHas('prepaidAllocations', fn ($q) => $q->whereNull('journal_entry_id')->where('amount', '>', 0)
                ->whereDate('recognition_date', '<=', now()->toDateString()))
            ->chunkById(100, function ($expenses) use ($service, &$failed) {
                foreach ($expenses as $expense) {
                    try {
                        $owner = User::where('business_id', $expense->business_id)->where('role', 'business_owner')->first();
                        if (! $owner || ! app(AccountingAccess::class)->availableTo($owner)) {
                            continue;
                        }
                        $service->recognize($owner, $expense->id);
                    } catch (\Throwable $exception) {
                        $failed++;
                        Log::error('Prepaid expense recognition failed', ['expense_id' => $expense->id, 'error' => $exception->getMessage()]);
                        $this->error('Expense '.$expense->id.': '.$exception->getMessage());
                    }
                }
            });
        $this->info('Prepaid expense recognition finished. Failed: '.$failed);

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
