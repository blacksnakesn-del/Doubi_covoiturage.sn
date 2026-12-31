<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Hidden(['public_token'])]
class Reservation extends Model
{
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

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
