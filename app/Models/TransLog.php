<?php

namespace App\Models;

use App\Models\Concerns\LocalDates;
use Illuminate\Database\Eloquent\Model;

/** A record of a change to the inventory. */
class TransLog extends Model
{
    use LocalDates;

    protected $table = 'trans_log';

    protected $guarded = ['id'];
}
