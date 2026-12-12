<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One item and quantity on an order. */
class OrderItem extends Model
{
    protected $table = 'order_item';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['order_id' => 'integer', 'item_id' => 'integer', 'order_qty' => 'integer'];
    }
}
