<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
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
            'sku' => strtoupper(fake()->unique()->bothify('VAR-####-??')),
            'barcode' => fake()->unique()->ean13(),
            'size' => fake()->randomElement(['S', 'M', 'L', 'XL', '38', '40', '42']),
            'color' => fake()->safeColorName(),
            'presentation' => null,
            'cost_price' => null,
            'sale_price' => null,
            'stock' => fake()->numberBetween(1, 20),
            'min_stock' => 2,
            'is_active' => true,
        ];
    }
}
