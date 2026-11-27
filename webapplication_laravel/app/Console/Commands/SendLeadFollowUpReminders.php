<?php

namespace App\Console\Commands;

use App\Models\SalesLeadFollowUp;
use App\Services\Tenant\Leads\LeadReminderService;
use Illuminate\Console\Command;

class SendLeadFollowUpReminders extends Command
{
    protected $signature = 'leads:send-follow-ups';
    protected $description = 'Notify salespeople about due lead follow-ups';
    public function handle(LeadReminderService $reminders): int
    {
        $sent = 0;
        SalesLeadFollowUp::whereNull('completed_at')->whereNull('reminded_at')->where('scheduled_at', '<=', now())
            ->whereHas('lead', fn ($q) => $q->whereNotIn('status', ['won', 'lost']))
            ->chunkById(100, function ($rows) use ($reminders, &$sent) {
                foreach ($rows as $row) {
                    try { if ($reminders->send($row)) $sent++; } catch (\Throwable $e) { report($e); }
                }
            });
        $this->info("Lead follow-up notifications: {$sent}");
        return self::SUCCESS;
    }
}
