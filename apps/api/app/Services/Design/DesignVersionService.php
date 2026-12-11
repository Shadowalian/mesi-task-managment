<?php

namespace App\Services\Design;

use App\Models\DesignRequest;

class DesignVersionService
{
    /**
     * Next version number for a design request.
     *
     * Caller must already hold a row lock on the design request (e.g. lockForUpdate
     * in UploadDesignVersion). Postgres rejects FOR UPDATE with aggregate functions,
     * so we never lock+max() in one query.
     */
    public function nextVersionNumber(DesignRequest $designRequest): int
    {
        $current = $designRequest->versions()
            ->orderByDesc('version_number')
            ->value('version_number');

        return ((int) $current) + 1;
    }
}
