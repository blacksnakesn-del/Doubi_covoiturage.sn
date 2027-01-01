<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $company_name
 * @property string $registration_number
 * @property string $phone
 * @property string $address
 * @property string|null $logo_path
 * @property string $license_path
 * @property int $driver_count
 * @property int $vehicle_count
 */
class CompanyProfile extends Model
{
    /** @use HasFactory<Factory<CompanyProfile>> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'company_name',
        'registration_number',
        'phone',
        'address',
        'logo_path',
        'license_path',
        'driver_count',
        'vehicle_count',
    ];

    protected function casts(): array
    {
        return [
            'driver_count' => 'integer',
            'vehicle_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
