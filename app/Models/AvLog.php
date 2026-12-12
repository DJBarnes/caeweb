<?php

namespace App\Models;

use App\Models\Concerns\LocalDates;
use Illuminate\Database\Eloquent\Model;

/** A note about a room's audio/visual equipment. */
class AvLog extends Model
{
    use LocalDates;

    protected $table = 'av_log';

    protected $guarded = ['id'];
}
