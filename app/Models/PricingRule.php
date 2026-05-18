<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class PricingRule extends Model
{
    protected $fillable = [
        'route_id', 'rule_type', 'multiplier', 'fixed_addition',
        'start_time', 'end_time', 'applicable_days', 'is_active', 'priority',
    ];

    protected $casts = [
        'applicable_days' => 'array',
        'is_active'       => 'boolean',
        'multiplier'      => 'float',
        'fixed_addition'  => 'float',
    ];

    public function route() { return $this->belongsTo(Route::class); }

    /**
     * Check if this rule applies right now.
     */
    public function appliesNow(): bool
    {
        if (! $this->is_active) return false;

        $now = Carbon::now();

        // Check day-of-week restriction
        if ($this->applicable_days && ! in_array($now->dayOfWeek, $this->applicable_days)) {
            return false;
        }

        // Check time window
        if ($this->start_time && $this->end_time) {
            $currentTime = $now->format('H:i:s');
            if ($currentTime < $this->start_time || $currentTime > $this->end_time) {
                return false;
            }
        }

        return true;
    }
}

class TripPricing extends Model
{
    protected $fillable = [
        'ticket_id', 'route_id', 'base_price',
        'final_price', 'applied_rules', 'total_multiplier',
    ];

    protected $casts = [
        'applied_rules' => 'array',
        'base_price'    => 'float',
        'final_price'   => 'float',
    ];

    public function ticket() { return $this->belongsTo(Ticket::class); }
    public function route()  { return $this->belongsTo(Route::class); }
}
