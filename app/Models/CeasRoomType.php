<?php

namespace App\Models;

use App\Models\Concerns\LocalDates;
use Illuminate\Database\Eloquent\Model;

/** A kind of room: classroom, computer classroom, breakout room or special room. */
class CeasRoomType extends Model
{
    use LocalDates;

    protected $table = 'ceas_room_types';

    protected $guarded = ['id'];
}
