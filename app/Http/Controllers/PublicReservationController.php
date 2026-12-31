<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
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

        return Inertia::render('reservations/Show', [
            'reservation' => [
                'status' => $reservation->status->value,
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
}
