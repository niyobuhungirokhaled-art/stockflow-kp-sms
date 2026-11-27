<?php

namespace App\Notifications;

use App\Models\Purchase;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class UnpaidPurchaseNotification extends Notification
{
    use Queueable;

    public function __construct(protected Purchase $purchase) {}

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $currency = business_setting('currency', 'TZS');
        return (new MailMessage)
            ->subject("Reminder: Unpaid Purchase {$this->purchase->purchase_no}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Purchase reference {$this->purchase->purchase_no} from supplier " . ($this->purchase->supplier->name ?? 'N/A') . " has an outstanding balance of " . number_format($this->purchase->due_amount, 2) . " {$currency}.")
            ->line("Purchase Date: " . $this->purchase->purchase_date->format('d M Y'))
            ->line("Due Date: " . ($this->purchase->due_date ? $this->purchase->due_date->format('d M Y') : 'N/A'))
            ->action('View Purchase Details', route('tenant.purchases.show', $this->purchase->id))
            ->line('Thank you for using StockFlow!');
    }

    public function toArray($notifiable): array
    {
        $currency = business_setting('currency', 'TZS');
        return [
            'purchase_id' => $this->purchase->id,
            'purchase_no' => $this->purchase->purchase_no,
            'due_amount' => $this->purchase->due_amount,
            'supplier_name' => $this->purchase->supplier->name ?? null,
            'message' => "Purchase {$this->purchase->purchase_no} has an outstanding balance of " . number_format($this->purchase->due_amount, 2) . " {$currency}.",
        ];
    }
}
