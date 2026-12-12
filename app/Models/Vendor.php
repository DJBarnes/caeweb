<?php

namespace App\Models;

use App\Models\Concerns\LocalDates;
use Illuminate\Database\Eloquent\Model;

/** A company items are ordered from. */
class Vendor extends Model
{
    use LocalDates;

    protected $table = 'vendor';

    protected $guarded = ['id'];
}
