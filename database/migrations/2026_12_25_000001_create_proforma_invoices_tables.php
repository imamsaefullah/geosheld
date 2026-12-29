<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proforma_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('pi_no', 100)->unique();
            $table->date('pi_date');
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers')
                ->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_npwp', 64)->nullable();
            $table->text('customer_address')->nullable();
            $table->string('po_no', 100)->nullable();
            $table->decimal('ppn_rate', 5, 2)->default(12);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('dpp_amount', 18, 2)->default(0);
            $table->decimal('ppn_amount', 18, 2)->default(0);
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->decimal('dp_percent', 5, 2)->default(0);
            $table->decimal('dp_amount', 18, 2)->default(0);
            $table->decimal('settlement_amount', 18, 2)->default(0);
            $table->string('tax_invoice_mode', 20)->default('split');
            $table->string('signer_name')->default('CHEN DAXI');
            $table->string('bank_code', 20)->default('bca');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('pi_date');
            $table->index('customer_name');
        });

        Schema::create('proforma_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proforma_invoice_id')
                ->constrained('proforma_invoices')
                ->cascadeOnDelete();
            $table->string('description');
            $table->decimal('quantity', 15, 3);
            $table->string('unit', 50);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('line_total', 18, 2);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['proforma_invoice_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proforma_invoice_items');
        Schema::dropIfExists('proforma_invoices');
    }
};
