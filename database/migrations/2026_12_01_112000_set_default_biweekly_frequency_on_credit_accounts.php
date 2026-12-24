<?php

use App\Models\CreditAccount;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('credit_accounts', function (Blueprint $table) {
            $table->string('billing_frequency', 20)
                ->default('biweekly')
                ->comment('biweekly (quincenal), monthly (mensual)')
                ->change();
        });

        // Actualizar cuentas migradas previamente con el valor por defecto anterior ('monthly')
        // a frecuencia quincenal ('biweekly' = cada 15 días) y regenerar sus cuotas pendientes.
        DB::table('credit_accounts')
            ->where('billing_frequency', 'monthly')
            ->update(['billing_frequency' => 'biweekly']);

        $activeAccounts = CreditAccount::where('balance', '>', 0)->get();

        foreach ($activeAccounts as $account) {
            $hasPaidInstallments = $account->installments()
                ->where('paid_amount', '>', 0)
                ->exists();

            if ($hasPaidInstallments) {
                continue;
            }

            $firstDueDate = $account->next_due_date?->toDateString()
                ?? $account->due_date?->toDateString()
                ?? now()->addDays(15)->toDateString();

            $account->generateInstallmentSchedule($firstDueDate);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('credit_accounts', function (Blueprint $table) {
            $table->string('billing_frequency', 20)
                ->default('monthly')
                ->comment('biweekly (quincenal), monthly (mensual)')
                ->change();
        });
    }
};
