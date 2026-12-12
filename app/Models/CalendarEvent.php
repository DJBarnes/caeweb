<?php

namespace App\Models;

use App\Models\Concerns\LocalDates;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * An event on one of the seven calendars. The calendars have the same
 * columns, each in its own table (see App\Support\Calendars), so this one
 * model works with any of them: CalendarEvent::in('classrooms')->get().
 *
 * Start and End are Eastern wall-clock times ('Y-m-d H:i:s'). A repeating
 * event has an iCalendar RRULE in RecurrenceRule (e.g. FREQ=WEEKLY;BYDAY=MO)
 * and the start times of skipped occurrences in RecurrenceException.
 */
class CalendarEvent extends Model
{
    use LocalDates;

    /**
     * No mass-assignment guard: Eloquent caches a model's guardable columns
     * per class, which is wrong when one class serves seven tables (columns
     * only the staff tables have would be dropped). The controllers only
     * pass validated fields.
     */
    protected $guarded = [];

    /** A query on one calendar's table. */
    public static function in(string $table): Builder
    {
        return (new self)->setTable($table)->newQuery();
    }
}
