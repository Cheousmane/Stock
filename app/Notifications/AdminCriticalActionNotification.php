<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notification envoyée lors d'une action admin critique.
 */
class AdminCriticalActionNotification extends Notification
{
    use Queueable;

    /** @param array<string, mixed> $payload */
    public function __construct(private readonly array $payload) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('[Alerte Admin] Action critique détectée')
            ->greeting('Action admin critique')
            ->line('Une action sensible a été effectuée sur le panneau super-admin.')
            ->line('Action : '.($this->payload['action'] ?? '-'))
            ->line('Acteur : '.($this->payload['actor_email'] ?? '-'))
            ->line('Requête : '.($this->payload['method'] ?? '-').' '.($this->payload['path'] ?? '-'))
            ->line('IP : '.($this->payload['ip'] ?? '-'))
            ->line('Date : '.($this->payload['at'] ?? '-'))
            ->line('Si vous n’êtes pas à l’origine de cette action, vérifiez immédiatement les journaux d’audit.');
    }
}
