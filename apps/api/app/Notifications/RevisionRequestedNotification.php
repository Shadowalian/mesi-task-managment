<?php

namespace App\Notifications;

use App\Models\DesignVersion;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RevisionRequestedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly DesignVersion $designVersion,
        public readonly string $comment,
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
            'comment' => $this->comment,
            'branch_id' => $designRequest?->branch_id,
            'message' => 'Revision requested on a design version.',
        ];
    }
}
