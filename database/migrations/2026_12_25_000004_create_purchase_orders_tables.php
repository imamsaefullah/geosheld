<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_no', 100)->unique();
            $table->date('po_date');
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers')
                ->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_npwp', 64)->nullable();
            $table->text('customer_address')->nullable();
            $table->decimal('ppn_rate', 5, 2)->default(12);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('dpp_amount', 18, 2)->default(0);
            $table->decimal('ppn_amount', 18, 2)->default(0);
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->string('signer_name')->default('CHEN DAXI');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('po_date');
            $table->index('customer_name');
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')
                ->constrained('purchase_orders')
                ->cascadeOnDelete();
            $table->string('description');
            $table->decimal('quantity', 15, 3);
            $table->string('unit', 50);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('line_total', 18, 2);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['purchase_order_id', 'sort_order']);
        });

        Schema::table('proforma_invoices', function (Blueprint $table) {
            $table->foreignId('purchase_order_id')
                ->nullable()
                ->after('customer_id')
                ->constrained('purchase_orders')
                ->nullOnDelete();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('purchase_order_id')
                ->nullable()
                ->after('customer_id')
                ->constrained('purchase_orders')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('purchase_order_id');
        });

        Schema::table('proforma_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('purchase_order_id');
        });

        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
    }
};
