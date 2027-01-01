<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Models\Reservation;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TripCancellationService
{
    /**
     * @return Collection<int, Reservation>
     */
    public function cancel(Trip $trip): Collection
    {
        return DB::transaction(function () use ($trip): Collection {
            $lockedTrip = Trip::query()->whereKey($trip->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedTrip->status, [TripStatus::Published, TripStatus::Full], true)
                || ! $lockedTrip->departure_at->isFuture()) {
                throw ValidationException::withMessages([
                    'trip' => 'Seul un trajet publié ou complet dont le départ est à venir peut être annulé.',
                ]);
            }

            $reservations = $lockedTrip->reservations()
                ->whereIn('status', [ReservationStatus::Pending, ReservationStatus::Confirmed])
                ->lockForUpdate()
                ->get();

            $lockedTrip->update(['status' => TripStatus::Cancelled]);
            $lockedTrip->reservations()
                ->whereIn('status', [ReservationStatus::Pending, ReservationStatus::Confirmed])
                ->update(['status' => ReservationStatus::Cancelled]);

            return $reservations;
        });
    }
}
