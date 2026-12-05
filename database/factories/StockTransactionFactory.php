<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\StockTransaction;
use App\StockTransactionType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockTransaction>
 */
class StockTransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'supplier_id' => null,
            'corrected_transaction_id' => null,
            'type' => fake()->randomElement(StockTransactionType::cases()),
            'quantity' => fake()->numberBetween(1, 100),
            'reference_number' => fake()->optional()->bothify('REF-####'),
            'transaction_date' => fake()->dateTimeBetween('-30 days', 'now'),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Configure the stock transaction as an inbound receipt.
     */
    public function stockIn(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => StockTransactionType::StockIn,
        ]);
    }

    /**
     * Configure the stock transaction as an outbound dispatch.
     */
    public function stockOut(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => StockTransactionType::StockOut,
        ]);
    }
}
