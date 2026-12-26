<?php

namespace App\Notifications;

use App\Models\User;
use App\Models\UserActivation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MemberInvitation extends Notification
{
    public function __construct(private readonly string $token) {}

    /**
     * @return array<int, string>
     */
    public function via(User $member): array
    {
        return ['mail'];
    }

    public function toMail(User $member): MailMessage
    {
        return (new MailMessage)
            ->subject('Activez votre compte '.config('app.name'))
            ->greeting("Bonjour {$member->name},")
            ->line('Votre responsable vous invite à rejoindre '.config('app.name').' pour emprunter du matériel.')
            ->action('Choisir mon mot de passe', $this->activationUrl())
            ->line('Ce lien est valable '.UserActivation::VALIDITY_DAYS." jours et ne peut être utilisé qu'une seule fois.")
            ->line("Si vous n'attendiez pas cette invitation, ignorez ce courriel.");
    }

    /**
     * Le jeton est placé après « # » : le navigateur ne l'envoie pas au serveur, il n'apparaît donc pas dans ses journaux.
     */
    public function activationUrl(): string
    {
        return rtrim(config('app.frontend_url'), '/').'/activation#token='.$this->token;
    }
}
