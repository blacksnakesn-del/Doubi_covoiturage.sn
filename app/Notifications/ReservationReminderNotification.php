<?php

namespace App\Notifications;

use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Models\Reservation;
use Illuminate\Notifications\Messages\MailMessage;

class ReservationReminderNotification extends ReservationNotification
{
    public function __construct(
        private readonly Reservation $reservation,
        private readonly int $hoursBeforeDeparture,
    ) {}

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return Reservation::query()
            ->whereKey($this->reservation->id)
            ->where('status', ReservationStatus::Confirmed)
            ->whereHas('trip', fn ($query) => $query
                ->whereIn('status', [TripStatus::Published, TripStatus::Full])
                ->where('departure_at', '>', now()))
            ->exists();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $reservation = $this->reservation->loadMissing('trip');
        $leadTime = $this->leadTimeLabel();

        return (new MailMessage)
            ->subject('Rappel : départ dans '.$leadTime)
            ->greeting('Bonjour '.$reservation->passenger_name.',')
            ->line($this->reminderMessage())
            ->line('Départ prévu le '.$reservation->trip->departure_at->format('d/m/Y à H:i').'.')
            ->action('Consulter ma réservation', route('reservations.show', $reservation->public_token));
    }

    public function toTwilio(object $notifiable): TwilioMessage
    {
        $this->reservation->loadMissing('trip');

        return new TwilioMessage(
            $this->reminderMessage().' Départ le '.$this->reservation->trip->departure_at->format('d/m/Y à H:i').'.',
        );
    }

    private function reminderMessage(): string
    {
        $reservation = $this->reservation->loadMissing('trip');

        return "DOUBI : rappel, votre trajet {$reservation->trip->origin} → {$reservation->trip->destination} part dans {$this->leadTimeLabel()}.";
    }

    private function leadTimeLabel(): string
    {
        return $this->hoursBeforeDeparture === 1 ? '1 heure' : '24 heures';
    }
}
