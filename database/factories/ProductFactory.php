<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $purchasePrice = fake()->randomFloat(2, 5, 250);
        $sellingPrice = round($purchasePrice * fake()->randomFloat(2, 1.15, 1.85), 2);

        return [
            'category_id' => Category::factory(),
            'supplier_id' => Supplier::factory(),
            'name' => ucwords(fake()->words(3, true)),
            'sku' => strtoupper(fake()->unique()->bothify('STK-####-???')),
            'description' => fake()->sentence(),
            'purchase_price' => $purchasePrice,
            'selling_price' => $sellingPrice,
            'quantity' => fake()->numberBetween(0, 500),
            'low_stock_threshold' => Product::DEFAULT_LOW_STOCK_THRESHOLD,
        ];
    }
}
