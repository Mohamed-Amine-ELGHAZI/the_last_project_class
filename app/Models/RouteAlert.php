<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class RouteAlert extends Model
{
    protected $fillable = [
        'bus_id', 'route_id', 'old_route_id', 'alert_type',
        'message', 'severity', 'is_resolved', 'resolved_at',
    ];

    protected $casts = [
        'is_resolved' => 'boolean',
        'resolved_at' => 'datetime',
    ];

    public function bus()      { return $this->belongsTo(Bus::class); }
    public function route()    { return $this->belongsTo(Route::class); }
    public function oldRoute() { return $this->belongsTo(Route::class, 'old_route_id'); }

    public function resolve(): void
    {
        $this->update(['is_resolved' => true, 'resolved_at' => now()]);
    }
}
