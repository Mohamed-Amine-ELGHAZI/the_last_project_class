<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Ticket extends Model
{
    protected $fillable = [
        'ticket_id', 'user_id', 'bus_id', 'route_id',
        'origin_stop', 'destination_stop', 'price',
        'status', 'qr_token', 'valid_until', 'scanned_at',
    ];

    protected $casts = [
        'valid_until' => 'datetime',
        'scanned_at'  => 'datetime',
    ];

    // ─── Auto-generate IDs on creation ───────────────────────────────────────

    protected static function booted(): void
    {
        static::creating(function (Ticket $ticket) {
            $ticket->ticket_id = self::generateTicketId();
            $ticket->qr_token  = Str::uuid()->toString();
        });
    }

    public static function generateTicketId(): string
    {
        $year   = now()->format('Y');
        $random = strtoupper(Str::random(8));
        $id     = "TKT-{$year}-{$random}";

        // Ensure uniqueness
        while (self::where('ticket_id', $id)->exists()) {
            $random = strtoupper(Str::random(8));
            $id     = "TKT-{$year}-{$random}";
        }

        return $id;
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function user()    { return $this->belongsTo(User::class); }
    public function bus()     { return $this->belongsTo(Bus::class); }
    public function route()   { return $this->belongsTo(Route::class); }
    public function pricing() { return $this->hasOne(TripPricing::class); }
    public function rating()  { return $this->hasOne(DriverRating::class); }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function getIsValidAttribute(): bool
    {
        return $this->status === 'active' && $this->valid_until->isFuture();
    }

    public function markAsUsed(): void
    {
        $this->update(['status' => 'used', 'scanned_at' => now()]);
    }
}
