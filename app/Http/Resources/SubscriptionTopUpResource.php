<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionTopUpResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'amount'                => $this->amount,
            'payment_method'        => $this->payment_method,
            'transaction_reference' => $this->transaction_reference,
            'status'                => $this->status,
            'processed_at'          => $this->processed_at,
            'created_at'            => $this->created_at,
        ];
    }
}
