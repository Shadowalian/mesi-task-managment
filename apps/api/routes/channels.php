<?php

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function (User $user, int $id): bool {
    return (int) $user->id === $id;
});

Broadcast::channel('branch.{branchId}', function (User $user, int $branchId): bool {
    return $user->canAccessBranch($branchId);
});

Broadcast::channel('order.{orderId}', function (User $user, int $orderId): bool {
    $order = Order::query()->find($orderId);

    if ($order === null) {
        return false;
    }

    return $user->canAccessBranch((int) $order->branch_id);
});

Broadcast::channel('production.board', function (User $user): bool {
    return $user->can('production.view') || $user->can('production.manage');
});
