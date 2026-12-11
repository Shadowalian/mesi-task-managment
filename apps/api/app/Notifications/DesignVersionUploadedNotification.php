<?php

namespace App\Notifications;

use App\Models\DesignVersion;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DesignVersionUploadedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly DesignVersion $designVersion,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $designRequest = $this->designVersion->designRequest()->withoutGlobalScopes()->first();
        $order = $designRequest?->order()->withoutGlobalScopes()->first();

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
}
