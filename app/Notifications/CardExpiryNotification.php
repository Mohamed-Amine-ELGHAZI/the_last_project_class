<?php

namespace App\Notifications;

use App\Models\SubscriptionCard;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CardExpiryNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly SubscriptionCard $card
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('⚠️ Your Bus Card Expires in 2 Days')
            ->greeting("Hello {$notifiable->name}!")
            ->line("Your subscription card **{$this->card->card_number}** will expire on **{$this->card->expires_at->format('F j, Y')}**.")
            ->line("Current Balance: **{$this->card->balance}**")
            ->action('Renew Your Card', url("/subscription-cards/{$this->card->id}/renew"))
            ->line('Renew now to keep enjoying uninterrupted service.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'        => 'card_expiry',
            'card_id'     => $this->card->id,
            'card_number' => $this->card->card_number,
            'expires_at'  => $this->card->expires_at->toDateString(),
            'balance'     => $this->card->balance,
            'message'     => "Your card {$this->card->card_number} expires in 2 days.",
        ];
    }
}
