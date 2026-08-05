<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductionJobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'order_id' => $this->order_id,
            'order' => OrderResource::make($this->whenLoaded('order')),
            'order_item_id' => $this->order_item_id,
            'order_item' => OrderItemResource::make($this->whenLoaded('orderItem')),
            'branch_id' => $this->branch_id,
            'stage_route' => $this->stage_route,
            'current_stage' => $this->current_stage?->value,
            'current_stage_label' => $this->current_stage?->label(),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'assigned_to' => $this->assigned_to,
            'assignee' => UserResource::make($this->whenLoaded('assignee')),
            'machine_id' => $this->machine_id,
            'machine' => MachineResource::make($this->whenLoaded('machine')),
            'qty_planned' => $this->qty_planned,
            'qty_done' => $this->qty_done,
            'qty_rejected' => $this->qty_rejected,
            'scheduled_start' => $this->scheduled_start,
            'scheduled_end' => $this->scheduled_end,
            'started_at' => $this->started_at,
            'completed_at' => $this->completed_at,
            'rework_count' => $this->rework_count,
            'priority' => $this->priority?->value,
            'priority_label' => $this->priority?->label(),
            'stage_events' => ProductionStageEventResource::collection($this->whenLoaded('stageEvents')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
