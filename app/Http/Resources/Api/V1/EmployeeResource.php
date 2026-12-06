<?php

namespace App\Http\Resources\Api\V1;

use App\Models\EmployeeProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin EmployeeProfile
 */
class EmployeeResource extends JsonResource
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
            'cpf' => $this->cpf,
            'birth_date' => $this->birth_date?->toDateString(),
            'phone' => $this->phone,
            'gender' => $this->gender,
            'address' => $this->address,
            'number' => $this->number,
            'neighborhood' => $this->neighborhood,
            'city' => $this->city,
            'state' => $this->state,
            'zip_code' => $this->zip_code,
            'notes' => $this->notes,
            'user' => [
                'id' => $this->user?->id,
                'name' => $this->user?->name,
                'email' => $this->user?->email,
                'role' => $this->user?->role?->value,
                'active' => $this->user?->active,
                'unit_id' => $this->user?->unit_id,
                'unit' => $this->user?->unit ? ['id' => $this->user->unit->id, 'name' => $this->user->unit->name] : null,
            ],
        ];
    }
}
