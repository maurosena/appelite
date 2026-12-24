<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'document_type' => fake()->randomElement(['CC', 'NIT', 'CE']),
            'document_number' => fake()->unique()->numerify('10########'),
            'name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'birth_date' => fake()->dateTimeBetween('-50 years', '-18 years')->format('Y-m-d'),
            'email' => fake()->unique()->safeEmail(),
            'address' => fake()->address(),
            'personal_reference_name' => fake()->name(),
            'personal_reference_phone' => fake()->phoneNumber(),
            'credit_limit' => fake()->randomElement([0, 300000, 500000, 1000000]),
            'current_balance' => 0,
            'is_active' => true,
            'notes' => null,
        ];
    }
}
