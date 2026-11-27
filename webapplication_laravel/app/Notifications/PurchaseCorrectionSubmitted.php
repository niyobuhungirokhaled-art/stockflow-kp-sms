<?php

namespace App\Notifications;

use App\Models\Purchase;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PurchaseCorrectionSubmitted extends Notification
{
    public function __construct(public Purchase $purchase, public string $correctedBy) {}

    public function via($notifiable): array
    {
        return filled($notifiable->email) ? ['database', 'mail'] : ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => __('accounting.purchase_corrected_title'),
            'purchase_id' => $this->purchase->id,
            'purchase_no' => $this->purchase->purchase_no,
            'corrected_by' => $this->correctedBy,
            'message' => __('accounting.purchase_corrected_message', [
                'no' => $this->purchase->purchase_no, 'name' => $this->correctedBy,
            ]),
            'url' => route('tenant.accounting.payables.index', ['purchase_id' => $this->purchase->id]),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);
        return (new MailMessage)->subject($data['title'])->line($data['message'])
            ->line(__('accounting.purchase_correction_reason').': '.($this->purchase->correction_review['reason'] ?? ''))
            ->action(__('accounting.purchase_corrected_review'), $data['url']);
    }
}
