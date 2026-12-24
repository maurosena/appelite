<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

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
        $name = fake()->words(3, true);
        $cost = fake()->numberBetween(30000, 250000);

        return [
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'supplier_id' => Supplier::factory(),
            'name' => ucfirst($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1000, 99999),
            'sku' => strtoupper(fake()->unique()->bothify('PRD-####-??')),
            'barcode' => fake()->unique()->ean13(),
            'description' => fake()->sentence(),
            'cost_price' => $cost,
            'sale_price' => round($cost * 1.45, -2),
            'wholesale_price' => round($cost * 1.25, -2),
            'tax_rate' => 19.00,
            'stock' => fake()->numberBetween(5, 50),
            'min_stock' => 5,
            'has_variants' => false,
            'track_inventory' => true,
            'is_active' => true,
        ];
    }
}
