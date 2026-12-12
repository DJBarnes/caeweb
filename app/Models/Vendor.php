<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A company items are ordered from. */
class Vendor extends Model
{
    protected $table = 'vendor';

    protected $guarded = ['id'];
}
