<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReservationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_search_reservations_and_filter_by_status(): void
    {
        $admin = $this->createAdmin();
        $driver = User::factory()->create([
            'name' => 'Awa Diop',
            'role' => UserRole::Driver,
        ]);
        $trip = $this->createTrip($driver, 'Dakar', 'Thiès');
        $matchingReservation = $this->createReservation(
            $trip,
            ReservationStatus::Confirmed,
            'Moussa Fall',
            '+221 77 111 22 33',
            'moussa@example.com',
        );
        $this->createReservation(
            $trip,
            ReservationStatus::Pending,
            'Fatou Ndiaye',
            '+221 77 444 55 66',
            'fatou@example.com',
        );

        $this->actingAs($admin)
            ->get(route('admin.reservations.index', [
                'search' => 'moussa@example.com',
                'status' => ReservationStatus::Confirmed->value,
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/reservations/Index')
                ->where('filters.search', 'moussa@example.com')
                ->where('filters.status', 'confirmed')
                ->has('reservations.data', 1)
                ->where('reservations.data.0.id', $matchingReservation->id)
                ->where('reservations.data.0.trip.driver.name', 'Awa Diop')
                ->missing('reservations.data.0.public_token')
                ->has('statuses', count(ReservationStatus::cases())));
    }

    public function test_admin_reservation_search_matches_trip_details_and_driver(): void
    {
        $admin = $this->createAdmin();
        $driver = User::factory()->create([
            'name' => 'Ibrahima Sarr',
            'role' => UserRole::Driver,
        ]);
        $trip = $this->createTrip($driver, 'Saint-Louis', 'Louga');
        $reservation = $this->createReservation(
            $trip,
            ReservationStatus::Pending,
            'Awa Diop',
            '+221 77 111 22 33',
            null,
        );

        $this->actingAs($admin)
            ->get(route('admin.reservations.index', ['search' => 'Saint-Louis']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('reservations.data', 1)
                ->where('reservations.data.0.id', $reservation->id));
    }

    public function test_invalid_reservation_status_filter_is_rejected(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('admin.reservations.index', ['status' => 'unknown']))
            ->assertSessionHasErrors('status');
    }

    public function test_non_admin_cannot_access_reservation_management(): void
    {
        $driver = User::factory()->create([
            'role' => UserRole::Driver,
            'status' => UserStatus::Active,
        ]);

        $this->actingAs($driver)
            ->get(route('admin.reservations.index'))
            ->assertForbidden();
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ]);
    }

    private function createTrip(User $driver, string $origin, string $destination): Trip
    {
        return Trip::create([
            'driver_id' => $driver->id,
            'origin' => $origin,
            'destination' => $destination,
            'departure_at' => now()->addDay(),
            'price' => 2500,
            'total_seats' => 4,
            'available_seats' => 3,
        ]);
    }

    private function createReservation(
        Trip $trip,
        ReservationStatus $status,
        string $name,
        string $phone,
        ?string $email,
    ): Reservation {
        return Reservation::create([
            'trip_id' => $trip->id,
            'passenger_name' => $name,
            'passenger_phone' => $phone,
            'passenger_email' => $email,
            'seats' => 1,
            'total_amount' => 2500,
            'status' => $status,
        ]);
    }
}
