<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name'                => 'Petal Glow Necklace Set',
                'description'         => 'Elegant petal-inspired necklace set with a radiant glow finish.',
                'original_price'      => 5799.00,
                'discounted_price'    => 2900.00,
                'discount_percentage' => 50,
                'image_url'           => 'https://placehold.co/600x400?text=Petal+Glow+Necklace+Set',
                'category'            => 'Necklace Sets',
                'stock_quantity'      => 10,
            ],
            [
                'name'                => 'Crystal Harmony Necklace Set',
                'description'         => 'Stunning crystal harmony necklace set for a timeless look.',
                'original_price'      => 4299.00,
                'discounted_price'    => 2150.00,
                'discount_percentage' => 50,
                'image_url'           => 'https://placehold.co/600x400?text=Crystal+Harmony+Necklace+Set',
                'category'            => 'Necklace Sets',
                'stock_quantity'      => 10,
            ],
            [
                'name'                => 'Crystal Luxe Necklace Set',
                'description'         => 'Premium crystal luxe necklace set with exquisite detailing.',
                'original_price'      => 3299.00,
                'discounted_price'    => 1650.00,
                'discount_percentage' => 50,
                'image_url'           => 'https://placehold.co/600x400?text=Crystal+Luxe+Necklace+Set',
                'category'            => 'Necklace Sets',
                'stock_quantity'      => 10,
            ],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}
