<?php

namespace App\Notifications\Payment;

use App\Models\Order;
use App\Support\Money;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPaid extends Notification
{
    public function __construct(private readonly Order $order) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your enrolment is confirmed ('.$this->order->order_number.')')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Thank you. We received your payment of '.Money::format($this->order->total).' for "'.$this->order->course->title.'".')
            ->line('Order number: '.$this->order->order_number)
            ->line('Your premium access is now active.')
            ->action('View your receipt', route('orders.receipt', $this->order))
            ->line('Keep this email for your records.');
    }
}
