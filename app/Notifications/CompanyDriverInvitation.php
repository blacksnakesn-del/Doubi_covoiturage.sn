<?php

namespace App\Notifications;

use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CompanyDriverInvitation extends Notification
{
    public function __construct(private readonly CompanyProfile $company) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Invitation à rejoindre '.$this->company->company_name)
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line($this->company->company_name.' vous invite à rejoindre son équipe de conducteurs.')
            ->action('Consulter l’invitation', route('driver.company-invitation.show'))
            ->line('Vous pourrez accepter ou refuser cette invitation après connexion.');
    }
}
