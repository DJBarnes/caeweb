<?php

namespace App\Models;

use App\Models\Concerns\LocalDates;
use Illuminate\Database\Eloquent\Model;

/** A semester's first and last day. id is a name like fall2014. */
class Semester extends Model
{
    use LocalDates;

    protected $table = 'semester_start';

    protected $guarded = ['id'];

    protected $keyType = 'string';

    public $incrementing = false;
}
