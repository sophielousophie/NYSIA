<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerifyAccountEmail extends Notification
{
    public function __construct(public readonly string $token) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $url = rtrim(config('auth.frontend_url'), '/').'/verifier-email?'.http_build_query([
            'email' => $notifiable->email,
            'token' => $this->token,
        ]);

        return (new MailMessage)
            ->subject('Vérifie ton adresse email')
            ->greeting('Bonjour !')
            ->line('Confirme ton adresse email pour accéder à tes documents.')
            ->action('Vérifier mon adresse email', $url)
            ->line('Ce lien est valable '.config('auth.verification_expire').' minutes.');
    }
}
