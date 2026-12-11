<?php

namespace App\Models;

use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

/**
 * Sanctum writes last_used_at on EVERY authenticated request, which turns each
 * read-only API call into a DB write. Only persist it when it is stale.
 */
class PersonalAccessToken extends SanctumPersonalAccessToken
{
    private const LAST_USED_RESOLUTION_SECONDS = 60;

    public function save(array $options = []): bool
    {
        $dirty = array_keys($this->getDirty());

        if ($this->exists && $dirty === ['last_used_at']) {
            $previous = $this->getOriginal('last_used_at');

            if ($previous !== null
                && now()->diffInSeconds($previous, true) < self::LAST_USED_RESOLUTION_SECONDS) {
                $this->syncOriginalAttribute('last_used_at');

                return true;
            }
        }

        return parent::save($options);
    }
}
