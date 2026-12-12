<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Models\CeasRoom;
use App\Support\Calendars;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use RRule\RRule;
use Throwable;

/**
 * GET /roomschedule/api/kiosk?room=<name>&startdate=...&enddate=...
 *
 * A public JSON feed of a room's bookings, for display screens outside the
 * rooms. Repeating events are expanded into one entry per occurrence.
 * Without room, it lists every classroom booking. The original also
 * answered JSONP; this one is plain JSON.
 */
class KioskController extends Controller
{
    /** Never expand more than this many occurrences of one event. */
    private const MAX_OCCURRENCES = 1000;

    public function __invoke(Request $request): array
    {
        $from = CarbonImmutable::parse($request->input('startdate', 'today'));
        $to = CarbonImmutable::parse($request->input('enddate', 'today +7 days'));
        abort_if($to->lessThan($from) || $from->diffInDays($to) > 366, 422, 'Use a date range of at most a year.');

        $events = [];
        foreach ($this->roomEvents($request->input('room')) as [$room, $event]) {
            foreach ($this->occurrences($event, $from, $to) as [$start, $end]) {
                $events[] = [
                    'start' => $start->format('Y-m-d H:i:s'),
                    'end' => $end->format('Y-m-d H:i:s'),
                    'title' => $event->Title,
                    'host' => $event->Host,
                    'room' => $room,
                ];
            }
        }
        usort($events, fn ($a, $b) => strcmp($a['start'], $b['start']));

        return $events;
    }

    /** @return iterable<array{0: string, 1: CalendarEvent}> */
    private function roomEvents(?string $roomName): iterable
    {
        $rooms = CeasRoom::query()
            ->when($roomName, fn ($query) => $query->where('name', $roomName), fn ($query) => $query->where('type', 1))
            ->get();

        foreach ($rooms as $room) {
            $table = Calendars::tableForRoomType($room->type);
            foreach ($table ? CalendarEvent::in($table)->where('RoomId', $room->id)->get() : [] as $event) {
                yield [$room->name, $event];
            }
        }
    }

    /** The start and end of each occurrence of an event that overlaps the range. */
    private function occurrences(CalendarEvent $event, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $start = CarbonImmutable::parse($event->Start);
        $length = $start->diffInSeconds(CarbonImmutable::parse($event->End));

        if ($event->RecurrenceRule === '') {
            $end = $start->addSeconds($length);

            return $end > $from && $start < $to ? [[$start, $end]] : [];
        }

        try {
            $rule = new RRule($event->RecurrenceRule, $start->toDateTime());
        } catch (Throwable) {
            return [];
        }

        $skipped = array_filter(array_map('trim', explode(';', $event->RecurrenceException)));
        $result = [];
        foreach ($rule->getOccurrencesBetween($from->subSeconds($length)->toDateTime(), $to->toDateTime(), self::MAX_OCCURRENCES) as $occurrence) {
            $occurrenceStart = CarbonImmutable::instance($occurrence);
            if (! $this->isSkipped($occurrenceStart, $skipped)) {
                $result[] = [$occurrenceStart, $occurrenceStart->addSeconds($length)];
            }
        }

        return $result;
    }

    /** RecurrenceException lists skipped start times, e.g. 20141210T140000Z;20141217T140000Z. */
    private function isSkipped(CarbonImmutable $start, array $skipped): bool
    {
        foreach ($skipped as $value) {
            try {
                if (CarbonImmutable::parse($value)->setTimezone($start->tz)->equalTo($start)) {
                    return true;
                }
            } catch (Throwable) {
                // Ignore anything that isn't a date.
            }
        }

        return false;
    }
}
