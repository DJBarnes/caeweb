<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Models\Semester;
use App\Models\User;
use App\Support\Calendars;
use App\Support\EventInput;
use App\Support\EventStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The staff schedules (/employee/api/adminschedule, attendantschedule,
 * programmerschedule): who works when. Everyone with Employee access can
 * read them; changing them needs acc_crud_schedule (see routes/web.php).
 */
class StaffScheduleController extends Controller
{
    /** The occurrences between ?start and ?end (see EventStore::list). */
    public function index(Request $request, string $schedule): array
    {
        return EventStore::list($request, Calendars::staffTable($schedule));
    }

    /** The people on a schedule, with their calendar colors. */
    public function people(string $schedule): Collection
    {
        return User::where('position_id', Calendars::STAFF[$schedule][1] ?? abort(404))
            ->orderBy('fullname')
            ->get(['id', 'username', 'fullname', 'schedule_color', 'position_id'])
            ->each(fn (User $user) => $user->setAttribute('hours', '00:00'));
    }

    public function store(Request $request, string $schedule): JsonResponse
    {
        $event = EventStore::create($request, Calendars::staffTable($schedule), $this->validated($request, $schedule));

        return response()->json($event, 201);
    }

    public function update(Request $request, string $schedule, int $id): CalendarEvent
    {
        $event = CalendarEvent::in(Calendars::staffTable($schedule))->findOrFail($id);
        $event->update($this->validated($request, $schedule));

        return $event;
    }

    /** ?occurrence deletes just that occurrence of a repeating shift. */
    public function destroy(Request $request, string $schedule, int $id): JsonResponse
    {
        EventStore::delete($request, Calendars::staffTable($schedule), $id);

        return response()->json(null, 204);
    }

    /** The last day of the next semester, which repeating shifts end on (null if none is set up). */
    public function endOfNextSemester(): JsonResponse
    {
        return response()->json(Semester::where('start_date', '>', today()->toDateString())->orderBy('start_date')->value('end_date'));
    }

    private function validated(Request $request, string $schedule): array
    {
        $input = $request->validate(EventInput::rules(titleRequired: false) + [
            'Employee' => ['required', 'integer'],
            'Availability' => ['nullable', 'integer'],
        ]);

        abort_unless(User::whereKey($input['Employee'])->where('position_id', Calendars::STAFF[$schedule][1])->exists(), 422, 'That person is not on this schedule.');

        $event = EventInput::normalize($input);
        // As in the original's shift editor: a shift may end after midnight, but not a day later.
        abort_if(EventStore::hours($event) > 24, 422, 'A shift can be at most 24 hours long.');

        return $event + [
            'Employee' => $input['Employee'],
            'Availability' => $input['Availability'] ?? 0,
        ];
    }
}
