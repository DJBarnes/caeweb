<?php

namespace App\Support;

use App\Models\CalendarEvent;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Listing, adding and deleting events in one of the calendar tables, shared
 * by the room and staff schedules.
 */
class EventStore
{
    /**
     * Every occurrence between ?start and ?end (the range the calendar is
     * showing), one entry per occurrence. Each entry is the event's row with
     * Start and End set to that occurrence, plus:
     *  - occurrence: its RecurrenceException key, or null if it doesn't repeat
     *  - SeriesStart / SeriesEnd: the stored Start and End of the whole event
     */
    public static function list(Request $request, string $table): array
    {
        $range = $request->validate(['start' => ['required', 'date'], 'end' => ['required', 'date', 'after:start']]);
        $from = Occurrences::eastern($range['start']);
        $to = Occurrences::eastern($range['end']);
        abort_if($from->diffInDays($to) > 62, 422, 'Ask for at most two months at a time.');

        $entries = [];
        foreach (Occurrences::query($table, $from, $to)->get() as $event) {
            foreach (Occurrences::between($event, $from, $to) as $occurrence) {
                $entries[] = array_merge($event->toArray(), [
                    'Start' => $occurrence['start']->format('Y-m-d H:i:s'),
                    'End' => $occurrence['end']->format('Y-m-d H:i:s'),
                    'occurrence' => $occurrence['occurrence'],
                    'SeriesStart' => $event->Start,
                    'SeriesEnd' => $event->End,
                ]);
            }
        }
        usort($entries, fn ($a, $b) => strcmp($a['Start'], $b['Start']));

        return $entries;
    }

    /**
     * Add an event. With ?occurrence and a RecurrenceId, the new event
     * replaces that one occurrence of the series RecurrenceId, which then
     * skips it. That is how "edit this occurrence" works.
     */
    public static function create(Request $request, string $table, array $data): CalendarEvent
    {
        $occurrence = $request->validate(['occurrence' => ['nullable', 'date']])['occurrence'] ?? null;

        return DB::transaction(function () use ($table, $data, $occurrence) {
            if ($occurrence !== null) {
                $series = CalendarEvent::in($table)->find($data['RecurrenceId']);
                abort_if($series === null || $series->RecurrenceRule === '', 422, 'That repeating event no longer exists.');
                Occurrences::skip($series, $occurrence);
                $series->save();
                // The replacement is a single event.
                $data['RecurrenceRule'] = '';
                $data['RecurrenceException'] = '';
            }

            return CalendarEvent::in($table)->create($data);
        });
    }

    /**
     * Delete an event. With ?occurrence, only that occurrence of a repeating
     * event is removed (it is added to RecurrenceException). Deleting a
     * repeating event also deletes the occurrences that were edited on their own.
     */
    public static function delete(Request $request, string $table, int $id): void
    {
        $occurrence = $request->validate(['occurrence' => ['nullable', 'date']])['occurrence'] ?? null;
        $event = CalendarEvent::in($table)->findOrFail($id);

        DB::transaction(function () use ($table, $event, $occurrence) {
            if ($occurrence !== null) {
                Occurrences::skip($event, $occurrence);
                $event->save();

                return;
            }
            if ($event->RecurrenceRule !== '') {
                CalendarEvent::in($table)->where('RecurrenceId', (string) $event->id)->delete();
            }
            $event->delete();
        });
    }

    /** Hours from Start to End, in wall-clock time. */
    public static function hours(array $data): float
    {
        return CarbonImmutable::parse($data['Start'], 'UTC')->diffInMinutes(CarbonImmutable::parse($data['End'], 'UTC')) / 60;
    }
}
