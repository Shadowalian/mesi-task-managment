<?php

namespace App\Notifications;

use App\Models\DesignRequest;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class DesignAssignedNotification extends Notification implements ShouldBroadcast
{
    use Queueable;

    public function __construct(
        public readonly DesignRequest $designRequest,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $order = $this->designRequest->order;

        return [
            'design_request_id' => $this->designRequest->id,
            'order_id' => $this->designRequest->order_id,
            'order_number' => $order?->number,
            'branch_id' => $this->designRequest->branch_id,
            'priority' => $this->designRequest->priority?->value ?? $this->designRequest->priority,
            'message' => 'A design request has been assigned to you.',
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
            new PrivateChannel('branch.'.$this->designRequest->branch_id),
        ];
    }
}
