<?php

namespace App\Support;

use App\Models\CalendarEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use RRule\RRule;
use Throwable;

/**
 * Expanding calendar events into the occurrences that fall in a date range.
 *
 * Start and End are Eastern wall-clock times. A repeating event
 * (RecurrenceRule, e.g. FREQ=WEEKLY;BYDAY=MO,WE) keeps its wall-clock time
 * across daylight saving changes, and its length in wall-clock time, so a
 * 22:00-02:00 shift is 22:00-02:00 every week.
 *
 * RecurrenceException lists occurrences that were deleted or changed on
 * their own, separated by semicolons. They are matched by date, so moving a
 * whole series to another time of day keeps them skipped. (Kendo needed a
 * patch, _updateExceptionForSeries, to do that.) Kendo wrote them as UTC
 * times like 20141210T140000Z; this app writes Eastern times like
 * 20141210T090000.
 */
class Occurrences
{
    /** Never expand more than this many occurrences of one event. */
    private const MAX = 1000;

    /** A query for the events in $table that may have occurrences in the range. */
    public static function query(string $table, CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        $from = $from->format('Y-m-d H:i:s');
        $to = $to->format('Y-m-d H:i:s');

        return CalendarEvent::in($table)
            ->where('Start', '<', $to)
            ->where(fn (Builder $query) => $query->where('End', '>', $from)->orWhere('RecurrenceRule', '!=', ''));
    }

    /**
     * The occurrences of an event that overlap the range.
     *
     * @return list<array{start: CarbonImmutable, end: CarbonImmutable, occurrence: ?string}>
     *         occurrence is the key used in RecurrenceException, or null if the event doesn't repeat.
     */
    public static function between(CalendarEvent $event, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $start = self::eastern($event->Start);
        // The length in wall-clock time (Start and End are stored without a zone).
        $length = (int) CarbonImmutable::parse($event->Start, 'UTC')->diffInSeconds(CarbonImmutable::parse($event->End, 'UTC'));

        if ($event->RecurrenceRule === '') {
            $end = self::eastern($event->End);

            return $end > $from && $start < $to ? [['start' => $start, 'end' => $end, 'occurrence' => null]] : [];
        }

        try {
            $rule = new RRule($event->RecurrenceRule, $start->toDateTime());
            $found = $rule->getOccurrencesBetween($from->subSeconds($length)->toDateTime(), $to->toDateTime(), self::MAX);
        } catch (Throwable) {
            return [];
        }

        $skipped = self::skippedDates($event->RecurrenceException);
        $result = [];
        foreach ($found as $occurrence) {
            $occurrenceStart = self::eastern($occurrence->format('Y-m-d H:i:s'));
            $occurrenceEnd = self::wallClockAdd($occurrenceStart, $length);
            if ($occurrenceEnd <= $from || isset($skipped[$occurrenceStart->toDateString()])) {
                continue;
            }
            $result[] = ['start' => $occurrenceStart, 'end' => $occurrenceEnd, 'occurrence' => self::key($occurrenceStart)];
        }

        return $result;
    }

    /** Add an occurrence to an event's RecurrenceException, so it is skipped. */
    public static function skip(CalendarEvent $event, string $occurrence): void
    {
        $key = self::key(self::eastern($occurrence));
        $existing = array_filter(array_map('trim', explode(';', $event->RecurrenceException)));
        if (! in_array($key, $existing, true)) {
            $existing[] = $key;
        }
        $event->RecurrenceException = implode(';', $existing).';';
    }

    /** The RecurrenceException key for an occurrence: its Eastern start, like 20261214T090000. */
    public static function key(CarbonImmutable $start): string
    {
        return $start->format('Ymd\THis');
    }

    /** Parse a stored or submitted time as Eastern. Times with a zone (Z, -05:00) are converted. */
    public static function eastern(string $value): CarbonImmutable
    {
        $zone = config('app.timezone');

        return CarbonImmutable::parse($value, $zone)->setTimezone($zone);
    }

    /** @return array<string, true> the dates (Y-m-d) listed in a RecurrenceException */
    private static function skippedDates(string $exceptions): array
    {
        $dates = [];
        foreach (array_filter(array_map('trim', explode(';', $exceptions))) as $value) {
            try {
                $dates[self::eastern($value)->toDateString()] = true;
            } catch (Throwable) {
                // Ignore anything that isn't a date.
            }
        }

        return $dates;
    }

    /**
     * Add seconds to a time as if every day had 24 hours, so an occurrence
     * keeps its wall-clock end time on the night daylight saving changes.
     */
    private static function wallClockAdd(CarbonImmutable $start, int $seconds): CarbonImmutable
    {
        $wallClock = CarbonImmutable::parse($start->format('Y-m-d H:i:s'), 'UTC')->addSeconds($seconds);

        return CarbonImmutable::parse($wallClock->format('Y-m-d H:i:s'), $start->tz);
    }
}
