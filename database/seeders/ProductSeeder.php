<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Product::insert([
            [
                'name' => 'Wireless Mouse',
                'description' => 'Comfortable ergonomic wireless mouse',
                'price' => 250.00,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Mechanical Keyboard',
                'description' => 'RGB backlight, blue switches keyboard',
                'price' => 750.00,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'USB-C Charger',
                'description' => 'Fast charging USB-C wall adapter',
                'price' => 180.00,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

    }
}
