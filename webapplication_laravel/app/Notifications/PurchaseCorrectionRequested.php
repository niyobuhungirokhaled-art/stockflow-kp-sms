<?php

namespace App\Notifications;

use App\Models\Purchase;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PurchaseCorrectionRequested extends Notification
{
    public function __construct(public Purchase $purchase, public string $reason, public string $requestedBy) {}

    public function via($notifiable): array
    {
        return filled($notifiable->email) ? ['database', 'mail'] : ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => __('accounting.purchase_correction_title'),
            'purchase_id' => $this->purchase->id,
            'purchase_no' => $this->purchase->purchase_no,
            'reason' => $this->reason,
            'requested_by' => $this->requestedBy,
            'message' => __('accounting.purchase_correction_message', [
                'no' => $this->purchase->purchase_no, 'name' => $this->requestedBy,
            ]).' '.$this->reason,
            'url' => route('tenant.purchases.edit', $this->purchase),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);
        return (new MailMessage)->subject($data['title'])
            ->line($data['message'])
            ->action(__('accounting.purchase_correction_edit'), $data['url']);
    }
}
