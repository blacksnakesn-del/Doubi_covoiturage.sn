<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Models\Reservation;
use App\Models\Trip;
use App\Notifications\PassengerCancelledReservationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PublicReservationController extends Controller
{
    public function show(string $token): Response
    {
        $reservation = Reservation::query()
            ->where('public_token', $token)
            ->with('trip:id,origin,destination,departure_at')
            ->firstOrFail();

        $canCancel = in_array(
            $reservation->status,
            [ReservationStatus::Pending, ReservationStatus::Confirmed],
            true,
        ) && $reservation->trip->departure_at->isFuture();

        return Inertia::render('reservations/Show', [
            'reservation' => [
                'status' => $reservation->status->value,
                'can_cancel' => $canCancel,
                'cancel_url' => $canCancel ? route('reservations.cancel', $token) : null,
                'seats' => $reservation->seats,
                'total_amount' => $reservation->total_amount,
                'trip' => [
                    'origin' => $reservation->trip->origin,
                    'destination' => $reservation->trip->destination,
                    'departure_at' => $reservation->trip->departure_at,
                ],
            ],
        ]);
    }

    public function cancel(string $token): RedirectResponse
    {
        $reservation = Reservation::query()
            ->where('public_token', $token)
            ->firstOrFail();

        DB::transaction(function () use ($reservation, $token): void {
            $trip = Trip::query()
                ->whereKey($reservation->trip_id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedReservation = Reservation::query()
                ->whereKey($reservation->id)
                ->where('public_token', $token)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array(
                $lockedReservation->status,
                [ReservationStatus::Pending, ReservationStatus::Confirmed],
                true,
            )) {
                throw ValidationException::withMessages([
                    'reservation' => 'Cette réservation ne peut plus être annulée.',
                ]);
            }

            if (! $trip->departure_at->isFuture()) {
                throw ValidationException::withMessages([
                    'reservation' => 'Une réservation ne peut plus être annulée après le départ.',
                ]);
            }

            if ($lockedReservation->status === ReservationStatus::Confirmed
                && ! in_array($trip->status, [TripStatus::Cancelled, TripStatus::Completed], true)) {
                $availableSeats = $trip->available_seats + $lockedReservation->seats;

                abort_if($availableSeats > $trip->total_seats, 409);

                $trip->update([
                    'available_seats' => $availableSeats,
                    'status' => $availableSeats === 0 ? TripStatus::Full : TripStatus::Published,
                ]);
            }

            $lockedReservation->update(['status' => ReservationStatus::Cancelled]);
        });

        $reservation->refresh()->load('trip.driver');
        $reservation->trip->driver->notify(
            new PassengerCancelledReservationNotification($reservation),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Votre réservation a été annulée.',
        ]);

        return redirect()->route('reservations.show', $token);
    }
}
