<?php

namespace App\Models;

use App\Models\Concerns\LocalDates;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Someone who can log in. Each acc_* flag turns on one part of the site.
 */
class User extends Authenticatable
{
    use LocalDates;

    /** Permission flag => what it allows. */
    public const PERMISSIONS = [
        'acc_room' => 'Room Schedule',
        'acc_avlog' => 'A/V Log',
        'acc_inv' => 'Inventory',
        'acc_emp' => 'Employee (hours and schedules)',
        'acc_useradm' => 'User Admin',
        'acc_crud_timesheet' => 'Edit timesheets (not built)',
        'acc_view_timesheet' => 'View timesheets (not built)',
        'acc_gen_timesheet' => 'Generate timesheets (not built)',
        'acc_crud_schedule' => 'Edit staff schedules',
    ];

    /** Position ids (see the positions table). */
    public const ATTENDANT = 1;

    public const ADMINISTRATOR = 2;

    public const PROGRAMMER = 3;

    protected $guarded = ['id', 'password', 'remember_token'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'position_id' => 'integer']
            + array_fill_keys(array_keys(self::PERMISSIONS), 'boolean');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function hasPermission(string $flag): bool
    {
        return array_key_exists($flag, self::PERMISSIONS) && (bool) $this->getAttribute($flag);
    }
}
