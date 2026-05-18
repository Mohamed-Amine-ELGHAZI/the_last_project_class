<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'card_number'     => $this->card_number,
            'plan_type'       => $this->plan_type,
            'balance'         => $this->balance,
            'expires_at'      => $this->expires_at,
            'expires_in_days' => $this->expires_in_days,
            'is_expired'      => $this->is_expired,
            'is_active'       => $this->is_active,
            'top_ups'         => SubscriptionTopUpResource::collection($this->whenLoaded('topUps')),
            'created_at'      => $this->created_at,
        ];
    }
}
