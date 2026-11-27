<?php

namespace App\Notifications;

use App\Models\SalesLeadFollowUp;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class LeadFollowUpDue extends Notification
{
    public function __construct(public SalesLeadFollowUp $followUp) {}
    public function via($notifiable): array { return filled($notifiable->email) ? ['database', 'mail'] : ['database']; }
    public function toArray($notifiable): array
    {
        $lead = $this->followUp->lead;
        return ['title' => __('leads.reminder_title'), 'lead_id' => $lead->id, 'follow_up_id' => $this->followUp->id,
            'message' => __('leads.reminder_message', ['name' => $lead->customer_name, 'type' => __('leads.'.$this->followUp->type)]),
            'url' => route('tenant.leads.show', $lead)];
    }
    public function toMail($notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);
        return (new MailMessage)->subject($data['title'])->line($data['message'])
            ->line($this->followUp->notes ?? '')->action(__('leads.view'), $data['url']);
    }
}
