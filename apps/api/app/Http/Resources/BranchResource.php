<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type?->value,
            'type_label' => $this->type?->label(),
            'phone' => $this->phone,
            'address' => $this->address,
            'city' => $this->city,
            'timezone' => $this->timezone,
            'is_active' => $this->is_active,
            'is_central' => (bool) $this->is_central,
            'manager_user_id' => $this->manager_user_id,
            'manager' => UserResource::make($this->whenLoaded('manager')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
