<?php

namespace App\Notifications;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Illuminate\Notifications\Messages\MailMessage;

class ReservationDecisionNotification extends ReservationNotification
{
    public function __construct(
        private readonly Reservation $reservation,
        private readonly ReservationStatus $decision,
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        $reservation = $this->reservation->loadMissing('trip');
        $accepted = $this->decision === ReservationStatus::Confirmed;

        return (new MailMessage)
            ->subject($accepted ? 'Votre réservation est acceptée' : 'Votre demande de réservation a été refusée')
            ->greeting('Bonjour '.$reservation->passenger_name.',')
            ->line($accepted
                ? 'Le conducteur a accepté votre demande de réservation.'
                : 'Le conducteur a refusé votre demande de réservation.')
            ->line($reservation->trip->origin.' → '.$reservation->trip->destination)
            ->action('Suivre ma réservation', route('reservations.show', $reservation->public_token));
    }

    public function toTwilio(object $notifiable): TwilioMessage
    {
        $reservation = $this->reservation->loadMissing('trip');
        $message = $this->decision === ReservationStatus::Confirmed
            ? 'a accepté'
            : 'a refusé';

        return new TwilioMessage(
            "DOUBI : le conducteur {$message} votre demande ({$reservation->trip->origin} → {$reservation->trip->destination}). Suivi : ".route('reservations.show', $reservation->public_token),
        );
    }
}
