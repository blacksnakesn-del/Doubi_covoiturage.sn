<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\TripStatus;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\TripReview;
use App\Models\User;
use App\Notifications\PassengerCancelledReservationNotification;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PublicReservationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_passenger_can_track_reservation_without_an_account()
    {
        $reservation = $this->createReservation();

        $this->get(route('reservations.show', $reservation->public_token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('reservations/Show')
                ->where('reservation.status', 'pending')
                ->where('reservation.can_cancel', true)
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
                ->where('reservation.status', 'confirmed')
                ->where('reservation.can_cancel', true));
    }

    public function test_passenger_can_review_a_completed_trip_once_using_the_private_link()
    {
        $reservation = $this->createReservation(
            status: ReservationStatus::Completed,
            tripStatus: TripStatus::Completed,
            departureAt: now()->subDay(),
        );

        $this->get(route('reservations.show', $reservation->public_token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('reservation.can_review', true)
                ->where('reservation.review_url', route('reservations.review', $reservation->public_token))
                ->missing('reservation.passenger_name'));

        $this->post(route('reservations.review', $reservation->public_token), [
            'rating' => 5,
            'comment' => 'Trajet agréable.',
        ])->assertRedirect(route('reservations.show', $reservation->public_token));

        $review = TripReview::query()->where('reservation_id', $reservation->id)->firstOrFail();
        $this->assertSame(5, $review->rating);
        $this->assertSame('Trajet agréable.', $review->comment);
        $this->assertSame($reservation->trip->driver_id, $review->driver_id);

        $this->get(route('reservations.show', $reservation->public_token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('reservation.can_review', false)
                ->where('reservation.review.rating', 5)
                ->where('reservation.review.comment', 'Trajet agréable.'));

        $this->post(route('reservations.review', $reservation->public_token), [
            'rating' => 4,
        ])->assertSessionHasErrors('review');

        $this->assertDatabaseCount('trip_reviews', 1);
        $this->assertGuest();
    }

    public function test_passenger_cannot_review_a_trip_that_is_not_completed()
    {
        $reservation = $this->createReservation(
            status: ReservationStatus::Confirmed,
            departureAt: now()->subDay(),
        );

        $this->post(route('reservations.review', $reservation->public_token), [
            'rating' => 5,
        ])->assertSessionHasErrors('review');

        $completedReservation = $this->createReservation(
            status: ReservationStatus::Completed,
            departureAt: now()->subDay(),
        );

        $this->post(route('reservations.review', $completedReservation->public_token), [
            'rating' => 5,
        ])->assertSessionHasErrors('review');

        $this->assertDatabaseCount('trip_reviews', 0);
    }

    public function test_review_rating_must_be_between_one_and_five()
    {
        $reservation = $this->createReservation(
            status: ReservationStatus::Completed,
            tripStatus: TripStatus::Completed,
            departureAt: now()->subDay(),
        );

        $this->post(route('reservations.review', $reservation->public_token), [
            'rating' => 6,
        ])->assertSessionHasErrors('rating');

        $this->assertDatabaseCount('trip_reviews', 0);
    }

    public function test_passenger_can_cancel_pending_reservation_without_changing_trip_capacity()
    {
        $reservation = $this->createReservation();

        $this->post(route('reservations.cancel', $reservation->public_token))
            ->assertRedirect(route('reservations.show', $reservation->public_token));

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Cancelled,
        ]);
        $this->assertDatabaseHas('trips', [
            'id' => $reservation->trip_id,
            'available_seats' => 3,
            'status' => TripStatus::Published,
        ]);
        $this->assertGuest();
        Notification::assertSentTo(
            $reservation->trip->driver,
            PassengerCancelledReservationNotification::class,
        );
    }

    public function test_passenger_can_cancel_confirmed_full_trip_reservation_and_restore_places()
    {
        $reservation = $this->createReservation(
            status: ReservationStatus::Confirmed,
            seats: 4,
            availableSeats: 0,
            tripStatus: TripStatus::Full,
        );

        $this->post(route('reservations.cancel', $reservation->public_token))
            ->assertRedirect(route('reservations.show', $reservation->public_token));

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Cancelled,
        ]);
        $this->assertDatabaseHas('trips', [
            'id' => $reservation->trip_id,
            'available_seats' => 4,
            'status' => TripStatus::Published,
        ]);
    }

    public function test_passenger_cannot_cancel_refused_or_already_cancelled_reservation()
    {
        $reservation = $this->createReservation(status: ReservationStatus::Refused);
        $cancelledReservation = $this->createReservation(status: ReservationStatus::Cancelled);

        $this->post(route('reservations.cancel', $reservation->public_token))
            ->assertSessionHasErrors('reservation');

        $this->post(route('reservations.cancel', $cancelledReservation->public_token))
            ->assertSessionHasErrors('reservation');

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Refused,
        ]);
    }

    public function test_passenger_cannot_cancel_reservation_after_departure()
    {
        $reservation = $this->createReservation(
            status: ReservationStatus::Confirmed,
            availableSeats: 1,
            departureAt: now()->subMinute(),
        );

        $this->post(route('reservations.cancel', $reservation->public_token))
            ->assertSessionHasErrors('reservation');

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::Confirmed,
        ]);
        $this->assertDatabaseHas('trips', [
            'id' => $reservation->trip_id,
            'available_seats' => 1,
            'status' => TripStatus::Published,
        ]);
    }

    public function test_unknown_private_token_cannot_cancel_a_reservation()
    {
        $this->post(route('reservations.cancel', '00000000-0000-4000-8000-000000000000'))
            ->assertNotFound();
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

    private function createReservation(
        ReservationStatus $status = ReservationStatus::Pending,
        int $seats = 2,
        int $availableSeats = 3,
        TripStatus $tripStatus = TripStatus::Published,
        ?DateTimeInterface $departureAt = null,
    ): Reservation {
        $driver = User::factory()->create();

        $trip = Trip::create([
            'driver_id' => $driver->id,
            'origin' => 'Dakar',
            'destination' => 'Thiès',
            'departure_at' => $departureAt ?? now()->addDay(),
            'price' => 2500,
            'total_seats' => 4,
            'available_seats' => $availableSeats,
            'status' => $tripStatus,
        ]);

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
