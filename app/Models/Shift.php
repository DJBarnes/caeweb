<?php

namespace App\Models;

use App\Models\Concerns\LocalDates;
use Illuminate\Database\Eloquent\Model;

/** One clock-in to clock-out. clockOut is null while still clocked in. eid is the user id. */
class Shift extends Model
{
    use LocalDates;

    protected $table = 'shifts';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['eid' => 'integer'];
    }
}
