<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnnouncementResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'message' => $this->message,
            'target_role' => $this->target_role,
            'unit_id' => $this->unit_id,
            'unit' => $this->whenLoaded('unit', fn (): ?array => $this->unit === null ? null : ['id' => $this->unit->id, 'name' => $this->unit->name]),
            'start_at' => $this->start_at?->toISOString(),
            'end_at' => $this->end_at?->toISOString(),
            'active' => $this->active,
            'is_default' => $this->is_default,
            'is_read' => (bool) ($this->is_read ?? false),
            'reads' => $this->whenLoaded('reads', fn (): array => $this->reads->map(fn ($read): array => ['read_at' => $read->read_at?->toISOString()])->values()->all()),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
