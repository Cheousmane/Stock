<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notification email contenant le code OTP 2FA du super-admin.
 */
class TwoFactorCodeNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Code de vérification administrateur')
            ->greeting('Vérification de sécurité')
            ->line('Utilisez ce code pour confirmer votre connexion super-admin :')
            ->line('**'.$this->code.'**')
            ->line('Ce code expire dans 10 minutes.')
            ->line('Si vous n’êtes pas à l’origine de cette tentative, changez immédiatement votre mot de passe.');
    }
}
