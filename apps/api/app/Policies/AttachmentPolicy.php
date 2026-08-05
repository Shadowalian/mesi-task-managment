<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Order;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class AttachmentPolicy
{
    use ChecksBranchAccess;

    public function viewAny(User $user): bool
    {
        return $user->can('attachments.manage');
    }

    public function view(User $user, Attachment $attachment): bool
    {
        if (! $user->can('attachments.manage')) {
            return false;
        }

        if ($this->sameBranch($user, $attachment)) {
            return true;
        }

        $attachable = $attachment->attachable;

        // Designers can open brief files on jobs assigned to them (any office).
        if ($attachable instanceof Order && $user->hasRoleName(\App\Enums\RoleName::Designer)) {
            return $attachable->designRequests()
                ->withoutGlobalScopes()
                ->where('assigned_designer_id', $user->id)
                ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('attachments.manage');
    }

    public function delete(User $user, Attachment $attachment): bool
    {
        return $user->can('attachments.manage')
            && $this->sameBranch($user, $attachment)
            && ($user->is($attachment->uploader) || $user->can('branches.view_all'));
    }
}
