<?php

namespace App\Notifications;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class NewReservationNotification extends ReservationNotification
{
    public function __construct(private readonly Reservation $reservation) {}

    public function toMail(User $notifiable): MailMessage
    {
        $reservation = $this->reservation->loadMissing('trip');

        return (new MailMessage)
            ->subject('Nouvelle demande de réservation')
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line($reservation->passenger_name.' demande '.$reservation->seats.' place(s) pour votre trajet.')
            ->line($reservation->trip->origin.' → '.$reservation->trip->destination)
            ->line('Contact passager : '.$reservation->passenger_phone)
            ->action('Gérer les réservations', route('driver.reservations.index'));
    }

    public function toTwilio(object $notifiable): TwilioMessage
    {
        $reservation = $this->reservation->loadMissing('trip');

        return new TwilioMessage(
            "DOUBI : {$reservation->passenger_name} demande {$reservation->seats} place(s) sur {$reservation->trip->origin} → {$reservation->trip->destination}. Consultez vos réservations.",
        );
    }
}
