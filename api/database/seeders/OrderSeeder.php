<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use RuntimeException;

class OrderSeeder extends Seeder
{

    private $numberOfOrdersToSeed = 10000;
    /**
     * Run the database seeds.
     * php artisan db:seed --class=OrderSeeder
     */
    public function run(): void
    {
        // Get customers with addresses
        $customers = User::customer()->has('addresses')->with('addresses')->get();
        
        // Throw an error if there is no customer to work with
        if ($customers->isEmpty() ) {
            throw new RuntimeException('No customer exists yet');
        }

        // Get procudts ids to add them to order as order items
        $productIds = Product::pluck('id')->where('is_available', true)->toArray();

        $weightedCountsByState = $this->weightStates([
            'unpaid' => 15,
            'paid' => 20,
            'shipped' => 55,
            'canceled' => 10,
            ], $this->numberOfOrdersToSeed);

        // Loop through states -> count
        foreach ($weightedCountsByState as $state => $count) {
            // Get a random user with one random address and add
            // $count numbers of $state state orders to it
            for ($i = 0; $i < $count; $i++) {
                $customer = $customers->random();
                $orderAddress = $customer->addresses->random();
                // For each state try to use OrderFactory's canceled, shipped, and paid methods.
                $baseOrder = Order::factory()
                    ->for($customer, 'customer')
                    ->for($orderAddress, 'address')
                    ->create(['created_at' => Carbon::parse('6 month ago')]);

                // Add 1-5 random items for each order
                $itemsToUpsert = [];
                $productIdsForUpsert = Arr::random($productIds, rand(1,5));
                foreach ($productIdsForUpsert as $productId) {
                   $itemsToUpsert[] = [
                        'order_id' => $baseOrder->id,
                        'product_id' => $productId,
                        'quantity' => rand(1, 10),
                        'unit_price' => null
                    ];
                }
                OrderItem::upsertItems($itemsToUpsert);

                // Change the order's state
                match ($state)  {
                    //  Unpaid state needs no action, this is the default state
                    'unpaid' => null,
                    'canceled' => $baseOrder->markAsCanceled(Carbon::parse('1 week ago')), 
                    'paid' => $baseOrder->markAsPaid(Carbon::parse('1 month ago')),
                    'shipped' => $baseOrder
                        ->markAsPaid(Carbon::parse('30 days ago'))
                        ->markAsShipped(Carbon::parse('25 days ago')),

                    default => throw new \InvalidArgumentException("Invalid order state"),
                };               
            }
        }
    }

    private function weightStates(array $weights, int $allCount): array
    {
        $states = array_keys($weights);
        $counts = array_fill_keys($states, 0);
        
        for ($i = 0; $i < $allCount; $i++) {
            $roll = random_int(1, 100);
            $runningTotal = 0;
            foreach ($weights as $state => $weight) {
                $runningTotal += $weight;
                if($roll <= $runningTotal){
                    $counts[$state]++;
                    break;
                }
            }
        }

        return $counts;
    }
}
