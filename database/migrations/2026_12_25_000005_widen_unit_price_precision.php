<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Simpan presisi harga satuan lebih tinggi agar pembulatan tampilan
     * tidak mengubah hasil perhitungan jumlah/subtotal/total.
     */
    public function up(): void
    {
        foreach (['purchase_order_items', 'proforma_invoice_items', 'invoice_items'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('unit_price', 18, 6)->change();
            });
        }
    }

    public function down(): void
    {
        foreach (['purchase_order_items', 'proforma_invoice_items', 'invoice_items'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('unit_price', 18, 2)->change();
            });
        }
    }
};
