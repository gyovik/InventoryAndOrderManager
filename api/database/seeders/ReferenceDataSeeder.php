<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Category::factory()->count(15)->create();

        Warehouse::factory()->count(4)->create();
    }
}
