<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_number' => 'FAC-'.fake()->unique()->numerify('######'),
            'customer_id' => Customer::factory(),
            'user_id' => User::factory(),
            'sale_type' => 'cash',
            'status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal' => 250000,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'total' => 250000,
            'amount_paid' => 250000,
            'change_amount' => 0,
            'balance_due' => 0,
            'sold_at' => now(),
        ];
    }
}
