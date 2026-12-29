<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proforma_invoice_id')
                ->constrained('proforma_invoices')
                ->cascadeOnDelete();
            $table->foreignId('invoice_id')
                ->nullable()
                ->constrained('invoices')
                ->nullOnDelete();
            $table->string('type', 20);
            $table->string('tax_invoice_no', 100)->nullable()->unique();
            $table->date('tax_invoice_date');
            $table->string('customer_npwp', 64)->nullable();
            $table->decimal('dpp_amount', 18, 2)->default(0);
            $table->decimal('ppn_amount', 18, 2)->default(0);
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->string('status', 20)->default('issued');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['proforma_invoice_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_invoices');
    }
};
