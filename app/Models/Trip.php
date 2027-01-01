<?php

namespace App\Models;

use App\Enums\TripStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $driver_id
 * @property int $vehicle_id
 * @property string $origin
 * @property string $destination
 * @property Carbon $departure_at
 * @property int $price
 * @property int $total_seats
 * @property int $available_seats
 * @property TripStatus $status
 * @property string|null $notes
 */
class Trip extends Model
{
    /** @use HasFactory<Factory<Trip>> */
    use HasFactory;

    protected $fillable = [
        'driver_id',
        'vehicle_id',
        'origin',
        'destination',
        'departure_at',
        'price',
        'total_seats',
        'available_seats',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'departure_at' => 'datetime',
            'price' => 'integer',
            'total_seats' => 'integer',
            'available_seats' => 'integer',
            'status' => TripStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @return HasMany<Reservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
