<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
                ->default('monthly')
                ->after('installments_count')
                ->comment('biweekly (quincenal), monthly (mensual)');
            $table->decimal('installment_amount', 12, 2)
                ->nullable()
                ->after('billing_frequency');
            $table->date('next_due_date')
                ->nullable()
                ->after('installment_amount');
        });

        Schema::create('credit_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credit_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('installment_number');
            $table->date('due_date');
            $table->decimal('amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('balance', 12, 2);
            $table->string('status', 20)->default('pending')->comment('pending, partial, paid');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['due_date', 'status']);
            $table->index(['customer_id', 'status']);
            $table->index(['credit_account_id', 'installment_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('credit_installments');

        Schema::table('credit_accounts', function (Blueprint $table) {
            $table->dropColumn(['billing_frequency', 'installment_amount', 'next_due_date']);
        });
    }
};
