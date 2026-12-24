<?php

namespace Database\Factories;

use App\Models\CreditAccount;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CreditAccount>
 */
class CreditAccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'sale_id' => Sale::factory(),
            'user_id' => User::factory(),
            'type' => 'credit',
            'total_amount' => 500000,
            'paid_amount' => 200000,
            'balance' => 300000,
            'installments_count' => 2,
            'billing_frequency' => 'biweekly',
            'installment_amount' => 150000,
            'next_due_date' => now()->addDays(15)->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'status' => 'active',
        ];
    }
}
