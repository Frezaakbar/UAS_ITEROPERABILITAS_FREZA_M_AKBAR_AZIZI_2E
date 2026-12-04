<?php

namespace App\Support;

class EventOwnership
{
    /**
     * Determine whether the authenticated user owns the event.
     */
    public static function allows(int $userId, ?int $ownerId): bool
    {
        return $userId === $ownerId;
    }
}
