<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/Dashboard', [
            'stats' => [
                'active_drivers' => User::query()
                    ->where('role', UserRole::Driver)
                    ->where('status', UserStatus::Active)
                    ->count(),
                'active_companies' => User::query()
                    ->where('role', UserRole::Company)
                    ->where('status', UserStatus::Active)
                    ->count(),
                'pending_accounts' => User::query()
                    ->whereIn('role', [UserRole::Driver, UserRole::Company])
                    ->where('status', UserStatus::Pending)
                    ->count(),
                'upcoming_trips' => Trip::query()
                    ->whereIn('status', [TripStatus::Published, TripStatus::Full])
                    ->where('departure_at', '>', now())
                    ->count(),
                'pending_reservations' => Reservation::query()
                    ->where('status', ReservationStatus::Pending)
                    ->count(),
                'total_reservations' => Reservation::query()->count(),
            ],
        ]);
    }
}
