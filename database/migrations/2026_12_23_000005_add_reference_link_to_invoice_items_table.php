<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tautkan baris invoice ke mutasi stok keluar (referensi surat jalan)
     * beserta snapshot kuantitas dan konversi satuannya.
     */
    public function up(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->unsignedBigInteger('stock_movement_id')->nullable()->after('invoice_id');
            $table->decimal('base_quantity', 15, 3)->nullable()->after('quantity');
            $table->string('base_unit', 50)->nullable()->after('base_quantity');
            $table->string('conversion_unit', 50)->nullable()->after('base_unit');
            $table->decimal('conversion_factor', 15, 3)->nullable()->after('conversion_unit');

            $table->unique('stock_movement_id');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropUnique(['stock_movement_id']);
            $table->dropColumn([
                'stock_movement_id',
                'base_quantity',
                'base_unit',
                'conversion_unit',
                'conversion_factor',
            ]);
        });
    }
};
