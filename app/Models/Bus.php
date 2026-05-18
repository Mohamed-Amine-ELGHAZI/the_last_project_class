<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bus extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'plate_number', 'name', 'total_capacity', 'current_occupancy',
        'has_wifi', 'has_ac', 'has_usb_charging',
        'latitude', 'longitude', 'location_updated_at',
        'status', 'driver_id', 'route_id',
    ];

    protected $casts = [
        'has_wifi'            => 'boolean',
        'has_ac'              => 'boolean',
        'has_usb_charging'    => 'boolean',
        'latitude'            => 'float',
        'longitude'           => 'float',
        'location_updated_at' => 'datetime',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(RouteAlert::class);
    }

    public function lostItems(): HasMany
    {
        return $this->hasMany(LostItem::class);
    }

    // ─── Computed Attributes ──────────────────────────────────────────────────

    public function getAvailableSeatsAttribute(): int
    {
        return $this->total_capacity - $this->current_occupancy;
    }

    public function getIsFullAttribute(): bool
    {
        return $this->current_occupancy >= $this->total_capacity;
    }

    public function getOccupancyPercentageAttribute(): float
    {
        if ($this->total_capacity === 0) return 0;
        return round(($this->current_occupancy / $this->total_capacity) * 100, 1);
    }

    /**
     * Estimate arrival in minutes based on a fixed average speed.
     * Replace with real routing logic as needed.
     */
    public function estimatedArrivalMinutes(float $destLat, float $destLng): ?int
    {
        if (is_null($this->latitude) || is_null($this->longitude)) {
            return null;
        }

        $distanceKm = $this->haversineDistance(
            $this->latitude, $this->longitude,
            $destLat, $destLng
        );

        $avgSpeedKmh = 40;
        return (int) round(($distanceKm / $avgSpeedKmh) * 60);
    }

    private function haversineDistance(
        float $lat1, float $lng1,
        float $lat2, float $lng2
    ): float {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
