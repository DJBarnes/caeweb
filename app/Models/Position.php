<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A job: attendant, administrator, programmer, director or building coordinator. */
class Position extends Model
{
    protected $table = 'positions';

    protected $guarded = ['id'];
}
