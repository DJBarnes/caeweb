<?php

namespace Database\Seeders;

use App\Models\CalendarEvent;
use App\Models\CeasRoom;
use App\Models\User;
use App\Support\Calendars;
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
 *
 * mt_srand() makes the room timetables the same after every reset.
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

    /** Monday/Wednesday/Friday classes: 50 minutes, on the hour. */
    private const MWF_SLOTS = ['08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00'];

    /** Tuesday/Thursday classes: 80 minutes. */
    private const TR_SLOTS = ['08:00', '09:30', '11:00', '12:30', '14:00', '15:30', '17:00'];

    private const COURSES = ['CS 1110', 'CS 2230', 'CS 3310', 'ECE 2210', 'ECE 3570', 'ME 2580', 'ME 3600', 'CE 2100', 'CE 3300',
        'IEE 3700', 'CHEG 2600', 'AE 3130', 'PAPR 3040', 'MATH 1220', 'MATH 2720', 'PHYS 2050', 'EDMM 2700', 'CS 4430'];

    private const EVENTS = ['Study group', 'Robotics club', 'SWE meeting', 'Tutoring', 'Senior design team', 'Faculty meeting',
        'Interviews', 'Advising', 'Exam review', 'Workshop'];

    private const HOSTS = ['Dr. Sample', 'Prof. Example', 'Dr. Demo', 'Dr. Placeholder', 'Prof. Test', 'Dr. Mock', 'CAE Center'];

    /**
     * Fill every room's week like a semester timetable: weekly classes of
     * 50 minutes (MWF), 80 minutes (TR) and 150 minutes (labs and evening
     * classes), with some free slots. About 70% of 8:00-22:00 is booked.
     * Each room's choices come from a fixed seed, so the demo looks the same
     * after every reset.
     */
    private function rooms(): void
    {
        foreach (CeasRoom::orderBy('type')->orderBy('name')->get() as $room) {
            $this->fillRoom($room);
        }

        // This week's Wednesday 9:00 lecture in C-122 moved to C-136 at 10:00 (left free for it); Friday's is cancelled.
        $lecture = CalendarEvent::in('classrooms')->where('Title', 'CS 1110 Lecture')->firstOrFail();
        $this->room('classrooms', 'C-136', 'CS 1110 Lecture (moved)', 2, '10:00', '10:50', host: 'Dr. Sample', series: $lecture, replaces: 2);
        $this->skip($lecture, 4);
    }

    private function fillRoom(CeasRoom $room): void
    {
        mt_srand(crc32($room->name));
        $table = Calendars::tableForRoomType($room->type);
        // Classrooms hold classes; breakout and special rooms mostly hold events.
        $classes = in_array($room->type, [1, 2], true);
        $fridayLab = mt_rand(1, 100) <= 40;

        foreach (self::MWF_SLOTS as $time) {
            if ($room->name === 'C-122' && $time === '09:00') {
                $this->room($table, $room->name, 'CS 1110 Lecture', -56, '09:00', '09:50', 'FREQ=WEEKLY;BYDAY=MO,WE,FR', host: 'Dr. Sample');

                continue;
            }
            if (mt_rand(1, 100) > 90) {
                continue;
            }
            $days = 'MO,WE,FR';
            // A Friday afternoon lab takes the place of the 13:00-15:00 Friday classes.
            if ($fridayLab && $time >= '13:00' && $time <= '15:00') {
                $days = 'MO,WE';
            }
            // Wednesday 10:00 in C-136 is left free for the moved lecture.
            if ($room->name === 'C-136' && $time === '10:00') {
                $days = 'MO,FR';
            }
            $this->booking($table, $room, $classes, 0, $time, 50, $days);
        }
        if ($fridayLab) {
            $this->booking($table, $room, $classes, 4, '13:00', 150, 'FR', lab: true);
        }

        foreach (self::TR_SLOTS as $time) {
            if (mt_rand(1, 100) <= 90) {
                $this->booking($table, $room, $classes, 1, $time, 80, 'TU,TH');
            }
        }

        // Evening classes and events, one night a week each.
        foreach (['MO' => 0, 'TU' => 1, 'WE' => 2, 'TH' => 3, 'FR' => 4] as $day => $offset) {
            if (mt_rand(1, 100) <= ($day === 'FR' ? 60 : 85)) {
                $this->booking($table, $room, $classes && mt_rand(1, 100) <= 60, $offset, $offset % 2 ? '18:30' : '18:00', 150, $day, lab: false);
            }
        }
    }

    /** A weekly booking that started eight weeks ago (its first day is $offset days after that Monday). */
    private function booking(string $table, CeasRoom $room, bool $class, int $offset, string $time, int $minutes, string $days, bool $lab = false): void
    {
        $end = CarbonImmutable::parse("2000-01-01 {$time}")->addMinutes($minutes)->format('H:i');
        $title = $class
            ? self::COURSES[mt_rand(0, count(self::COURSES) - 1)].($lab ? ' Lab' : '')
            : self::EVENTS[mt_rand(0, count(self::EVENTS) - 1)];
        $this->room($table, $room->name, $title, -56 + $offset, $time, $end, "FREQ=WEEKLY;BYDAY={$days}",
            type: $class ? 1 : 2, host: self::HOSTS[mt_rand(0, count(self::HOSTS) - 1)]);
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
