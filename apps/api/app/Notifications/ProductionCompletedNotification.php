<?php

namespace App\Notifications;

use App\Models\ProductionJob;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class ProductionCompletedNotification extends Notification implements ShouldBroadcast
{
    use Queueable;

    public function __construct(
        public readonly ProductionJob $productionJob,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $order = $this->productionJob->order;

        return [
            'production_job_id' => $this->productionJob->id,
            'production_job_number' => $this->productionJob->number,
            'order_id' => $this->productionJob->order_id,
            'order_number' => $order?->number,
            'branch_id' => $this->productionJob->branch_id,
            'message' => "Production job {$this->productionJob->number} completed.",
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('branch.'.$this->productionJob->branch_id),
            new PrivateChannel('production.board'),
        ];
    }
}
