<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DriverRatingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'rating'       => $this->rating,
            'comment'      => $this->comment,
            'tags'         => $this->tags,
            'is_anonymous' => $this->is_anonymous,
            'driver'       => $this->when(
                ! $this->is_anonymous,
                fn () => $this->whenLoaded('driver', fn () => [
                    'id'   => $this->driver->id,
                    'name' => $this->driver->name,
                ])
            ),
            'ticket_id'  => $this->ticket_id,
            'created_at' => $this->created_at,
        ];
    }
}
