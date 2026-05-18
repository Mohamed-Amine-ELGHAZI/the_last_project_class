<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'ticket_id'        => $this->ticket_id,
            'qr_token'         => $this->qr_token,
            'origin_stop'      => $this->origin_stop,
            'destination_stop' => $this->destination_stop,
            'price'            => $this->price,
            'status'           => $this->status,
            'is_valid'         => $this->is_valid,
            'valid_until'      => $this->valid_until,
            'scanned_at'       => $this->scanned_at,

            'bus'     => new BusResource($this->whenLoaded('bus')),
            'route'   => new RouteResource($this->whenLoaded('route')),
            'pricing' => new TripPricingResource($this->whenLoaded('pricing')),

            'created_at' => $this->created_at,
        ];
    }
}
