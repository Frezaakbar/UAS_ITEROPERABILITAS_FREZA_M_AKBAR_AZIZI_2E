<?php

namespace App\Support;

class EventPricing
{
    /**
     * Determine whether an event ticket is free.
     */
    public static function isFree(int $ticketPrice): bool
    {
        return $ticketPrice <= 0;
    }

    /**
     * Calculate total ticket price for a given quantity.
     */
    public static function totalPrice(int $ticketPrice, int $quantity): int
    {
        if ($ticketPrice < 0 || $quantity <= 0) {
            return 0;
        }

        return $ticketPrice * $quantity;
    }
}
