<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionTopUp extends Model
{
    protected $fillable = [
        'subscription_card_id', 'amount', 'payment_method',
        'transaction_reference', 'status', 'processed_at',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
        'amount'       => 'float',
    ];

    public function card() { return $this->belongsTo(SubscriptionCard::class, 'subscription_card_id'); }
}
