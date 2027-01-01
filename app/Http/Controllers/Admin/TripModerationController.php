<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Trip;
use App\Notifications\AdminCancelledTripNotification;
use App\Notifications\TripCancelledNotification;
use App\Services\TripCancellationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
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

    public function cancel(Trip $trip, TripCancellationService $cancellationService): RedirectResponse
    {
        $reservations = $cancellationService->cancel($trip);
        $trip->refresh()->load('driver');
        Notification::send($trip->driver, new AdminCancelledTripNotification($trip));

        foreach ($reservations as $reservation) {
            $this->notifyPassenger($reservation);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Le trajet et ses réservations actives ont été annulés.',
        ]);

        return redirect()->route('admin.trips.index');
    }

    private function notifyPassenger(Reservation $reservation): void
    {
        $recipient = Notification::route('twilio', $reservation->passenger_phone);

        if ($reservation->passenger_email !== null) {
            $recipient->route('mail', $reservation->passenger_email);
        }

        $recipient->notify(new TripCancelledNotification($reservation));
    }
}
