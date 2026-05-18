<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripPricingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'base_price'       => $this->base_price,
            'final_price'      => $this->final_price,
            'total_multiplier' => $this->total_multiplier,
            'applied_rules'    => $this->applied_rules,
        ];
    }
}
