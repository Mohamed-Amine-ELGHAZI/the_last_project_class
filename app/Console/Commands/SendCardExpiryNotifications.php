<?php

namespace App\Console\Commands;

use App\Models\SubscriptionCard;
use App\Notifications\CardExpiryNotification;
use Illuminate\Console\Command;

class SendCardExpiryNotifications extends Command
{
    protected $signature   = 'cards:notify-expiry';
    protected $description = 'Send expiry notifications for subscription cards expiring in 2 days.';

    public function handle(): int
    {
        $cards = SubscriptionCard::pendingExpiryNotifications()
            ->with('user')
            ->get();

        if ($cards->isEmpty()) {
            $this->info('No expiring cards found.');
            return self::SUCCESS;
        }

        $this->info("Notifying {$cards->count()} user(s)...");

        foreach ($cards as $card) {
            $card->user->notify(new CardExpiryNotification($card));

            // Mark as notified so we don't spam them
            $card->update(['expiry_notified' => true]);

            $this->line(" ✓ Notified {$card->user->name} for card {$card->card_number}");
        }

        $this->info('Done.');
        return self::SUCCESS;
    }
}
