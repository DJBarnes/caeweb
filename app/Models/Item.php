<?php

namespace App\Models;

use App\Models\Concerns\LocalDates;
use Illuminate\Database\Eloquent\Model;

/** An inventory item. Deleting one only sets active to false. */
class Item extends Model
{
    use LocalDates;

    protected $table = 'item';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'vendor_id' => 'integer', 'email_threshold' => 'integer',
            'on_order_quantity' => 'integer', 'active' => 'boolean'];
    }
}
