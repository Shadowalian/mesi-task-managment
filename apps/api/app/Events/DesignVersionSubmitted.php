<?php

namespace App\Events;

use App\Models\DesignVersion;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DesignVersionSubmitted
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly DesignVersion $designVersion,
        public readonly ?User $submittedBy = null,
    ) {}
}
