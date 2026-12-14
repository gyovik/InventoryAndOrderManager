<?php

namespace App\Models;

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
     * Summary of upsert
     * @param array {order_id:string, product_id:string, quantity:int, unit_price:int|null} $rows
     * 
     * @return int
     */
    public static function upsertItems(array $rows)
    {
        $updateColumns = ['quantity'];
        if (\array_key_exists('unit_price', $rows[0])) {
            $updateColumns[] = 'unit_price';
        }

        return static::query()->upsert($rows, self::UNIQUE_BY, $updateColumns);
    }
}
