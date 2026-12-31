<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'trip_id',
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

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
