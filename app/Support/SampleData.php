<?php

namespace App\Support;

/**
 * The demo data, kept as one CSV file per table in database/data/.
 *
 * It is the sample data from the original site (made-up users like admin1
 * and attendant1, and their schedules, shifts, inventory and logs).
 * `php artisan data:export` writes the files from a MySQL/MariaDB copy of the
 * original database; DatabaseSeeder loads them. Passwords are not exported:
 * the seeder gives every user the demo password.
 */
class SampleData
{
    /**
     * Tables in load order (parents first) => the columns to copy.
     * Every table is ordered by its first column.
     *
     * @var array<string, list<string>>
     */
    public const TABLES = [
        'positions' => ['id', 'position_name', 'created_at', 'updated_at'],
        'users' => ['id', 'username', 'fullname', 'position_id', 'email', 'phone', 'schedule_color',
            'acc_room', 'acc_avlog', 'acc_inv', 'acc_emp', 'acc_useradm', 'acc_crud_timesheet',
            'acc_view_timesheet', 'acc_gen_timesheet', 'acc_crud_schedule', 'created_at', 'updated_at'],
        'ceas_room_types' => ['id', 'name', 'created_at', 'updated_at'],
        'ceas_rooms' => ['id', 'name', 'capacity', 'type', 'created_at', 'updated_at'],
        'classrooms' => self::ROOM_EVENT,
        'computerclassrooms' => self::ROOM_EVENT,
        'breakoutrooms' => self::ROOM_EVENT,
        'specialrooms' => self::ROOM_EVENT,
        'adminschedule' => self::STAFF_EVENT,
        'attendantschedule' => self::STAFF_EVENT,
        'programmerschedule' => self::STAFF_EVENT,
        'semester_start' => ['id', 'start_date', 'end_date', 'created_at', 'updated_at'],
        'shifts' => ['id', 'eid', 'clockIn', 'clockOut', 'created_at', 'updated_at'],
        'av_log' => ['id', 'room_name', 'message', 'username', 'created_at', 'updated_at'],
        'vendor' => ['id', 'name', 'url', 'created_at', 'updated_at'],
        'item' => ['id', 'name', 'description', 'quantity', 'vendor_id', 'email_threshold', 'item_url',
            'on_order_quantity', 'active', 'created_at', 'updated_at'],
        'orders' => ['id', 'status', 'created_at', 'updated_at'],
        'order_item' => ['id', 'order_id', 'item_id', 'order_qty', 'created_at', 'updated_at'],
        'trans_log' => ['id', 'username', 'itemname', 'action', 'created_at', 'updated_at'],
    ];

    /**
     * Rows to leave out: test rows in the original that point at users that
     * no longer exist (shifts 1-4 belong to a user 17).
     *
     * @var array<string, array{0: string, 1: string}> table => [column, parent table]
     */
    public const SKIP_ORPHANS = [
        'shifts' => ['eid', 'users'],
        'adminschedule' => ['Employee', 'users'],
        'attendantschedule' => ['Employee', 'users'],
        'programmerschedule' => ['Employee', 'users'],
    ];

    private const ROOM_EVENT = ['id', 'RoomId', 'Title', 'Start', 'End', 'Attendee', 'Host',
        'RecurrenceId', 'RecurrenceRule', 'RecurrenceException', 'created_at', 'updated_at'];

    private const STAFF_EVENT = ['id', 'Title', 'Availability', 'Start', 'End', 'Employee',
        'RecurrenceId', 'RecurrenceRule', 'RecurrenceException', 'created_at', 'updated_at'];

    public static function path(string $table): string
    {
        return database_path("data/{$table}.csv");
    }
}
