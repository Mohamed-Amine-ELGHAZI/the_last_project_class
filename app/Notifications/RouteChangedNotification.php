<?php

namespace App\Notifications;

use App\Models\RouteAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RouteChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly RouteAlert $alert
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $severityEmoji = match ($this->alert->severity) {
            'critical' => '🚨',
            'warning'  => '⚠️',
            default    => 'ℹ️',
        };

        return (new MailMessage)
            ->subject("{$severityEmoji} Bus Route Alert — {$this->alert->alert_type}")
            ->greeting("Hello {$notifiable->name},")
            ->line("**Bus {$this->alert->bus->plate_number}** has a route update:")
            ->line($this->alert->message)
            ->action('View Alert', url("/route-alerts/{$this->alert->id}"))
            ->line('We apologize for any inconvenience.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'       => 'route_alert',
            'alert_id'   => $this->alert->id,
            'alert_type' => $this->alert->alert_type,
            'severity'   => $this->alert->severity,
            'message'    => $this->alert->message,
            'bus_id'     => $this->alert->bus_id,
            'route_id'   => $this->alert->route_id,
        ];
    }
}
