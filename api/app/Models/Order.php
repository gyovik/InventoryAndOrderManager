<?php

namespace App\Models;

use App\Models\Address;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes, HasFactory;

    protected $fillable = [
        "customer_id",
        "address_id",
        "comment",
        "ship_to",
        "paid_at",
        "shipped_at",
        "canceled_at",
    ];

    protected function casts()
    {
        return[
            "paid_at" => "datetime",
            "shipped_at" => "datetime",
            "canceled_at" => "datetime",
            "ship_to" => "array",
        ];
    } 

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function address() 
    {
        return $this->belongsTo(Address::class);
    }
}
