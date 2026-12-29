<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('proforma_invoice_id')
                ->nullable()
                ->after('id')
                ->constrained('proforma_invoices')
                ->nullOnDelete();
            $table->string('invoice_type', 20)->default('full')->after('invoice_no');
            $table->decimal('term_percent', 5, 2)->nullable()->after('invoice_type');
            $table->string('payment_status', 20)->default('unpaid')->after('bank_code');
            $table->date('paid_at')->nullable()->after('payment_status');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('proforma_invoice_id');
            $table->dropColumn(['invoice_type', 'term_percent', 'payment_status', 'paid_at']);
        });
    }
};
