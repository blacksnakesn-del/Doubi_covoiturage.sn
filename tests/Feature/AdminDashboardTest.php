<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_displays_platform_activity_counts(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ]);
        User::factory()->count(2)->create([
            'role' => UserRole::Driver,
            'status' => UserStatus::Active,
        ]);
        User::factory()->create([
            'role' => UserRole::Driver,
            'status' => UserStatus::Pending,
        ]);
        User::factory()->create([
            'role' => UserRole::Company,
            'status' => UserStatus::Active,
        ]);
        User::factory()->create([
            'role' => UserRole::Company,
            'status' => UserStatus::Rejected,
        ]);

        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $upcomingTrip = $this->createTrip($driver, TripStatus::Published);
        $this->createTrip($driver, TripStatus::Completed);
        $this->createTrip($driver, TripStatus::Published, now()->subDay());
        $this->createReservation($upcomingTrip, ReservationStatus::Pending);
        $this->createReservation($upcomingTrip, ReservationStatus::Confirmed);

        $this->actingAs($admin)
            ->get(route('dashboard.admin'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/Dashboard')
                ->where('stats.active_drivers', 3)
                ->where('stats.active_companies', 1)
                ->where('stats.pending_accounts', 1)
                ->where('stats.upcoming_trips', 1)
                ->where('stats.pending_reservations', 1)
                ->where('stats.total_reservations', 2));
    }

    public function test_non_admin_cannot_access_admin_dashboard(): void
    {
        $driver = User::factory()->create([
            'role' => UserRole::Driver,
            'status' => UserStatus::Active,
        ]);

        $this->actingAs($driver)
            ->get(route('dashboard.admin'))
            ->assertForbidden();
    }

    public function test_suspended_admin_session_is_revoked_before_dashboard_access(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'status' => UserStatus::Suspended,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.admin'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }

    private function createTrip(
        User $driver,
        TripStatus $status,
        ?\DateTimeInterface $departureAt = null,
    ): Trip {
        return Trip::create([
            'driver_id' => $driver->id,
            'origin' => 'Dakar',
            'destination' => 'Thiès',
            'departure_at' => $departureAt ?? now()->addDay(),
            'price' => 2500,
            'total_seats' => 4,
            'available_seats' => 4,
            'status' => $status,
        ]);
    }

    private function createReservation(Trip $trip, ReservationStatus $status): Reservation
    {
        return Reservation::create([
            'trip_id' => $trip->id,
            'passenger_name' => 'Awa Diop',
            'passenger_phone' => '+221 77 123 45 67',
            'seats' => 1,
            'total_amount' => 2500,
            'status' => $status,
        ]);
    }
}
