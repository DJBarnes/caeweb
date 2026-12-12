<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A room that can be scheduled. type is a CeasRoomType id. */
class CeasRoom extends Model
{
    protected $table = 'ceas_rooms';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['capacity' => 'integer', 'type' => 'integer'];
    }
}
