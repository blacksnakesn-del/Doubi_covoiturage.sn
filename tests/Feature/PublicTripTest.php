<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\TripReview;
use App\Models\User;
use App\Notifications\Channels\TwilioSmsChannel;
use App\Notifications\NewReservationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PublicTripTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_public_trip_search_can_be_rendered()
    {
        $this->get(route('trips.index'))
            ->assertOk();
    }

    public function test_only_published_future_trips_are_shown()
    {
        $driver = User::factory()->create();

        Trip::create([
            'driver_id' => $driver->id,
            'origin' => 'Dakar',
            'destination' => 'Thiès',
            'departure_at' => now()->addDay(),
            'price' => 2500,
            'total_seats' => 4,
            'available_seats' => 3,
            'status' => TripStatus::Published,
        ]);

        Trip::create([
            'driver_id' => $driver->id,
            'origin' => 'Dakar',
            'destination' => 'Saint-Louis',
            'departure_at' => now()->addDay(),
            'price' => 6000,
            'total_seats' => 4,
            'available_seats' => 4,
            'status' => TripStatus::Draft,
        ]);

        $this->get(route('trips.index', [
            'origin' => 'Dakar',
            'destination' => 'Thiès',
        ]))->assertOk()->assertInertia(
            fn ($page) => $page
                ->component('trips/Index')
                ->has('trips.data', 1)
                ->where('trips.data.0.origin', 'Dakar')
        );
    }

    public function test_public_trip_pages_show_the_drivers_average_without_exposing_comments()
    {
        $driver = User::factory()->create();
        $completedTrip = Trip::create([
            'driver_id' => $driver->id,
            'origin' => 'Dakar',
            'destination' => 'Thiès',
            'departure_at' => now()->subDay(),
            'price' => 2500,
            'total_seats' => 4,
            'available_seats' => 3,
            'status' => TripStatus::Completed,
        ]);
        $reservation = Reservation::create([
            'trip_id' => $completedTrip->id,
            'passenger_name' => 'Awa Diop',
            'passenger_phone' => '+221 77 123 45 67',
            'seats' => 1,
            'total_amount' => 2500,
            'status' => ReservationStatus::Completed,
        ]);
        TripReview::create([
            'reservation_id' => $reservation->id,
            'driver_id' => $driver->id,
            'rating' => 4,
            'comment' => 'Commentaire privé.',
        ]);
        $upcomingTrip = Trip::create([
            'driver_id' => $driver->id,
            'origin' => 'Dakar',
            'destination' => 'Saint-Louis',
            'departure_at' => now()->addDay(),
            'price' => 5000,
            'total_seats' => 4,
            'available_seats' => 4,
            'status' => TripStatus::Published,
        ]);

        $this->get(route('trips.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('trips.data.0.driver.trip_reviews_avg_rating', 4)
                ->where('trips.data.0.driver.trip_reviews_count', 1)
                ->missing('trips.data.0.driver.tripReviews'));

        $this->get(route('trips.show', $upcomingTrip))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('trip.driver.trip_reviews_avg_rating', 4)
                ->where('trip.driver.trip_reviews_count', 1)
                ->missing('trip.driver.tripReviews'));
    }

    public function test_passenger_can_request_reservation_without_account()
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

        $response = $this->post(route('trips.reserve', $trip), [
            'passenger_name' => 'Awa Diop',
            'passenger_phone' => '+221 77 123 45 67',
            'passenger_email' => 'awa@example.com',
            'seats' => 2,
        ]);

        $response
            ->assertRedirect(route(
                'reservations.show',
                Reservation::query()->where('trip_id', $trip->id)->value('public_token'),
            ));

        $this->assertDatabaseHas('reservations', [
            'trip_id' => $trip->id,
            'passenger_name' => 'Awa Diop',
            'seats' => 2,
            'total_amount' => 5000,
            'status' => ReservationStatus::Pending,
        ]);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        Notification::assertSentTo(
            $driver,
            NewReservationNotification::class,
            fn ($notification, array $channels): bool => $channels === [
                'mail',
                TwilioSmsChannel::class,
            ],
        );
    }

    public function test_reservation_cannot_exceed_available_seats()
    {
        $driver = User::factory()->create();

        $trip = Trip::create([
            'driver_id' => $driver->id,
            'origin' => 'Dakar',
            'destination' => 'Thiès',
            'departure_at' => now()->addDay(),
            'price' => 2500,
            'total_seats' => 4,
            'available_seats' => 1,
            'status' => TripStatus::Published,
        ]);

        $this->post(route('trips.reserve', $trip), [
            'passenger_name' => 'Awa Diop',
            'passenger_phone' => '+221 77 123 45 67',
            'seats' => 2,
        ])->assertSessionHasErrors('seats');

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_draft_trip_detail_is_not_public()
    {
        $driver = User::factory()->create();

        $trip = Trip::create([
            'driver_id' => $driver->id,
            'origin' => 'Dakar',
            'destination' => 'Thiès',
            'departure_at' => now()->addDay(),
            'price' => 2500,
            'total_seats' => 4,
            'available_seats' => 4,
            'status' => TripStatus::Draft,
        ]);

        $this->get(route('trips.show', $trip))
            ->assertNotFound();
    }
}
