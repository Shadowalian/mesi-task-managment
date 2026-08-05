<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductionStageEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'production_job_id' => $this->production_job_id,
            'from_stage' => $this->from_stage?->value,
            'to_stage' => $this->to_stage?->value,
            'machine_id' => $this->machine_id,
            'operator_id' => $this->operator_id,
            'operator' => UserResource::make($this->whenLoaded('operator')),
            'type' => $this->type,
            'qty_ok' => $this->qty_ok,
            'qty_rejected' => $this->qty_rejected,
            'reason' => $this->reason,
            'notes' => $this->notes,
            'started_at' => $this->started_at,
            'ended_at' => $this->ended_at,
            'created_at' => $this->created_at,
        ];
    }
}
