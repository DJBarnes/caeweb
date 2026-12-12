<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A record of a change to the inventory. */
class TransLog extends Model
{
    protected $table = 'trans_log';

    protected $guarded = ['id'];
}
