<?php

namespace App\Models\Concerns;

use DateTimeInterface;

/**
 * Dates in JSON as Eastern 'Y-m-d H:i:s', as the original sent them.
 * (Laravel's default is ISO 8601 in UTC, e.g. 2017-11-30T20:48:45.000000Z,
 * which the pages would show as-is.)
 */
trait LocalDates
{
    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}
