<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'duration_months' => $this->duration_months,
            'installments' => $this->installments,
            'price' => (string) $this->price,
            'promotion_type' => $this->promotion_type,
            'promotion_value' => $this->promotion_value === null ? null : (string) $this->promotion_value,
            'promotion_start_date' => $this->promotion_start_date?->toDateString(),
            'promotion_end_date' => $this->promotion_end_date?->toDateString(),
            'active' => (bool) $this->active,
        ];
    }
}
