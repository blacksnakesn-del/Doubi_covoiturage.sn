<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\AdminCancelledTripNotification;
use App\Notifications\TripCancelledNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminTripModerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_admin_can_list_trips_and_filter_by_status_and_search(): void
    {
        $admin = $this->createAdmin();
        $driver = User::factory()->create([
            'name' => 'Awa Diop',
            'role' => UserRole::Driver,
        ]);
        $matchingTrip = $this->createTrip($driver, 'Dakar', 'Thiès', TripStatus::Published);
        $this->createTrip($driver, 'Saint-Louis', 'Louga', TripStatus::Cancelled);

        $this->actingAs($admin)
            ->get(route('admin.trips.index', [
                'search' => 'Awa',
                'status' => TripStatus::Published->value,
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/trips/Index')
                ->where('filters.search', 'Awa')
                ->where('filters.status', 'published')
                ->has('trips.data', 1)
                ->where('trips.data.0.id', $matchingTrip->id)
                ->where('trips.data.0.driver.name', 'Awa Diop')
                ->has('statuses', count(TripStatus::cases())));
    }

    public function test_admin_can_cancel_upcoming_trip_and_its_active_reservations(): void
    {
        $admin = $this->createAdmin();
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $trip = $this->createTrip($driver, status: TripStatus::Full);
        $pending = $this->createReservation($trip, ReservationStatus::Pending);
        $confirmed = $this->createReservation($trip, ReservationStatus::Confirmed);
        $this->createReservation($trip, ReservationStatus::Refused);
        $this->createReservation($trip, ReservationStatus::Cancelled);

        $this->actingAs($admin)
            ->post(route('admin.trips.cancel', $trip))
            ->assertRedirect(route('admin.trips.index'));

        $this->assertDatabaseHas('trips', [
            'id' => $trip->id,
            'status' => TripStatus::Cancelled,
        ]);
        $this->assertDatabaseHas('reservations', [
            'id' => $pending->id,
            'status' => ReservationStatus::Cancelled,
        ]);
        $this->assertDatabaseHas('reservations', [
            'id' => $confirmed->id,
            'status' => ReservationStatus::Cancelled,
        ]);
        $this->assertDatabaseHas('reservations', [
            'trip_id' => $trip->id,
            'status' => ReservationStatus::Refused,
        ]);
        Notification::assertSentTo($driver, AdminCancelledTripNotification::class);
        Notification::assertSentOnDemandTimes(TripCancelledNotification::class, 2);
    }

    public function test_admin_cannot_cancel_past_completed_or_already_cancelled_trip(): void
    {
        $admin = $this->createAdmin();
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $pastTrip = $this->createTrip(
            $driver,
            status: TripStatus::Published,
            departureAt: now()->subMinute(),
        );
        $completedTrip = $this->createTrip($driver, status: TripStatus::Completed);
        $cancelledTrip = $this->createTrip($driver, status: TripStatus::Cancelled);

        $this->actingAs($admin)
            ->post(route('admin.trips.cancel', $pastTrip))
            ->assertSessionHasErrors('trip');
        $this->post(route('admin.trips.cancel', $completedTrip))
            ->assertSessionHasErrors('trip');
        $this->post(route('admin.trips.cancel', $cancelledTrip))
            ->assertSessionHasErrors('trip');

        $this->assertDatabaseHas('trips', [
            'id' => $pastTrip->id,
            'status' => TripStatus::Published,
        ]);
        $this->assertDatabaseHas('trips', [
            'id' => $completedTrip->id,
            'status' => TripStatus::Completed,
        ]);
    }

    public function test_non_admin_cannot_access_trip_moderation(): void
    {
        $driver = User::factory()->create([
            'role' => UserRole::Driver,
            'status' => UserStatus::Active,
        ]);

        $this->actingAs($driver)
            ->get(route('admin.trips.index'))
            ->assertForbidden();
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ]);
    }

    private function createTrip(
        User $driver,
        string $origin = 'Dakar',
        string $destination = 'Thiès',
        TripStatus $status = TripStatus::Published,
        ?\DateTimeInterface $departureAt = null,
    ): Trip {
        return Trip::create([
            'driver_id' => $driver->id,
            'origin' => $origin,
            'destination' => $destination,
            'departure_at' => $departureAt ?? now()->addDay(),
            'price' => 2500,
            'total_seats' => 4,
            'available_seats' => $status === TripStatus::Full ? 0 : 4,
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
