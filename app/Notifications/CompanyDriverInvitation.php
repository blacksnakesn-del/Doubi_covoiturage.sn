<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CompanyDriverInvitation extends Notification
{
    public function __construct(private readonly User $company) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Invitation à rejoindre '.$this->company->companyProfile->company_name)
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line($this->company->companyProfile->company_name.' vous invite à rejoindre son équipe de conducteurs.')
            ->action('Consulter l’invitation', route('driver.company-invitation.show'))
            ->line('Vous pourrez accepter ou refuser cette invitation après connexion.');
    }
}
