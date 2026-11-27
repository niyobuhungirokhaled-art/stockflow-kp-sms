<?php

namespace App\Services\Tenant\Leads;

use App\Models\{SalesLead, SalesLeadFollowUp, User};
use App\Notifications\LeadFollowUpDue;
use Illuminate\Support\Facades\DB;

class LeadReminderService
{
    public function send(SalesLeadFollowUp $followUp): bool
    {
        return DB::transaction(function () use ($followUp) {
            $followUp = SalesLeadFollowUp::lockForUpdate()->find($followUp->id);
            if (!$followUp || $followUp->completed_at || $followUp->reminded_at || $followUp->scheduled_at->isFuture()) return false;
            $lead = $followUp->lead;
            if (!$lead || in_array($lead->status, ['won', 'lost'])) return false;
            $recipient = User::where('business_id', $lead->business_id)->where('status', 'active')->find($lead->assigned_to ?: $lead->created_by);
            if (!$recipient || !app(LeadAccess::class)->allows($recipient)
                || !SalesLead::visibleTo($recipient)->whereKey($lead->id)->exists()) return false;
            $notification = new LeadFollowUpDue($followUp);
            $recipient->notifyNow($notification, ['database']);
            $followUp->update(['reminded_at' => now()]);
            if (filled($recipient->email)) DB::afterCommit(function () use ($recipient, $notification) {
                try { $recipient->notifyNow($notification, ['mail']); } catch (\Throwable $e) { report($e); }
            });
            return true;
        });
    }
}
