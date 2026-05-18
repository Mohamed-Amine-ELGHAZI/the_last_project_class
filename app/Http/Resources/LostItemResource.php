<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LostItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'item_name'     => $this->item_name,
            'description'   => $this->description,
            'category'      => $this->category,
            'images'        => $this->images,
            'status'        => $this->status,
            'lost_date'     => $this->lost_date,
            'lost_location' => $this->lost_location,
            'contact_info'  => $this->contact_info,
            'claimed_at'    => $this->claimed_at,
            'reporter'      => $this->whenLoaded('reporter', fn () => [
                'id'   => $this->reporter->id,
                'name' => $this->reporter->name,
            ]),
            'bus'           => new BusResource($this->whenLoaded('bus')),
            'route'         => new RouteResource($this->whenLoaded('route')),
            'created_at'    => $this->created_at,
            'updated_at'    => $this->updated_at,
        ];
    }
}
