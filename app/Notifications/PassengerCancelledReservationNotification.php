<?php

namespace App\Notifications;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class PassengerCancelledReservationNotification extends ReservationNotification
{
    public function __construct(private readonly Reservation $reservation) {}

    public function toMail(User $notifiable): MailMessage
    {
        $reservation = $this->reservation->loadMissing('trip');

        return (new MailMessage)
            ->subject('Un passager a annulé sa réservation')
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line($reservation->passenger_name.' a annulé sa demande de '.$reservation->seats.' place(s).')
            ->line($reservation->trip->origin.' → '.$reservation->trip->destination)
            ->action('Consulter mes réservations', route('driver.reservations.index'));
    }

    public function toTwilio(object $notifiable): TwilioMessage
    {
        $reservation = $this->reservation->loadMissing('trip');

        return new TwilioMessage(
            "DOUBI : {$reservation->passenger_name} a annulé sa réservation ({$reservation->trip->origin} → {$reservation->trip->destination}).",
        );
    }
}
