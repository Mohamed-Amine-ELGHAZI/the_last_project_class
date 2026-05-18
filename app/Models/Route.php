<?php
// ─── Route ────────────────────────────────────────────────────────────────────
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Route extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'origin', 'destination', 'stops',
        'estimated_duration_minutes', 'base_price', 'is_active',
    ];

    protected $casts = [
        'stops'     => 'array',
        'is_active' => 'boolean',
    ];

    public function buses()        { return $this->hasMany(Bus::class); }
    public function tickets()      { return $this->hasMany(Ticket::class); }
    public function alerts()       { return $this->hasMany(RouteAlert::class); }
    public function pricingRules() { return $this->hasMany(PricingRule::class); }
}
