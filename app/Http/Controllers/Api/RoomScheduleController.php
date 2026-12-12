<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Models\CeasRoom;
use App\Support\Calendars;
use App\Support\EventInput;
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

    public function index(string $calendar): Collection
    {
        return CalendarEvent::in(Calendars::roomTable($calendar))->orderBy('Start')->get();
    }

    public function store(Request $request, string $calendar): JsonResponse
    {
        $event = CalendarEvent::in(Calendars::roomTable($calendar))->create($this->validated($request, $calendar));

        return response()->json($event, 201);
    }

    public function update(Request $request, string $calendar, int $id): CalendarEvent
    {
        $event = CalendarEvent::in(Calendars::roomTable($calendar))->findOrFail($id);
        $event->update($this->validated($request, $calendar));

        return $event;
    }

    public function destroy(string $calendar, int $id): JsonResponse
    {
        CalendarEvent::in(Calendars::roomTable($calendar))->findOrFail($id)->delete();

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

        return EventInput::normalize($input) + [
            'RoomId' => $input['RoomId'],
            'Attendee' => $input['Attendee'] ?? 0,
            'Host' => $input['Host'] ?? '',
        ];
    }
}
