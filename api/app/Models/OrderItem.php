<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    public $incrementing = false;

    private const array UNIQUE_BY = ["order_id", "product_id"];

    protected $fillable = [
        "order_id",
        "product_id",
        "quantity",
        "unit_price"
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Using upsert because the pivot table doesn't have a dedicated id
     * Rows are identified by two colums (order_id, product_id)
     * 
     * @param array<int, array{order_id:int, product_id:int, quantity:int, unit_price:int|null}> $rows
     * @return int
     */
    public static function upsertItems(array $rows): int
    {
        $updateColumns = ['quantity'];
        if (\array_key_exists('unit_price', $rows[0])) {
            $updateColumns[] = 'unit_price';
        }

        return static::query()->upsert($rows, self::UNIQUE_BY, $updateColumns);
    }

    /**
     * Using upsert here instead of DB::updateFrom() for readablility
     * Orders shouldn't have hundreds of items so eager loading is enough for optimalisation
     * 
     * @param Collection $orderItems
     * @return int
     */
    public static function upsertPrices(Collection $orderItems): int
    {
        $orderItems->load('product');

        $rows = [];
        foreach ($orderItems as $orderItem) {
            $rows[] = [
                "order_id"      => $orderItem->order_id,
                "product_id"    => $orderItem->product_id,
                "quantity"      => $orderItem->quantity,
                "unit_price"    => $orderItem->product->price,
            ];
        }

        return static::query()->upsert($rows, self::UNIQUE_BY, ['unit_price']);
    }
}
