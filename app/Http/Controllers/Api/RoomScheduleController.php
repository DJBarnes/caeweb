<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Models\CeasRoom;
use App\Support\Calendars;
use App\Support\EventInput;
use App\Support\EventStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The four room calendars (/classroom, /computerclassroom, /breakoutroom,
 * /specialroom) and their room lists.
 */
class RoomScheduleController extends Controller
{
    public function rooms(string $calendar): Collection
    {
        return CeasRoom::where('type', Calendars::ROOMS[$calendar][1] ?? abort(404))->orderBy('name')->get();
    }

    /** The occurrences between ?start and ?end (see EventStore::list). */
    public function index(Request $request, string $calendar): array
    {
        return EventStore::list($request, Calendars::roomTable($calendar));
    }

    public function store(Request $request, string $calendar): JsonResponse
    {
        $event = EventStore::create($request, Calendars::roomTable($calendar), $this->validated($request, $calendar));

        return response()->json($event, 201);
    }

    public function update(Request $request, string $calendar, int $id): CalendarEvent
    {
        $event = CalendarEvent::in(Calendars::roomTable($calendar))->findOrFail($id);
        $event->update($this->validated($request, $calendar));

        return $event;
    }

    /** ?occurrence deletes just that occurrence of a repeating event. */
    public function destroy(Request $request, string $calendar, int $id): JsonResponse
    {
        EventStore::delete($request, Calendars::roomTable($calendar), $id);

        return response()->json(null, 204);
    }

    private function validated(Request $request, string $calendar): array
    {
        $input = $request->validate(EventInput::rules() + [
            'RoomId' => ['required', 'integer'],
            'Attendee' => ['nullable', 'integer', 'min:0'],
            'Host' => ['nullable', 'string', 'max:255'],
        ]);

        // The room must be one of this calendar's rooms.
        abort_unless(CeasRoom::whereKey($input['RoomId'])->where('type', Calendars::ROOMS[$calendar][1])->exists(), 422, 'Unknown room.');

        $event = EventInput::normalize($input);
        // As in the original's event editor: a room booking starts and ends on the same day.
        abort_if(substr($event['Start'], 0, 10) !== substr($event['End'], 0, 10), 422, 'A room booking must start and end on the same day.');

        return $event + [
            'RoomId' => $input['RoomId'],
            'Attendee' => $input['Attendee'] ?? 0,
            'Host' => $input['Host'] ?? '',
        ];
    }
}
