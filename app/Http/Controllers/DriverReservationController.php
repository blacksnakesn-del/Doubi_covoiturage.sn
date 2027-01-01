<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Models\Reservation;
use App\Models\Trip;
use App\Notifications\ReservationDecisionNotification;
use App\Notifications\ReservationReminderNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DriverReservationController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('driver/reservations/Index', [
            'reservations' => Reservation::query()
                ->whereHas('trip', fn ($query) => $query->where('driver_id', $request->user()->id))
                ->with('trip:id,origin,destination,departure_at,price')
                ->latest()
                ->paginate(12),
        ]);
    }

    public function accept(Request $request, Reservation $reservation): RedirectResponse
    {
        $tripId = $this->tripIdForOwnedReservation($request, $reservation);

        DB::transaction(function () use ($request, $reservation, $tripId): void {
            $trip = Trip::query()->whereKey($tripId)->lockForUpdate()->firstOrFail();
            $reservation = Reservation::query()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            $this->ensureReservationIsPending($reservation, $trip, $request);
            abort_unless(
                in_array($trip->status, [TripStatus::Published, TripStatus::Full], true)
                    && $trip->departure_at->isFuture(),
                409,
            );

            if ($reservation->seats > $trip->available_seats) {
                throw ValidationException::withMessages([
                    'seats' => 'Il ne reste pas assez de places pour accepter cette demande.',
                ]);
            }

            $reservation->update(['status' => ReservationStatus::Confirmed]);

            $availableSeats = $trip->available_seats - $reservation->seats;
            $trip->update([
                'available_seats' => $availableSeats,
                'status' => $availableSeats === 0 ? TripStatus::Full : TripStatus::Published,
            ]);
        });

        $this->notifyPassenger($reservation, ReservationStatus::Confirmed);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'La réservation a été acceptée.',
        ]);

        return redirect()->route('driver.reservations.index');
    }

    public function refuse(Request $request, Reservation $reservation): RedirectResponse
    {
        $tripId = $this->tripIdForOwnedReservation($request, $reservation);

        DB::transaction(function () use ($request, $reservation, $tripId): void {
            $trip = Trip::query()->whereKey($tripId)->lockForUpdate()->firstOrFail();
            $reservation = Reservation::query()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            $this->ensureReservationIsPending($reservation, $trip, $request);
            $reservation->update(['status' => ReservationStatus::Refused]);
        });

        $this->notifyPassenger($reservation, ReservationStatus::Refused);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'La demande de réservation a été refusée.',
        ]);

        return redirect()->route('driver.reservations.index');
    }

    private function tripIdForOwnedReservation(Request $request, Reservation $reservation): int
    {
        $tripId = Reservation::query()
            ->whereKey($reservation->id)
            ->whereHas('trip', fn ($query) => $query->where('driver_id', $request->user()->id))
            ->value('trip_id');

        abort_if($tripId === null, 404);

        return (int) $tripId;
    }

    private function ensureReservationIsPending(
        Reservation $reservation,
        Trip $trip,
        Request $request,
    ): void {
        abort_unless($trip->driver_id === $request->user()->id, 404);
        abort_unless(
            $reservation->trip_id === $trip->id
                && $reservation->status === ReservationStatus::Pending,
            409,
        );
    }

    private function notifyPassenger(Reservation $reservation, ReservationStatus $decision): void
    {
        $reservation->refresh()->load('trip');
        $recipient = Notification::route('twilio', $reservation->passenger_phone);

        if ($reservation->passenger_email !== null) {
            $recipient->route('mail', $reservation->passenger_email);
        }

        $recipient->notify(new ReservationDecisionNotification($reservation, $decision));

        if ($decision === ReservationStatus::Confirmed) {
            $this->scheduleReminders($reservation, $recipient);
        }
    }

    private function scheduleReminders(Reservation $reservation, AnonymousNotifiable $recipient): void
    {
        foreach ([24, 1] as $hoursBeforeDeparture) {
            $sendAt = $reservation->trip->departure_at->copy()->subHours($hoursBeforeDeparture);

            if ($sendAt->isFuture()) {
                $recipient->notify(
                    (new ReservationReminderNotification($reservation, $hoursBeforeDeparture))->delay($sendAt),
                );
            }
        }
    }
}
