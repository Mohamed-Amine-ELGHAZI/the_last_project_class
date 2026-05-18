<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DriverRating extends Model
{
    protected $fillable = [
        'driver_id', 'user_id', 'ticket_id',
        'rating', 'comment', 'tags', 'is_anonymous',
    ];

    protected $casts = [
        'tags'         => 'array',
        'is_anonymous' => 'boolean',
    ];

    public function driver() { return $this->belongsTo(User::class, 'driver_id'); }
    public function user()   { return $this->belongsTo(User::class); }
    public function ticket() { return $this->belongsTo(Ticket::class); }
}
