<?php

namespace App\Models;

use App\Models\Concerns\LocalDates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An order of items from one vendor. status: 1 open, 0 closed. */
class Order extends Model
{
    use LocalDates;

    protected $table = 'orders';

    protected $guarded = ['id'];

    public const OPEN = 1;

    public const CLOSED = 0;

    protected function casts(): array
    {
        return ['status' => 'integer'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
