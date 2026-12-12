<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Models\CeasRoom;
use App\Support\Calendars;
use App\Support\Occurrences;
use Illuminate\Http\Request;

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
    public function __invoke(Request $request): array
    {
        $from = Occurrences::eastern($request->input('startdate', 'today'));
        $to = Occurrences::eastern($request->input('enddate', 'today +7 days'));
        abort_if($to->lessThan($from) || $from->diffInDays($to) > 366, 422, 'Use a date range of at most a year.');

        $events = [];
        foreach ($this->roomEvents($request->input('room')) as [$room, $event]) {
            foreach (Occurrences::between($event, $from, $to) as $occurrence) {
                $events[] = [
                    'start' => $occurrence['start']->format('Y-m-d H:i:s'),
                    'end' => $occurrence['end']->format('Y-m-d H:i:s'),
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
}
