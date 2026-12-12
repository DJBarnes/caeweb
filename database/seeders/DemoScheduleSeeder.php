<?php

namespace Database\Seeders;

use App\Models\CalendarEvent;
use App\Models\CeasRoom;
use App\Models\User;
use App\Support\Occurrences;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Demo bookings and shifts around the current week, so the calendars have
 * something to show whenever the demo is opened (it is reset nightly).
 *
 * The repeating events started eight weeks ago, so they cross a daylight
 * saving change for part of the year, and some shifts end after midnight.
 * One lecture has a week where it was moved to another room, and one where
 * it was cancelled, to show edited and deleted occurrences.
 */
class DemoScheduleSeeder extends Seeder
{
    private CarbonImmutable $monday;

    public function run(): void
    {
        $this->monday = CarbonImmutable::now(config('app.timezone'))->startOfWeek();
        $this->rooms();
        $this->staff();
    }

    private function rooms(): void
    {
        $lecture = $this->room('classrooms', 'C-122', 'CS 1110 Lecture', -56, '09:00', '09:50', 'FREQ=WEEKLY;BYDAY=MO,WE,FR', host: 'Dr. Sample');
        // This week's Wednesday lecture moved to C-136 at 10:00; Friday's is cancelled.
        $this->room('classrooms', 'C-136', 'CS 1110 Lecture (moved)', 2, '10:00', '10:50', host: 'Dr. Sample', series: $lecture, replaces: 2);
        $this->skip($lecture, 4);

        $this->room('classrooms', 'C-123', 'ME 2580 Lab', -55, '13:00', '14:50', 'FREQ=WEEKLY;BYDAY=TU,TH', host: 'Prof. Example');
        $this->room('classrooms', 'C-124', 'Statics', -56, '11:00', '12:15', 'FREQ=WEEKLY;BYDAY=MO,WE', host: 'Dr. Demo');
        $this->room('classrooms', 'D-201', 'Senior Design Expo', 3, '18:00', '21:00', type: 2, host: 'CEAS');
        $this->room('classrooms', 'C-141', 'Exam review', 1, '16:00', '17:30', type: 2, host: 'Tutoring Center');

        $this->room('computerclassrooms', 'C-220', 'AutoCAD Workshop', -55, '15:00', '16:30', 'FREQ=WEEKLY;BYDAY=TU', host: 'CAE Center');
        $this->room('computerclassrooms', 'C-224', 'MATLAB Help Hours', -56, '12:00', '13:00', 'FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR', host: 'CAE Center');

        $this->room('breakoutrooms', 'A-120', 'Study group', -54, '19:00', '21:00', 'FREQ=WEEKLY;BYDAY=WE', type: 2, host: 'Student');
        $this->room('breakoutrooms', 'B-122', 'Robotics club', 3, '17:00', '19:00', type: 2, host: 'Robotics club');

        $this->room('specialrooms', 'C-135', 'Advisory board', 1, '08:30', '11:00', type: 2, host: 'Dean\'s office');
    }

    private function staff(): void
    {
        $this->shift('attendantschedule', 'attendant1', -56, '08:00', '12:00', 'FREQ=WEEKLY;BYDAY=MO,WE,FR');
        // Ends after midnight.
        $this->shift('attendantschedule', 'attendant2', -55, '16:00', '00:30', 'FREQ=WEEKLY;BYDAY=TU,TH');
        $this->shift('attendantschedule', 'attendant2', 5, '08:00', '17:00', availability: 1);

        $this->shift('adminschedule', 'admin1', -56, '08:00', '17:00', 'FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR');
        $this->shift('adminschedule', 'admin2', -56, '12:00', '21:00', 'FREQ=WEEKLY;BYDAY=MO,TU,WE,TH');

        $this->shift('programmerschedule', 'programmer1', -56, '10:00', '14:00', 'FREQ=WEEKLY;BYDAY=MO,WE');
        // An overnight shift.
        $this->shift('programmerschedule', 'programmer2', -52, '20:00', '02:00', 'FREQ=WEEKLY;BYDAY=FR');
    }

    /** A room booking starting $day days after this Monday (Attendee 1 = class, 2 = event). */
    private function room(string $table, string $room, string $title, int $day, string $from, string $to, string $rule = '',
        int $type = 1, string $host = '', ?CalendarEvent $series = null, ?int $replaces = null): CalendarEvent
    {
        [$start, $end] = $this->times($day, $from, $to);
        if ($series !== null) {
            $this->skip($series, $replaces);
        }

        return CalendarEvent::in($table)->create([
            'RoomId' => CeasRoom::where('name', $room)->value('id'),
            'Title' => $title, 'Start' => $start, 'End' => $end, 'Attendee' => $type, 'Host' => $host,
            'RecurrenceId' => $series ? (string) $series->id : '', 'RecurrenceRule' => $rule, 'RecurrenceException' => '',
        ]);
    }

    /** A shift starting $day days after this Monday (Availability 1 = unavailable). */
    private function shift(string $table, string $username, int $day, string $from, string $to, string $rule = '', int $availability = 0): void
    {
        [$start, $end] = $this->times($day, $from, $to);
        CalendarEvent::in($table)->create([
            'Employee' => User::where('username', $username)->value('id'),
            'Title' => '', 'Availability' => $availability, 'Start' => $start, 'End' => $end,
            'RecurrenceId' => '', 'RecurrenceRule' => $rule, 'RecurrenceException' => '',
        ]);
    }

    /** Skip a series' occurrence on this week's day $day (0 = Monday). */
    private function skip(CalendarEvent $series, int $day): void
    {
        Occurrences::skip($series, $this->monday->addDays($day)->format('Y-m-d ').substr($series->Start, 11));
        $series->save();
    }

    /** Wall-clock start and end; an end time before the start time is on the next day. */
    private function times(int $day, string $from, string $to): array
    {
        $date = $this->monday->addDays($day);
        $endDate = $to <= $from ? $date->addDay() : $date;

        return [$date->format('Y-m-d ')."{$from}:00", $endDate->format('Y-m-d ')."{$to}:00"];
    }
}
