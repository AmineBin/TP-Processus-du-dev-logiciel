<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

/** Annonce l’approbation et porte le lien de confirmation du compte organisateur créé. */
class OrganizerRequestApproved extends VerifyEmail
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Ta demande de compte organisateur est approuvée')
            ->greeting('Bonjour '.$notifiable->nom_utilisateur.' !')
            ->line('Un administrateur a approuvé ta demande : ton compte organisateur est créé.')
            ->line('Confirme ton adresse e-mail pour pouvoir te connecter et créer tes tournois.')
            ->action('Confirmer mon adresse e-mail', $this->verificationUrl($notifiable));
    }
}
