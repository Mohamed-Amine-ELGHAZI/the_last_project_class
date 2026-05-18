<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Carbon\Carbon;

class SubscriptionCard extends Model
{
    protected $fillable = [
        'user_id', 'card_number', 'plan_type',
        'balance', 'expires_at', 'is_active', 'expiry_notified',
    ];

    protected $casts = [
        'expires_at'       => 'date',
        'is_active'        => 'boolean',
        'expiry_notified'  => 'boolean',
        'balance'          => 'float',
    ];

    protected static function booted(): void
    {
        static::creating(function (SubscriptionCard $card) {
            $card->card_number = strtoupper('CARD-' . Str::random(10));
        });
    }

    public function user()   { return $this->belongsTo(User::class); }
    public function topUps() { return $this->hasMany(SubscriptionTopUp::class); }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at->isPast();
    }

    public function getExpiresInDaysAttribute(): int
    {
        return (int) Carbon::today()->diffInDays($this->expires_at, false);
    }

    public function topUp(float $amount, string $paymentMethod, ?string $reference = null): SubscriptionTopUp
    {
        $topUp = $this->topUps()->create([
            'amount'                => $amount,
            'payment_method'        => $paymentMethod,
            'transaction_reference' => $reference,
            'status'                => 'completed',
            'processed_at'          => now(),
        ]);

        $this->increment('balance', $amount);

        return $topUp;
    }

    public function deduct(float $amount): bool
    {
        if ($this->balance < $amount) return false;
        $this->decrement('balance', $amount);
        return true;
    }

    /**
     * Cards expiring in exactly 2 days that haven't been notified yet.
     */
    public static function pendingExpiryNotifications()
    {
        return static::where('is_active', true)
            ->where('expiry_notified', false)
            ->whereDate('expires_at', Carbon::today()->addDays(2));
    }
}
