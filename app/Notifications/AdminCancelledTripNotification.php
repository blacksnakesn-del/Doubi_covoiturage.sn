<?php

namespace App\Notifications;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class AdminCancelledTripNotification extends ReservationNotification
{
    public function __construct(private readonly Trip $trip) {}

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Un administrateur a annulé votre trajet')
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line('Un administrateur a annulé le trajet '.$this->trip->origin.' → '.$this->trip->destination.'.')
            ->action('Consulter mes trajets', route('driver.trips.index'));
    }

    public function toTwilio(object $notifiable): TwilioMessage
    {
        return new TwilioMessage(
            "DOUBI : un administrateur a annulé votre trajet {$this->trip->origin} → {$this->trip->destination}.",
        );
    }
}
