<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RouteAlertResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'alert_type'  => $this->alert_type,
            'message'     => $this->message,
            'severity'    => $this->severity,
            'is_resolved' => $this->is_resolved,
            'resolved_at' => $this->resolved_at,
            'bus'         => new BusResource($this->whenLoaded('bus')),
            'route'       => new RouteResource($this->whenLoaded('route')),
            'old_route'   => new RouteResource($this->whenLoaded('oldRoute')),
            'created_at'  => $this->created_at,
        ];
    }
}
