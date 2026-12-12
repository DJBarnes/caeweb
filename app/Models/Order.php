<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An order of items from one vendor. status: 1 open, 0 closed. */
class Order extends Model
{
    protected $table = 'orders';

    protected $guarded = ['id'];

    public const OPEN = 1;

    public const CLOSED = 0;

    protected function casts(): array
    {
        return ['status' => 'integer'];
    }

    public function items(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
