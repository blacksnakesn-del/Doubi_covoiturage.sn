<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\Channels\TwilioSmsChannel;
use App\Notifications\TripCancelledNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DriverTripTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_driver_can_view_trip_management_page()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);

        $this->actingAs($driver)
            ->get(route('driver.trips.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('driver/trips/Index'));
    }

    public function test_driver_can_publish_trip_with_owned_vehicle()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $vehicle = $this->createVehicle($driver, seats: 5);

        $response = $this->actingAs($driver)->post(route('driver.trips.store'), [
            'vehicle_id' => $vehicle->id,
            'origin' => 'Dakar',
            'destination' => 'Thiès',
            'departure_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'price' => 2500,
            'total_seats' => 4,
            'notes' => 'Départ à l’heure',
        ]);

        $response
            ->assertRedirect(route('driver.trips.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('trips', [
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'origin' => 'Dakar',
            'destination' => 'Thiès',
            'total_seats' => 4,
            'available_seats' => 4,
            'status' => TripStatus::Published,
        ]);
    }

    public function test_driver_cannot_publish_trip_with_vehicle_owned_by_another_user()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $otherDriver = User::factory()->create(['role' => UserRole::Driver]);
        $vehicle = $this->createVehicle($otherDriver);

        $this->actingAs($driver)
            ->post(route('driver.trips.store'), $this->tripData($vehicle))
            ->assertSessionHasErrors('vehicle_id');

        $this->assertDatabaseCount('trips', 0);
    }

    public function test_driver_cannot_offer_more_seats_than_vehicle_capacity()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $vehicle = $this->createVehicle($driver, seats: 3);

        $this->actingAs($driver)
            ->post(route('driver.trips.store'), $this->tripData($vehicle, ['total_seats' => 4]))
            ->assertSessionHasErrors('total_seats');

        $this->assertDatabaseCount('trips', 0);
    }

    public function test_driver_cannot_publish_trip_in_the_past_or_same_location()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $vehicle = $this->createVehicle($driver);

        $this->actingAs($driver)
            ->post(route('driver.trips.store'), $this->tripData($vehicle, [
                'departure_at' => now()->subMinute()->format('Y-m-d H:i:s'),
            ]))
            ->assertSessionHasErrors('departure_at');

        $this->actingAs($driver)
            ->post(route('driver.trips.store'), $this->tripData($vehicle, [
                'origin' => 'Dakar',
                'destination' => 'Dakar',
            ]))
            ->assertSessionHasErrors('origin');

        $this->assertDatabaseCount('trips', 0);
    }

    public function test_driver_can_edit_and_cancel_own_trip()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $vehicle = $this->createVehicle($driver);
        $trip = $this->createTrip($driver, $vehicle);

        $this->actingAs($driver)
            ->put(route('driver.trips.update', $trip), $this->tripData($vehicle, [
                'origin' => 'Rufisque',
                'total_seats' => 3,
            ]))
            ->assertRedirect(route('driver.trips.index'));

        $this->assertDatabaseHas('trips', [
            'id' => $trip->id,
            'origin' => 'Rufisque',
            'total_seats' => 3,
            'available_seats' => 3,
        ]);

        $this->post(route('driver.trips.cancel', $trip))
            ->assertRedirect(route('driver.trips.index'));

        $this->assertDatabaseHas('trips', [
            'id' => $trip->id,
            'status' => TripStatus::Cancelled,
        ]);
    }

    public function test_driver_can_finish_a_departed_trip_and_complete_confirmed_reservations()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $vehicle = $this->createVehicle($driver);
        $trip = $this->createTrip($driver, $vehicle);
        $trip->update(['departure_at' => now()->subHour()]);
        $reservation = Reservation::create([
            'trip_id' => $trip->id,
            'passenger_name' => 'Awa Diop',
            'passenger_phone' => '+221 77 123 45 67',
            'seats' => 1,
            'total_amount' => 2500,
            'status' => ReservationStatus::Confirmed,
        ]);

        $this->actingAs($driver)
            ->post(route('driver.trips.complete', $trip))
            ->assertRedirect(route('driver.trips.index'));

        $this->assertDatabaseHas('trips', [
            'id' => $trip->id,
            'status' => TripStatus::Completed,
        ]);
        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Completed,
        ]);
    }

    public function test_driver_cannot_finish_a_future_trip_or_one_with_pending_requests()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $vehicle = $this->createVehicle($driver);
        $futureTrip = $this->createTrip($driver, $vehicle);

        $this->actingAs($driver)
            ->post(route('driver.trips.complete', $futureTrip))
            ->assertSessionHasErrors('trip');

        $pastTrip = $this->createTrip($driver, $vehicle);
        $pastTrip->update(['departure_at' => now()->subHour()]);
        $pendingReservation = Reservation::create([
            'trip_id' => $pastTrip->id,
            'passenger_name' => 'Awa Diop',
            'passenger_phone' => '+221 77 123 45 67',
            'seats' => 1,
            'total_amount' => 2500,
            'status' => ReservationStatus::Pending,
        ]);

        $this->post(route('driver.trips.complete', $pastTrip))
            ->assertSessionHasErrors('trip');

        $this->assertDatabaseHas('trips', [
            'id' => $pastTrip->id,
            'status' => TripStatus::Published,
        ]);
        $this->assertDatabaseHas('reservations', [
            'id' => $pendingReservation->id,
            'status' => ReservationStatus::Pending,
        ]);
    }

    public function test_driver_trip_cancellation_cancels_active_reservations_and_notifies_passengers()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $vehicle = $this->createVehicle($driver);
        $trip = $this->createTrip($driver, $vehicle);
        $reservation = Reservation::create([
            'trip_id' => $trip->id,
            'passenger_name' => 'Awa Diop',
            'passenger_phone' => '+221 77 123 45 67',
            'passenger_email' => null,
            'seats' => 1,
            'total_amount' => 2500,
            'status' => ReservationStatus::Confirmed,
        ]);

        $this->actingAs($driver)
            ->post(route('driver.trips.cancel', $trip))
            ->assertRedirect(route('driver.trips.index'));

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Cancelled,
        ]);
        Notification::assertSentOnDemand(
            TripCancelledNotification::class,
            fn ($notification, array $channels, $notifiable): bool => $channels === [
                TwilioSmsChannel::class,
            ] && $notifiable->routes['twilio'] === '+221 77 123 45 67',
        );
    }

    public function test_driver_cannot_manage_another_drivers_trip()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $otherDriver = User::factory()->create(['role' => UserRole::Driver]);
        $vehicle = $this->createVehicle($otherDriver);
        $trip = $this->createTrip($otherDriver, $vehicle);

        $this->actingAs($driver)
            ->get(route('driver.trips.edit', $trip))
            ->assertNotFound();

        $this->put(route('driver.trips.update', $trip), [])
            ->assertNotFound();

        $this->post(route('driver.trips.cancel', $trip))
            ->assertNotFound();

        $this->post(route('driver.trips.complete', $trip))
            ->assertNotFound();
    }

    public function test_pending_driver_cannot_publish_trips()
    {
        $driver = User::factory()->create([
            'role' => UserRole::Driver,
            'status' => UserStatus::Pending,
        ]);
        $vehicle = $this->createVehicle($driver);

        $this->actingAs($driver)
            ->get(route('driver.trips.create'))
            ->assertForbidden();

        $this->post(route('driver.trips.store'), $this->tripData($vehicle))
            ->assertForbidden();
    }

    public function test_trip_with_reservation_cannot_be_edited()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $vehicle = $this->createVehicle($driver);
        $trip = $this->createTrip($driver, $vehicle);

        Reservation::create([
            'trip_id' => $trip->id,
            'passenger_name' => 'Awa Diop',
            'passenger_phone' => '+221 77 123 45 67',
            'seats' => 1,
            'total_amount' => 2500,
        ]);

        $this->actingAs($driver)
            ->get(route('driver.trips.edit', $trip))
            ->assertStatus(409);

        $this->assertDatabaseHas('trips', [
            'id' => $trip->id,
            'origin' => 'Dakar',
        ]);
    }

    private function createVehicle(User $driver, int $seats = 5): Vehicle
    {
        return Vehicle::create([
            'user_id' => $driver->id,
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'registration' => 'REG-'.$driver->id,
            'color' => 'Bleu',
            'seats' => $seats,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function tripData(Vehicle $vehicle, array $overrides = []): array
    {
        return array_merge([
            'vehicle_id' => $vehicle->id,
            'origin' => 'Dakar',
            'destination' => 'Thiès',
            'departure_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'price' => 2500,
            'total_seats' => 4,
            'notes' => null,
        ], $overrides);
    }

    private function createTrip(User $driver, Vehicle $vehicle): Trip
    {
        return Trip::create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'origin' => 'Dakar',
            'destination' => 'Thiès',
            'departure_at' => now()->addDay(),
            'price' => 2500,
            'total_seats' => 4,
            'available_seats' => 4,
            'status' => TripStatus::Published,
        ]);
    }
}
