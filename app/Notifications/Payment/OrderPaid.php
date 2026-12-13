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
        $title = $this->order->itemTitle() ?? 'your order';

        $mail = (new MailMessage)
            ->subject('Your purchase is confirmed ('.$this->order->order_number.')')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Thank you. We received your payment of '.Money::format($this->order->total).' for "'.$title.'".')
            ->line('Order number: '.$this->order->order_number);

        if ($this->order->isForQuiz()) {
            $mail->line('Your account is now active. Log in to take your quiz — as many times as you like.')
                ->action('Log in', route('login'));
        } else {
            $mail->line('Your premium access is now active.')
                ->action('View your receipt', route('orders.receipt', $this->order));
        }

        return $mail->line('Keep this email for your records.');
    }
}
