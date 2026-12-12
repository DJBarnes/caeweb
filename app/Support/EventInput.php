<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Checking and cleaning up a calendar event sent by the pages.
 *
 * Times may arrive as Eastern wall-clock times ("2026-12-14T09:00:00") or
 * with a time zone ("2026-12-14T14:00:00Z"); both are stored as Eastern
 * wall-clock times, which is what the original stored.
 */
class EventInput
{
    /** Staff shifts have no title (the original's editor hid it); room bookings need one. */
    public static function rules(bool $titleRequired = true): array
    {
        return [
            'Title' => [$titleRequired ? 'required' : 'nullable', 'string', 'max:255'],
            'Start' => ['required', 'date'],
            'End' => ['required', 'date', 'after:Start'],
            'RecurrenceId' => ['nullable', 'string', 'max:255'],
            'RecurrenceRule' => ['nullable', 'string', 'max:255', 'regex:/^(FREQ=[A-Z]+)(;[A-Z]+=[A-Z0-9,+\-]+)*$/'],
            'RecurrenceException' => ['nullable', 'string', 'max:10000', 'regex:/^[0-9TZ;]*$/'],
        ];
    }

    public static function normalize(array $input): array
    {
        return [
            'Title' => $input['Title'] ?? '',
            'Start' => self::toEastern($input['Start']),
            'End' => self::toEastern($input['End']),
            'RecurrenceId' => $input['RecurrenceId'] ?? '',
            'RecurrenceRule' => $input['RecurrenceRule'] ?? '',
            'RecurrenceException' => $input['RecurrenceException'] ?? '',
        ];
    }

    /** Any date-time string => Eastern wall-clock 'Y-m-d H:i:s'. */
    public static function toEastern(string $value): string
    {
        return CarbonImmutable::parse($value, config('app.timezone'))
            ->setTimezone(config('app.timezone'))
            ->format('Y-m-d H:i:s');
    }
}
