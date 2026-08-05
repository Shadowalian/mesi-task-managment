<?php

namespace App\Notifications;

use App\Models\DesignVersion;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class DesignVersionUploadedNotification extends Notification implements ShouldBroadcast
{
    use Queueable;

    public function __construct(
        public readonly DesignVersion $designVersion,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $designRequest = $this->designVersion->designRequest;
        $order = $designRequest?->order;

        return [
            'design_version_id' => $this->designVersion->id,
            'design_request_id' => $this->designVersion->design_request_id,
            'order_id' => $designRequest?->order_id,
            'order_number' => $order?->number,
            'version_number' => $this->designVersion->version_number,
            'branch_id' => $designRequest?->branch_id,
            'message' => "Design version {$this->designVersion->version_number} uploaded for review.",
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        $branchId = $this->designVersion->designRequest?->branch_id;

        $channels = [];

        if ($branchId !== null) {
            $channels[] = new PrivateChannel('branch.'.$branchId);
        }

        if ($this->designVersion->designRequest?->order_id !== null) {
            $channels[] = new PrivateChannel('order.'.$this->designVersion->designRequest->order_id);
        }

        return $channels;
    }
}
