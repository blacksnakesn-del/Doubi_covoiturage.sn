<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReservationManagementController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(ReservationStatus::class)],
        ]);

        $reservations = Reservation::query()
            ->with([
                'trip:id,driver_id,origin,destination,departure_at',
                'trip.driver:id,name',
            ])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query
                ->where('status', $status))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('passenger_name', 'like', '%'.$search.'%')
                        ->orWhere('passenger_phone', 'like', '%'.$search.'%')
                        ->orWhere('passenger_email', 'like', '%'.$search.'%')
                        ->orWhereHas('trip', function (Builder $tripQuery) use ($search): void {
                            $tripQuery->where('origin', 'like', '%'.$search.'%')
                                ->orWhere('destination', 'like', '%'.$search.'%')
                                ->orWhereHas('driver', fn (Builder $driverQuery) => $driverQuery
                                    ->where('name', 'like', '%'.$search.'%'));
                        });
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/reservations/Index', [
            'reservations' => $reservations,
            'filters' => $filters,
            'statuses' => array_map(
                fn (ReservationStatus $status): array => [
                    'value' => $status->value,
                    'label' => match ($status) {
                        ReservationStatus::Pending => 'En attente',
                        ReservationStatus::Confirmed => 'Acceptée',
                        ReservationStatus::Refused => 'Refusée',
                        ReservationStatus::Cancelled => 'Annulée',
                        ReservationStatus::Completed => 'Terminée',
                    },
                ],
                ReservationStatus::cases(),
            ),
        ]);
    }
}
