<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Models\Semester;
use App\Models\User;
use App\Support\Calendars;
use App\Support\EventInput;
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
    public function index(string $schedule): Collection
    {
        return CalendarEvent::in(Calendars::staffTable($schedule))->orderBy('Start')->get();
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
        $event = CalendarEvent::in(Calendars::staffTable($schedule))->create($this->validated($request, $schedule));

        return response()->json($event, 201);
    }

    public function update(Request $request, string $schedule, int $id): CalendarEvent
    {
        $event = CalendarEvent::in(Calendars::staffTable($schedule))->findOrFail($id);
        $event->update($this->validated($request, $schedule));

        return $event;
    }

    public function destroy(string $schedule, int $id): JsonResponse
    {
        CalendarEvent::in(Calendars::staffTable($schedule))->findOrFail($id)->delete();

        return response()->json(null, 204);
    }

    /** The last day of the next semester, which repeating shifts end on (null if none is set up). */
    public function endOfNextSemester(): ?string
    {
        return Semester::where('start_date', '>', today()->toDateString())->orderBy('start_date')->value('end_date');
    }

    private function validated(Request $request, string $schedule): array
    {
        $input = $request->validate(EventInput::rules() + [
            'Employee' => ['required', 'integer'],
            'Availability' => ['nullable', 'integer'],
        ]);

        abort_unless(User::whereKey($input['Employee'])->where('position_id', Calendars::STAFF[$schedule][1])->exists(), 422, 'That person is not on this schedule.');

        return EventInput::normalize($input) + [
            'Employee' => $input['Employee'],
            'Availability' => $input['Availability'] ?? 0,
        ];
    }
}
