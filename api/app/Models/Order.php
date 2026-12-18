<?php

namespace App\Models;

use App\Exceptions\InvalidOrderStateException;
use App\Models\Address;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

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


    private function hasBeenCanceled(): bool
    {
        return $this->canceled_at !== null;
    }

    private function alreadyPaid(): bool
    {
        return $this->paid_at !== null;
    }

    private function updatePrices()
    {
        OrderItem::upsertPrices($this->items);
    }

    private function alreadyShipped(): bool
    {
        return $this->shipped_at !== null;
    }

    private function fillShipTo(): void
    {
        // Get the selected address and customer details as array, cast will convert it to JSON
        $addressLinesArray = array_filter([$this->address->address_line_1, $this->address->address_line_2, $this->address->address_line_3], fn ($addressLine) => ! empty($addressLine));
        $addressLines = implode(', ', $addressLinesArray );

        $this->ship_to = [
            'name' =>           $this->customer->name,
            'phone' =>          $this->customer->phone,
            'email' =>          $this->customer->email,
            'address_lines' =>  $addressLines,
            'post_code' =>      $this->address->post_code,
            'city' =>           $this->address->city,
        ];
    }

    private function runGuards(): void
    {
        if ($this->hasBeenCanceled()) {
            throw new InvalidOrderStateException('Order has been canceled, cannot be paid. Please contact one of the staff members to find a solution.');
        }

        if ($this->alreadyPaid()) {
            throw new InvalidOrderStateException('This order has already been paid.');
        }

        if ($this->items->isEmpty()) {
            throw new InvalidOrderStateException('There are no items to order.');
        }

        if ($this->address === null) {
            throw new InvalidOrderStateException('Need to choose an address first.');
        }

        if ($this->customer === null) {
            throw new InvalidOrderStateException('Somehow we don\'t have your details');
        }

        $this->items->load('product');

        foreach($this->items as $item) {
            if (! $item->product->is_available) {
                throw new InvalidOrderStateException('One of the items (' . $item->product->name . ') in your cart is no longer available');
            }
        }
    }

    public function markAsPaid(?Carbon $at = null): self
    {
        DB::transaction(function () use ($at) {
            // Lock the data for this transaction, and get the most up to date data into the current object
            static::lockForUpdate()->find($this->id);
            $this->refresh();

            $this->runGuards();

            // Generate and fill the ship_to field to freeze the customer's details at pay
            $this->fillShipTo();

            // Get the up to date price from product table, save it to each orderItem
            $this->updatePrices();

            $this->paid_at = $at ?? Carbon::now();
            $this->save();
        });

        $this->load('items');

        return $this;
    }

    public function markAsShipped(?Carbon $at = null): self
    {
        DB::transaction(function () use ($at) {
            // Lock the data for this transaction, and get the most up to date data into the current object
            static::lockForUpdate()->find($this->id);
            $this->refresh();

            //  Make sure we can make the order shipped
            if (! $this->alreadyPaid()) {
                throw new InvalidOrderStateException('Order has to be paid before shipping');
            }

            if ($this->alreadyShipped()) {
                throw new InvalidOrderStateException('Order already shipped');
            }

            if ($at !== null && $at < $this->paid_at) {
                throw new InvalidOrderStateException('Shipped at date should be after paid at');
            }

            // Make it shipped and save
            $this->shipped_at = $at ?? Carbon::now();
            $this->save();
        });

        return $this;
    }

    public function markAsCanceled(?Carbon $at = null): self
    {
        DB::transaction(function () use ($at) {
            // Lock the data for this transaction, and get the most up to date data into the current object
            static::lockForUpdate()->find($this->id);
            $this->refresh();

            //  Make sure we can make the order canceled
            if ($this->hasBeenCanceled()) {
                throw new InvalidOrderStateException('Order already canceled');
            }

            if ($this->alreadyShipped()) {
                throw new InvalidOrderStateException('Order cannot be canceled if it has been shipped');
            }

            if ($this->alreadyPaid()) {
                throw new InvalidOrderStateException('Order cannot be canceled if it has been paid');
            }

            if ($at !== null && $at < $this->created_at) {
                throw new InvalidOrderStateException('Cancled at date should be after created at');
            }

            // Make it canceled and save
            $this->canceled_at = $at ?? Carbon::now();
            $this->save();
        });
        return $this;
    }
}
