<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 12 staff
        User::factory()->count(12)->staff()->create();

        // 3 manager
        User::factory()->count(3)->manager()->create();

        // 500 customers
        User::factory()->count(500)->customer()->create();

        // Test customer account
        User::factory()->customer()->create([
            'email' => 'customer@example.com',
            'password' => 'customerPassword',
        ]);

        // Test staff account 
        User::factory()->staff()->create([
            'email' => 'staff@example.com',
            'password' => 'staffPassword',
        ]);

        // Test manager account
        User::factory()->manager()->create([
            'email' => 'manager@example.com',
            'password' => 'managerPassword',
        ]);
    }
}
