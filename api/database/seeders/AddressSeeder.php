<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Address;
use App\Models\User;

class AddressSeeder extends Seeder
{
    public function run(): void
    {
        $customers = User::customer()->get();

        foreach($customers as $customer) {
            Address::factory()->count(rand(1,3))->for($customer, 'customer')->create();
        }
    }
}
