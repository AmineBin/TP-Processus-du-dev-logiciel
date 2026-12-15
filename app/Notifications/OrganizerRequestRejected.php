<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Informe le demandeur du refus, motif compris ; aucun compte n’existe à notifier. */
class OrganizerRequestRejected extends Notification
{
    public function __construct(
        private readonly string $username,
        private readonly string $reason,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Ta demande de compte organisateur est refusée')
            ->greeting('Bonjour '.$this->username.',')
            ->line('Un administrateur a refusé ta demande de compte organisateur.')
            ->line('**Motif :** '.$this->reason)
            ->line('Tu peux déposer une nouvelle demande en tenant compte de ce motif.');
    }
}
