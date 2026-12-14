<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StockSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $productIds = Product::pluck('id')->toArray();
        $warehouseIds = Warehouse::pluck('id');
        $timeNow = now();

        $rowsToInsert = [];
        foreach ($productIds as $productId) {
            $warehousesToSave = $warehouseIds->random(fake()->numberBetween(1, 3));

            foreach ($warehousesToSave as $warehouseId) { 

                $rowsToInsert[] = [
                    'product_id' => $productId,
                    'warehouse_id' => $warehouseId,
                    'quantity' => fake()->boolean(10) ? 0 : rand(0, 1000),
                    'created_at' => $timeNow,
                    'updated_at' => $timeNow,
                ];

            }
        }

        foreach (array_chunk($rowsToInsert, 500) as $chunk) {
            DB::table('stocks')->insert($chunk);
        }
        
    }
}
