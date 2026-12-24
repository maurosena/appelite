<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->index(['user_id', 'sold_at'], 'sales_user_id_sold_at_index');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->index(['user_id', 'paid_at'], 'payments_user_id_paid_at_index');
            $table->index(['credit_account_id', 'paid_at'], 'payments_credit_account_paid_at_index');
        });

        Schema::table('credit_accounts', function (Blueprint $table): void {
            $table->index(['status', 'balance', 'next_due_date'], 'credit_accounts_status_balance_next_due_index');
        });

        Schema::table('credit_installments', function (Blueprint $table): void {
            $table->index(['balance', 'due_date'], 'credit_installments_balance_due_date_index');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->index(['is_active', 'stock'], 'products_is_active_stock_index');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->dropIndex('sales_user_id_sold_at_index');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex('payments_user_id_paid_at_index');
            $table->dropIndex('payments_credit_account_paid_at_index');
        });

        Schema::table('credit_accounts', function (Blueprint $table): void {
            $table->dropIndex('credit_accounts_status_balance_next_due_index');
        });

        Schema::table('credit_installments', function (Blueprint $table): void {
            $table->dropIndex('credit_installments_balance_due_date_index');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('products_is_active_stock_index');
        });
    }
};
