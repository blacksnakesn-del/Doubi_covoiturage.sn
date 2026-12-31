<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_passenger_can_track_reservation_without_an_account()
    {
        $reservation = $this->createReservation();

        $this->get(route('reservations.show', $reservation->public_token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('reservations/Show')
                ->where('reservation.status', 'pending')
                ->where('reservation.seats', 2)
                ->where('reservation.trip.origin', 'Dakar')
                ->missing('reservation.passenger_name')
                ->missing('reservation.passenger_phone')
                ->missing('reservation.passenger_email'));

        $this->assertGuest();
    }

    public function test_tracking_page_reflects_driver_decision()
    {
        $reservation = $this->createReservation();
        $reservation->update(['status' => ReservationStatus::Confirmed]);

        $this->get(route('reservations.show', $reservation->public_token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('reservations/Show')
                ->where('reservation.status', 'confirmed'));
    }

    public function test_unknown_tracking_token_returns_not_found()
    {
        $this->get(route('reservations.show', '00000000-0000-4000-8000-000000000000'))
            ->assertNotFound();
    }

    public function test_public_token_is_generated_and_hidden_from_model_serialization()
    {
        $reservation = $this->createReservation();

        $this->assertNotEmpty($reservation->public_token);
        $this->assertArrayNotHasKey('public_token', $reservation->toArray());
    }

    private function createReservation(): Reservation
    {
        $driver = User::factory()->create();

        $trip = Trip::create([
            'driver_id' => $driver->id,
            'origin' => 'Dakar',
            'destination' => 'Thiès',
            'departure_at' => now()->addDay(),
            'price' => 2500,
            'total_seats' => 4,
            'available_seats' => 3,
            'status' => TripStatus::Published,
        ]);

        return Reservation::create([
            'trip_id' => $trip->id,
            'passenger_name' => 'Awa Diop',
            'passenger_phone' => '+221 77 123 45 67',
            'passenger_email' => 'awa@example.com',
            'seats' => 2,
            'total_amount' => 5000,
            'status' => ReservationStatus::Pending,
        ]);
    }
}
