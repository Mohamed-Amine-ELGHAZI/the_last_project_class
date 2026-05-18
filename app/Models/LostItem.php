<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LostItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'reported_by', 'bus_id', 'route_id', 'item_name',
        'description', 'category', 'images', 'status',
        'lost_date', 'lost_location', 'contact_info',
        'claimed_by', 'claimed_at',
    ];

    protected $casts = [
        'images'     => 'array',
        'lost_date'  => 'date',
        'claimed_at' => 'datetime',
    ];

    public function reporter()   { return $this->belongsTo(User::class, 'reported_by'); }
    public function bus()        { return $this->belongsTo(Bus::class); }
    public function route()      { return $this->belongsTo(Route::class); }
    public function claimedBy()  { return $this->belongsTo(User::class, 'claimed_by'); }

    public function markAsClaimed(int $userId): void
    {
        $this->update([
            'status'     => 'claimed',
            'claimed_by' => $userId,
            'claimed_at' => now(),
        ]);
    }
}
