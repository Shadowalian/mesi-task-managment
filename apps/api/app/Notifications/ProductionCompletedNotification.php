<?php

namespace App\Notifications;

use App\Models\ProductionJob;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ProductionCompletedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly ProductionJob $productionJob,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $order = $this->productionJob->order()->withoutGlobalScopes()->first();

        return [
            'production_job_id' => $this->productionJob->id,
            'production_job_number' => $this->productionJob->number,
            'order_id' => $this->productionJob->order_id,
            'order_number' => $order?->number,
            'branch_id' => $this->productionJob->branch_id,
            'message' => "Production job {$this->productionJob->number} completed.",
        ];
    }
}
