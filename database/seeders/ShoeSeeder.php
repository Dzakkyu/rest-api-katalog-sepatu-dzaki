<?php

namespace Database\Seeders;

use App\Models\Shoe;
use Illuminate\Database\Seeder;

class ShoeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $shoes = [
            ['brand' => 'Nike', 'type' => 'Air Force 1', 'size' => 42],
            ['brand' => 'Adidas', 'type' => 'Ultraboost', 'size' => 43],
            ['brand' => 'Converse', 'type' => 'Chuck Taylor All Star', 'size' => 41],
            ['brand' => 'New Balance', 'type' => '574 Core', 'size' => 42],
            ['brand' => 'Puma', 'type' => 'Suede Classic', 'size' => 40],
        ];

        foreach ($shoes as $attributes) {
            Shoe::query()->firstOrCreate($attributes);
        }
    }
}
