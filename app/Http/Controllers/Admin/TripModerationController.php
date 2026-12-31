<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Http\Controllers\Controller;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TripModerationController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(TripStatus::class)],
        ]);

        $trips = Trip::query()
            ->with('driver:id,name')
            ->withCount([
                'reservations as pending_reservations_count' => fn (Builder $query) => $query
                    ->where('status', ReservationStatus::Pending),
                'reservations as confirmed_reservations_count' => fn (Builder $query) => $query
                    ->where('status', ReservationStatus::Confirmed),
            ])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query
                ->where('status', $status))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('origin', 'like', '%'.$search.'%')
                        ->orWhere('destination', 'like', '%'.$search.'%')
                        ->orWhereHas('driver', fn (Builder $driverQuery) => $driverQuery
                            ->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->latest('departure_at')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/trips/Index', [
            'trips' => $trips,
            'filters' => $filters,
            'statuses' => array_map(
                fn (TripStatus $status): array => [
                    'value' => $status->value,
                    'label' => match ($status) {
                        TripStatus::Draft => 'Brouillon',
                        TripStatus::Published => 'Publié',
                        TripStatus::Full => 'Complet',
                        TripStatus::Cancelled => 'Annulé',
                        TripStatus::Completed => 'Terminé',
                    },
                ],
                TripStatus::cases(),
            ),
        ]);
    }

    public function cancel(Trip $trip): RedirectResponse
    {
        DB::transaction(function () use ($trip): void {
            $lockedTrip = Trip::query()->whereKey($trip->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedTrip->status, [TripStatus::Published, TripStatus::Full], true)
                || ! $lockedTrip->departure_at->isFuture()) {
                throw ValidationException::withMessages([
                    'trip' => 'Seul un trajet publié ou complet dont le départ est à venir peut être annulé.',
                ]);
            }

            $lockedTrip->update(['status' => TripStatus::Cancelled]);
            $lockedTrip->reservations()
                ->whereIn('status', [ReservationStatus::Pending, ReservationStatus::Confirmed])
                ->update(['status' => ReservationStatus::Cancelled]);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Le trajet et ses réservations actives ont été annulés.',
        ]);

        return redirect()->route('admin.trips.index');
    }
}
