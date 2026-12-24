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
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_on_promotion')->default(false)->after('wholesale_price');
            $table->decimal('discount_percentage', 5, 2)->default(0)->after('is_on_promotion');
            $table->decimal('promotional_price', 12, 2)->nullable()->after('discount_percentage');
            $table->date('promo_starts_at')->nullable()->after('promotional_price');
            $table->date('promo_ends_at')->nullable()->after('promo_starts_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'is_on_promotion',
                'discount_percentage',
                'promotional_price',
                'promo_starts_at',
                'promo_ends_at',
            ]);
        });
    }
};
