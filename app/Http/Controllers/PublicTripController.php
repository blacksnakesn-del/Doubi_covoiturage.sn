<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Models\Reservation;
use App\Models\Trip;
use App\Notifications\NewReservationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PublicTripController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'origin' => ['nullable', 'string', 'max:255'],
            'destination' => ['nullable', 'string', 'max:255'],
            'date' => ['nullable', 'date'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:9'],
        ]);

        $trips = Trip::query()
            ->with([
                'driver' => fn ($query) => $query
                    ->select('id', 'name')
                    ->withAvg('tripReviews', 'rating')
                    ->withCount('tripReviews'),
                'vehicle:id,brand,model,color,seats',
            ])
            ->where('status', TripStatus::Published)
            ->where('departure_at', '>=', now())
            ->when($validated['origin'] ?? null, fn ($query, $origin) => $query->where('origin', 'like', '%'.$origin.'%'))
            ->when($validated['destination'] ?? null, fn ($query, $destination) => $query->where('destination', 'like', '%'.$destination.'%'))
            ->when($validated['date'] ?? null, fn ($query, $date) => $query->whereDate('departure_at', $date))
            ->when($validated['seats'] ?? null, fn ($query, $seats) => $query->where('available_seats', '>=', $seats))
            ->orderBy('departure_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('trips/Index', [
            'trips' => $trips,
            'filters' => $validated,
        ]);
    }

    public function show(Trip $trip): Response
    {
        abort_unless(
            $trip->status === TripStatus::Published && $trip->departure_at->isFuture(),
            404,
        );

        return Inertia::render('trips/Show', [
            'trip' => $trip->load([
                'driver' => fn ($query) => $query
                    ->select('id', 'name')
                    ->withAvg('tripReviews', 'rating')
                    ->withCount('tripReviews'),
                'vehicle:id,brand,model,color,seats',
            ]),
        ]);
    }

    public function reserve(Request $request, Trip $trip): RedirectResponse
    {
        abort_unless(
            $trip->status === TripStatus::Published && $trip->departure_at->isFuture(),
            404,
        );

        $validated = $request->validate([
            'passenger_name' => ['required', 'string', 'max:255'],
            'passenger_phone' => ['required', 'string', 'max:30'],
            'passenger_email' => ['nullable', 'email', 'max:255'],
            'seats' => ['required', 'integer', 'min:1', 'max:9'],
        ]);

        $reservation = DB::transaction(function () use ($trip, $validated): Reservation {
            $trip = Trip::query()->whereKey($trip->id)->lockForUpdate()->firstOrFail();

            abort_unless(
                $trip->status === TripStatus::Published && $trip->departure_at->isFuture(),
                409,
            );

            if ($validated['seats'] > $trip->available_seats) {
                throw ValidationException::withMessages([
                    'seats' => 'Le nombre de places demandées dépasse les places disponibles.',
                ]);
            }

            return Reservation::create([
                'trip_id' => $trip->id,
                'passenger_name' => $validated['passenger_name'],
                'passenger_phone' => $validated['passenger_phone'],
                'passenger_email' => $validated['passenger_email'] ?? null,
                'seats' => $validated['seats'],
                'total_amount' => $validated['seats'] * $trip->price,
                'status' => ReservationStatus::Pending,
            ]);
        });

        $trip->loadMissing('driver');
        $trip->driver->notify(new NewReservationNotification($reservation));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Votre demande de réservation a été envoyée au conducteur.',
        ]);

        return redirect()->route('reservations.show', $reservation->public_token);
    }
}
