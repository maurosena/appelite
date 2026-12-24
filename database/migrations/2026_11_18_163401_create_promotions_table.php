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
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Ej: Black Friday, Temporada Diciembre, Promo Diesel');
            $table->string('code')->nullable()->unique()->comment('Código promocional opcional');
            $table->text('description')->nullable();
            $table->string('discount_type', 20)->default('percentage')->comment('percentage, fixed');
            $table->decimal('discount_value', 12, 2)->default(0)->comment('Porcentaje (ej: 15.00) o valor fijo');
            $table->string('applies_to', 20)->default('all')->comment('all, category, brand, product');
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'starts_at', 'ends_at']);
            $table->index('applies_to');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
