<?php
// ─── BusResource ─────────────────────────────────────────────────────────────
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'plate_number' => $this->plate_number,
            'name'         => $this->name,

            'capacity' => [
                'total'               => $this->total_capacity,
                'current_occupancy'   => $this->current_occupancy,
                'available_seats'     => $this->available_seats,
                'occupancy_percentage'=> $this->occupancy_percentage,
                'is_full'             => $this->is_full,
            ],

            'features' => [
                'wifi'         => $this->has_wifi,
                'ac'           => $this->has_ac,
                'usb_charging' => $this->has_usb_charging,
            ],

            'location' => [
                'latitude'           => $this->latitude,
                'longitude'          => $this->longitude,
                'location_updated_at'=> $this->location_updated_at,
            ],

            'status'  => $this->status,
            'driver'  => $this->whenLoaded('driver', fn() => [
                'id'   => $this->driver->id,
                'name' => $this->driver->name,
            ]),
            'route'   => new RouteResource($this->whenLoaded('route')),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
