<?php

namespace App\Support;

class Decimal
{
    /**
     * Normalize a raw DB aggregate (a SUM()/COALESCE() result the driver
     * hands back as null, int, float, or numeric string) into a scale-2
     * bcmath-safe decimal string.
     *
     * Numeric strings are passed straight through bcadd() so precision
     * survives; only an already-lossy float from the driver gets
     * number_format()'d first, since there's no precision left to protect.
     */
    public static function fromAggregate(null|int|float|string $value): string
    {
        if ($value === null) {
            return '0.00';
        }

        if (is_float($value)) {
            $value = number_format($value, 2, '.', '');
        }

        return bcadd((string) $value, '0', 2);
    }
}
