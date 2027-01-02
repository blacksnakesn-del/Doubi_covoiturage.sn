<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $trip_id
 * @property string $public_token
 * @property string $passenger_name
 * @property string $passenger_phone
 * @property string|null $passenger_email
 * @property int $seats
 * @property int $total_amount
 * @property ReservationStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Hidden(['public_token'])]
class Reservation extends Model
{
    /** @use HasFactory<Factory<Reservation>> */
    use HasFactory;

    protected $fillable = [
        'trip_id',
        'public_token',
        'passenger_name',
        'passenger_phone',
        'passenger_email',
        'seats',
        'total_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'seats' => 'integer',
            'total_amount' => 'integer',
            'status' => ReservationStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Reservation $reservation): void {
            $reservation->public_token ??= (string) Str::uuid();
        });
    }

    /**
     * @return BelongsTo<Trip, $this>
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /**
     * @return HasOne<TripReview, $this>
     */
    public function review(): HasOne
    {
        return $this->hasOne(TripReview::class);
    }
}
