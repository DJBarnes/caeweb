<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A note about a room's audio/visual equipment. */
class AvLog extends Model
{
    protected $table = 'av_log';

    protected $guarded = ['id'];
}
