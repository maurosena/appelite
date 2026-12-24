<?php

namespace Database\Factories;

use App\Models\CreditAccount;
use App\Models\CreditInstallment;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CreditInstallment>
 */
class CreditInstallmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'credit_account_id' => CreditAccount::factory(),
            'customer_id' => Customer::factory(),
            'installment_number' => 1,
            'due_date' => now()->addDays(15)->toDateString(),
            'amount' => 150000,
            'paid_amount' => 0,
            'balance' => 150000,
            'status' => 'pending',
        ];
    }
}
