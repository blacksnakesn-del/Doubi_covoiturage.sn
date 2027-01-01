<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\Channels\TwilioSmsChannel;
use App\Notifications\ReservationDecisionNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DriverReservationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_driver_sees_only_reservations_for_their_trips()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $otherDriver = User::factory()->create(['role' => UserRole::Driver]);
        $reservation = $this->createReservation($this->createTrip($driver));
        $this->createReservation($this->createTrip($otherDriver));

        $this->actingAs($driver)
            ->get(route('driver.reservations.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('driver/reservations/Index')
                ->has('reservations.data', 1)
                ->where('reservations.data.0.id', $reservation->id));
    }

    public function test_driver_can_accept_reservation_and_trip_capacity_is_updated()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $trip = $this->createTrip($driver, availableSeats: 2);
        $reservation = $this->createReservation($trip, seats: 2);

        $this->actingAs($driver)
            ->post(route('driver.reservations.accept', $reservation))
            ->assertRedirect(route('driver.reservations.index'));

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Confirmed,
        ]);
        $this->assertDatabaseHas('trips', [
            'id' => $trip->id,
            'available_seats' => 0,
            'status' => TripStatus::Full,
        ]);
        Notification::assertSentOnDemand(
            ReservationDecisionNotification::class,
            fn ($notification, array $channels, $notifiable): bool => $channels === [
                'mail',
                TwilioSmsChannel::class,
            ] && $notifiable->routes['mail'] === 'awa@example.com'
                && $notifiable->routes['twilio'] === '+221 77 123 45 67',
        );
    }

    public function test_driver_cannot_accept_reservation_when_not_enough_seats_remain()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $trip = $this->createTrip($driver, availableSeats: 1);
        $reservation = $this->createReservation($trip, seats: 2);

        $this->actingAs($driver)
            ->post(route('driver.reservations.accept', $reservation))
            ->assertSessionHasErrors('seats');

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Pending,
        ]);
        $this->assertDatabaseHas('trips', [
            'id' => $trip->id,
            'available_seats' => 1,
            'status' => TripStatus::Published,
        ]);
    }

    public function test_driver_can_refuse_reservation_without_changing_trip_capacity()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $trip = $this->createTrip($driver, availableSeats: 2);
        $reservation = $this->createReservation($trip, seats: 2);

        $this->actingAs($driver)
            ->post(route('driver.reservations.refuse', $reservation))
            ->assertRedirect(route('driver.reservations.index'));

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Refused,
        ]);
        $this->assertDatabaseHas('trips', [
            'id' => $trip->id,
            'available_seats' => 2,
            'status' => TripStatus::Published,
        ]);
        Notification::assertSentOnDemand(
            ReservationDecisionNotification::class,
            fn ($notification, array $channels): bool => $channels === [
                'mail',
                TwilioSmsChannel::class,
            ],
        );
    }

    public function test_driver_decision_sends_sms_when_passenger_did_not_provide_email()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $reservation = $this->createReservation($this->createTrip($driver));
        $reservation->update(['passenger_email' => null]);

        $this->actingAs($driver)
            ->post(route('driver.reservations.refuse', $reservation))
            ->assertRedirect(route('driver.reservations.index'));

        Notification::assertSentOnDemand(
            ReservationDecisionNotification::class,
            fn ($notification, array $channels, $notifiable): bool => $channels === [
                TwilioSmsChannel::class,
            ] && ! array_key_exists('mail', $notifiable->routes)
                && $notifiable->routes['twilio'] === '+221 77 123 45 67',
        );
    }

    public function test_driver_can_refuse_pending_reservation_after_trip_becomes_full()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $trip = $this->createTrip($driver, availableSeats: 0, status: TripStatus::Full);
        $reservation = $this->createReservation($trip, seats: 1);

        $this->actingAs($driver)
            ->post(route('driver.reservations.refuse', $reservation))
            ->assertRedirect(route('driver.reservations.index'));

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Refused,
        ]);
    }

    public function test_driver_cannot_decide_on_another_drivers_reservation()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $otherDriver = User::factory()->create(['role' => UserRole::Driver]);
        $reservation = $this->createReservation($this->createTrip($otherDriver));

        $this->actingAs($driver)
            ->post(route('driver.reservations.accept', $reservation))
            ->assertNotFound();

        $this->post(route('driver.reservations.refuse', $reservation))
            ->assertNotFound();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Pending,
        ]);
    }

    public function test_only_pending_reservations_can_be_decided()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $reservation = $this->createReservation(
            $this->createTrip($driver),
            status: ReservationStatus::Confirmed,
        );

        $this->actingAs($driver)
            ->post(route('driver.reservations.accept', $reservation))
            ->assertStatus(409);

        $this->assertDatabaseHas('trips', [
            'id' => $reservation->trip_id,
            'available_seats' => 4,
        ]);
    }

    public function test_pending_driver_cannot_access_reservation_management()
    {
        $driver = User::factory()->create([
            'role' => UserRole::Driver,
            'status' => UserStatus::Pending,
        ]);

        $this->actingAs($driver)
            ->get(route('driver.reservations.index'))
            ->assertForbidden();
    }

    private function createTrip(
        User $driver,
        int $availableSeats = 4,
        TripStatus $status = TripStatus::Published,
    ): Trip {
        return Trip::create([
            'driver_id' => $driver->id,
            'origin' => 'Dakar',
            'destination' => 'Thiès',
            'departure_at' => now()->addDay(),
            'price' => 2500,
            'total_seats' => 4,
            'available_seats' => $availableSeats,
            'status' => $status,
        ]);
    }

    private function createReservation(
        Trip $trip,
        int $seats = 1,
        ReservationStatus $status = ReservationStatus::Pending,
    ): Reservation {
        return Reservation::create([
            'trip_id' => $trip->id,
            'passenger_name' => 'Awa Diop',
            'passenger_phone' => '+221 77 123 45 67',
            'passenger_email' => 'awa@example.com',
            'seats' => $seats,
            'total_amount' => 2500 * $seats,
            'status' => $status,
        ]);
    }
}
