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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 100)->unique();
            $table->date('invoice_date');
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers')
                ->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_npwp', 64)->nullable();
            $table->text('customer_address')->nullable();
            $table->string('po_no', 100)->nullable();
            $table->string('pi_no', 100)->nullable();
            $table->string('delivery_note_no', 100)->nullable();
            $table->decimal('ppn_rate', 5, 2)->default(12);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('dpp_amount', 18, 2)->default(0);
            $table->decimal('ppn_amount', 18, 2)->default(0);
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->string('signer_name')->default('CHEN DAXI');
            $table->timestamps();

            $table->index('invoice_date');
            $table->index('customer_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
