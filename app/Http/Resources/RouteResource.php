<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RouteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                         => $this->id,
            'name'                       => $this->name,
            'origin'                     => $this->origin,
            'destination'                => $this->destination,
            'stops'                      => $this->stops,
            'estimated_duration_minutes' => $this->estimated_duration_minutes,
            'base_price'                 => $this->base_price,
            'is_active'                  => $this->is_active,
        ];
    }
}
