<?php

namespace App\Support;

use App\Models\User;

/**
 * Which table holds which calendar.
 *
 * Room Schedule has a calendar per room type, and the Employee app has a
 * staff schedule per position. The URL names are the ones the original
 * pages use (e.g. /classroom, /employee/api/adminschedule).
 */
class Calendars
{
    /** Room calendar name => [table, ceas_room_types id]. */
    public const ROOMS = [
        'classroom' => ['classrooms', 1],
        'computerclassroom' => ['computerclassrooms', 2],
        'breakoutroom' => ['breakoutrooms', 3],
        'specialroom' => ['specialrooms', 4],
    ];

    /** Staff schedule name => [table, position id]. */
    public const STAFF = [
        'adminschedule' => ['adminschedule', User::ADMINISTRATOR],
        'attendantschedule' => ['attendantschedule', User::ATTENDANT],
        'programmerschedule' => ['programmerschedule', User::PROGRAMMER],
    ];

    public static function roomTable(string $name): string
    {
        return self::ROOMS[$name][0] ?? abort(404);
    }

    public static function staffTable(string $name): string
    {
        return self::STAFF[$name][0] ?? abort(404);
    }

    /** The calendar table for a ceas_room_types id. */
    public static function tableForRoomType(int $type): ?string
    {
        foreach (self::ROOMS as [$table, $typeId]) {
            if ($typeId === $type) {
                return $table;
            }
        }

        return null;
    }
}
