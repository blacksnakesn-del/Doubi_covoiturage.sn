<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Notifications\Messages\MailMessage;

class TripCancelledNotification extends ReservationNotification
{
    public function __construct(private readonly Reservation $reservation) {}

    public function toMail(object $notifiable): MailMessage
    {
        $reservation = $this->reservation->loadMissing('trip');

        return (new MailMessage)
            ->subject('Votre trajet a été annulé')
            ->greeting('Bonjour '.$reservation->passenger_name.',')
            ->line('Le trajet '.$reservation->trip->origin.' → '.$reservation->trip->destination.' a été annulé.')
            ->line('Votre réservation a également été annulée.')
            ->action('Consulter ma réservation', route('reservations.show', $reservation->public_token));
    }

    public function toTwilio(object $notifiable): TwilioMessage
    {
        $reservation = $this->reservation->loadMissing('trip');

        return new TwilioMessage(
            "DOUBI : le trajet {$reservation->trip->origin} → {$reservation->trip->destination} est annulé. Votre réservation est annulée. Suivi : ".route('reservations.show', $reservation->public_token),
        );
    }
}
