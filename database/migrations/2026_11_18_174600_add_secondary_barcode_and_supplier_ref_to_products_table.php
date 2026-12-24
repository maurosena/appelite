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
            $table->string('secondary_barcode', 100)->nullable()->unique()->after('barcode')
                ->comment('Segundo código de barras (ej: FNSKU X00..., etiqueta de importación o serial)');
            $table->string('supplier_reference', 100)->nullable()->index()->after('secondary_barcode')
                ->comment('Referencia de proveedor o modelo (ej: A110690CATM100, OO9462, CU5552-907, GM1102761N000)');
            $table->string('size', 40)->nullable()->after('supplier_reference')
                ->comment('Talla o medida en etiqueta (ej: L, S/M, 28 mm)');
            $table->string('color', 60)->nullable()->after('size')
                ->comment('Color o variante en etiqueta (ej: 100, NE, Prizm Sapphire)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'secondary_barcode',
                'supplier_reference',
                'size',
                'color',
            ]);
        });
    }
};
