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

        if (! $attachable instanceof Order) {
            return false;
        }

        // Designers can open brief files on jobs assigned to them (any office).
        if ($user->hasRoleName(\App\Enums\RoleName::Designer)) {
            return $attachable->designRequests()
                ->withoutGlobalScopes()
                ->where('assigned_designer_id', $user->id)
                ->exists();
        }

        // Workshop people need the client brief/design files on jobs assigned to them.
        if ($user->hasRoleName(\App\Enums\RoleName::WorkshopReceptionist)) {
            return $attachable->productionJobs()
                ->withoutGlobalScopes()
                ->where('assigned_to', $user->id)
                ->exists();
        }

        // The receptionist a job was handed to runs its desk, even from another office.
        return $attachable->assigned_receptionist_id !== null
            && (int) $attachable->assigned_receptionist_id === (int) $user->id;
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
