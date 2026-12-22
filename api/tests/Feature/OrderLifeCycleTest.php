<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Exceptions\InvalidOrderStateException;
use Illuminate\Support\Carbon;

function createOrderWithAvailableProducts()
{
    $products = Product::factory()
        ->available()
        ->count(10)
        ->withCategories()
        ->create();

    $order = Order::factory()->create();

    $orderItemArray = [];
    foreach ($products as $product) {
        $orderItemArray[] = [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => rand(1, 10),
            'unit_price' => null,
        ];
    }
    OrderItem::upsertItems($orderItemArray);
    return $order->fresh();
}

it('marks an order as paid', function(){
    // Arrange: build the data
    $order = createOrderWithAvailableProducts();

    // Act: call the method to test
    $order->markAsPaid();
    $order = $order->fresh('items');

    expect($order->items)->toHaveCount(10);

    foreach($order->items as $item) {
        $product = Product::find($item->product_id);
        expect($item->unit_price)->toBe($product->price);
    }
    
    // Assert: check the result with expect()
    expect($order->paid_at)->not->toBeNull();
    expect($order->ship_to)->toHaveKeys(['name', 'phone', 'email']);
});

it('throws an exception when one or more product is not available', function(){
    
    $products = Product::factory()
        ->notAvailable()
        ->count(5)
        ->withCategories()
        ->create();

    $order = Order::factory()->create();

    $orderItemArray =[];
    foreach ($products as $product) {
        $orderItemArray[] = [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => rand(1, 10),
            'unit_price' => null,
        ];
    }
    OrderItem::upsertItems($orderItemArray);
    
    expect(fn () => $order->markAsPaid())
        ->toThrow(InvalidOrderStateException::class);
    // Check the transaction is working, there shouldn't be any updates when an exception thrown
    $order = $order->fresh();
    expect($order->paid_at)->toBeNull();
});

it('throws on paying twice', function(){
    $order = createOrderWithAvailableProducts();
    $order->markAsPaid();

    expect(fn () => $order->markAsPaid())
        ->toThrow(InvalidOrderStateException::class, 'This order has already been paid.');
});

it('throws on paying for empty order', function(){
    $order = Order::factory()->create();

    expect(fn () => $order->markAsPaid())
        ->toThrow(InvalidOrderStateException::class, 'There are no items to order.');
});

it('throws on shipping an unpaid order', function(){
    $order = createOrderWithAvailableProducts();

    expect(fn () => $order->markAsShipped())
        ->toThrow(InvalidOrderStateException::class, 'Order has to be paid before shipping');
});

it('should update shipped_at but not paid_at on markAsShipped', function(){
    $order = createOrderWithAvailableProducts()
        ->markAsPaid();
    $paidAtBeforeShipped = $order->paid_at;

    $order->markAsShipped();
    $order = $order->fresh();
    expect($order->shipped_at)->not->toBeNull();    
    expect($order->paid_at)->toEqual($paidAtBeforeShipped);    
});

it('should throw on shipping same order twice', function(){
    $order = createOrderWithAvailableProducts()
        ->markAsPaid()
        ->markAsShipped();

    expect(fn() => $order->markAsShipped())
        ->toThrow(InvalidOrderStateException::class, 'Order already shipped');
});

it('should throw when shipped_at happens earlier then paid_at', function(){
    $order = createOrderWithAvailableProducts()
        ->markAsPaid(Carbon::parse('yesterday'));

    expect(fn() => $order->markAsShipped(Carbon::parse('last week')))
        ->toThrow(InvalidOrderStateException::class, 'Shipped at date should be after paid at');
});

it('should only change canceled_at on markAsCanceled', function(){
    $order = createOrderWithAvailableProducts();
    $basePaidAt = $order->paid_at;
    $baseShippedAt = $order->shipped_at;
    $order->markAsCanceled();

    expect($order->canceled_at)->not->toBeNull();
    expect($order->paid_at)->toEqual($basePaidAt);
    expect($order->shipped_at)->toEqual($baseShippedAt);
});

it('should throw on cancel paid order', function(){
    $paidOrder = createOrderWithAvailableProducts()->markAsPaid();
    expect(fn() => $paidOrder->markAsCanceled())
        ->toThrow(InvalidOrderStateException::class, 'Order cannot be canceled if it has been paid');
});

it('should throw on cancel twice', function(){
    $canceledOrder = createOrderWithAvailableProducts()->markAsCanceled();
    expect(fn() => $canceledOrder->markAsCanceled())
        ->toThrow(InvalidOrderStateException::class, 'Order already canceled');
});