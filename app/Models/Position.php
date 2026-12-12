<?php

namespace App\Models;

use App\Models\Concerns\LocalDates;
use Illuminate\Database\Eloquent\Model;

/** A job: attendant, administrator, programmer, director or building coordinator. */
class Position extends Model
{
    use LocalDates;

    protected $table = 'positions';

    protected $guarded = ['id'];
}
