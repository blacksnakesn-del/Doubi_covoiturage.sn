<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Models\Reservation;
use App\Models\Trip;
use App\Notifications\PassengerCancelledReservationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            ->with([
                'trip:id,driver_id,origin,destination,departure_at,status',
                'review:id,reservation_id,rating,comment',
            ])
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
                'can_review' => $reservation->status === ReservationStatus::Completed
                    && $reservation->trip->status === TripStatus::Completed
                    && $reservation->review === null,
                'review_url' => $reservation->status === ReservationStatus::Completed
                    && $reservation->trip->status === TripStatus::Completed
                    && $reservation->review === null
                    ? route('reservations.review', $token)
                    : null,
                'review' => $reservation->review ? [
                    'rating' => $reservation->review->rating,
                    'comment' => $reservation->review->comment,
                ] : null,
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

    public function storeReview(Request $request, string $token): RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);
        $reservation = Reservation::query()
            ->where('public_token', $token)
            ->firstOrFail();

        DB::transaction(function () use ($reservation, $token, $validated): void {
            $trip = Trip::query()
                ->whereKey($reservation->trip_id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedReservation = Reservation::query()
                ->whereKey($reservation->id)
                ->where('public_token', $token)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedReservation->status !== ReservationStatus::Completed
                || $trip->status !== TripStatus::Completed) {
                throw ValidationException::withMessages([
                    'review' => 'Vous pourrez donner votre avis une fois le trajet terminé.',
                ]);
            }

            if ($lockedReservation->review()->exists()) {
                throw ValidationException::withMessages([
                    'review' => 'Un avis a déjà été enregistré pour cette réservation.',
                ]);
            }

            $lockedReservation->review()->create([
                'driver_id' => $trip->driver_id,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ]);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Merci, votre avis a été enregistré.',
        ]);

        return redirect()->route('reservations.show', $token);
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
