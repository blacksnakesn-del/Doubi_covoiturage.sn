<?php

namespace App\Http\Controllers;

use App\Enums\CompanyMembershipStatus;
use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\Vehicle;
use App\Notifications\TripCancelledNotification;
use App\Services\TripCancellationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DriverTripController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('driver/trips/Index', [
            'trips' => Trip::query()
                ->where('driver_id', $request->user()->id)
                ->with('vehicle:id,brand,model,registration')
                ->latest('departure_at')
                ->paginate(10),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('driver/trips/Form', [
            'trip' => null,
            'vehicles' => $this->vehiclesFor($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateTrip($request);
        $vehicle = Vehicle::query()->whereKey($validated['vehicle_id'])->firstOrFail();

        $this->ensureSeatsFitVehicle($validated['total_seats'], $vehicle->seats);

        Trip::create([
            ...$validated,
            'driver_id' => $request->user()->id,
            'available_seats' => $validated['total_seats'],
            'status' => TripStatus::Published,
        ]);

        return redirect()
            ->route('driver.trips.index')
            ->with('success', 'Votre trajet est publié.');
    }

    public function edit(Request $request, Trip $trip): Response
    {
        $this->ensureOwnsTrip($request, $trip);
        $this->ensureTripCanBeEdited($trip);

        return Inertia::render('driver/trips/Form', [
            'trip' => $trip,
            'vehicles' => $this->vehiclesFor($request),
        ]);
    }

    public function update(Request $request, Trip $trip): RedirectResponse
    {
        $this->ensureOwnsTrip($request, $trip);
        $this->ensureTripCanBeEdited($trip);

        $validated = $this->validateTrip($request);
        $vehicle = Vehicle::query()->whereKey($validated['vehicle_id'])->firstOrFail();

        $this->ensureSeatsFitVehicle($validated['total_seats'], $vehicle->seats);

        $trip->update([
            ...$validated,
            'available_seats' => $validated['total_seats'],
        ]);

        return redirect()
            ->route('driver.trips.index')
            ->with('success', 'Votre trajet a été modifié.');
    }

    public function cancel(
        Request $request,
        Trip $trip,
        TripCancellationService $cancellationService,
    ): RedirectResponse {
        $this->ensureOwnsTrip($request, $trip);
        $reservations = $cancellationService->cancel($trip);

        foreach ($reservations as $reservation) {
            $this->notifyPassenger($reservation);
        }

        return redirect()
            ->route('driver.trips.index')
            ->with('success', 'Votre trajet a été annulé.');
    }

    public function complete(Request $request, Trip $trip): RedirectResponse
    {
        DB::transaction(function () use ($request, $trip): void {
            $lockedTrip = Trip::query()
                ->whereKey($trip->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureOwnsTrip($request, $lockedTrip);
            abort_unless(
                in_array($lockedTrip->status, [TripStatus::Published, TripStatus::Full], true),
                409,
            );

            if ($lockedTrip->departure_at->isFuture()) {
                throw ValidationException::withMessages([
                    'trip' => 'Un trajet ne peut être terminé qu’après son départ.',
                ]);
            }

            if ($lockedTrip->reservations()->where('status', ReservationStatus::Pending)->exists()) {
                throw ValidationException::withMessages([
                    'trip' => 'Traitez les demandes de réservation en attente avant de terminer le trajet.',
                ]);
            }

            $lockedTrip->reservations()
                ->where('status', ReservationStatus::Confirmed)
                ->update(['status' => ReservationStatus::Completed]);
            $lockedTrip->update(['status' => TripStatus::Completed]);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Le trajet est terminé. Les passagers peuvent maintenant laisser un avis.',
        ]);

        return redirect()->route('driver.trips.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTrip(Request $request): array
    {
        return $request->validate([
            'vehicle_id' => [
                'required',
                'integer',
                Rule::exists('vehicles', 'id')->where(function ($query) use ($request): void {
                    $query->where('user_id', $request->user()->id);

                    if ($request->user()->company_id !== null
                        && $request->user()->company_membership_status === CompanyMembershipStatus::Active) {
                        $query->orWhere(fn ($companyVehicles) => $companyVehicles
                            ->where('user_id', $request->user()->company_id)
                            ->where('assigned_driver_id', $request->user()->id));
                    }
                }),
            ],
            'origin' => ['required', 'string', 'max:255', 'different:destination'],
            'destination' => ['required', 'string', 'max:255'],
            'departure_at' => ['required', 'date', 'after:now'],
            'price' => ['required', 'integer', 'min:1', 'max:100000000'],
            'total_seats' => ['required', 'integer', 'min:1', 'max:9'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function ensureOwnsTrip(Request $request, Trip $trip): void
    {
        abort_unless($trip->driver_id === $request->user()->id, 404);
    }

    private function notifyPassenger(Reservation $reservation): void
    {
        $recipient = Notification::route('twilio', $reservation->passenger_phone);

        if ($reservation->passenger_email !== null) {
            $recipient->route('mail', $reservation->passenger_email);
        }

        $recipient->notify(new TripCancelledNotification($reservation));
    }

    private function ensureTripCanBeEdited(Trip $trip): void
    {
        abort_unless(
            in_array($trip->status, [TripStatus::Published, TripStatus::Draft], true)
                && $trip->departure_at->isFuture(),
            409,
        );

        abort_if(
            $trip->reservations()
                ->whereIn('status', [ReservationStatus::Pending, ReservationStatus::Confirmed])
                ->exists(),
            409,
        );
    }

    private function ensureSeatsFitVehicle(int $seats, int $vehicleSeats): void
    {
        if ($seats > $vehicleSeats) {
            throw ValidationException::withMessages([
                'total_seats' => 'Le nombre de places proposé dépasse la capacité du véhicule.',
            ]);
        }
    }

    /**
     * @return Collection<int, Vehicle>
     */
    private function vehiclesFor(Request $request)
    {
        return Vehicle::query()
            ->where(function (Builder $query) use ($request): void {
                $query->where('user_id', $request->user()->id);

                if ($request->user()->company_id !== null
                    && $request->user()->company_membership_status === CompanyMembershipStatus::Active) {
                    $query->orWhere(fn (Builder $companyVehicles) => $companyVehicles
                        ->where('user_id', $request->user()->company_id)
                        ->where('assigned_driver_id', $request->user()->id));
                }
            })
            ->orderBy('brand')
            ->get(['id', 'brand', 'model', 'registration', 'seats']);
    }
}
