<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->string('payment_no', 100)->unique();
            $table->date('payment_date');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('customer_name');
            $table->string('bank_code', 30)->nullable();
            $table->string('method', 30)->default('transfer');
            $table->string('reference_no', 150)->nullable();
            $table->decimal('amount', 18, 2);
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('payment_date');
            $table->index('bank_code');
        });

        Schema::create('payment_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->foreignId('proforma_invoice_id')->nullable()->constrained('proforma_invoices')->nullOnDelete();
            $table->decimal('amount', 18, 2);
            $table->timestamps();
        });

        // Migrasikan invoice lama yang sudah berstatus Lunas menjadi satu pembayaran + alokasi.
        $paidInvoices = DB::table('invoices')
            ->where('payment_status', 'paid')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('payment_allocations')
                    ->whereColumn('payment_allocations.invoice_id', 'invoices.id');
            })
            ->orderBy('id')
            ->get();

        foreach ($paidInvoices as $invoice) {
            $now = now();
            $paymentId = DB::table('payments')->insertGetId([
                'payment_no' => 'LEGACY-INV-'.$invoice->id,
                'payment_date' => $invoice->paid_at ?: $invoice->invoice_date,
                'customer_id' => $invoice->customer_id,
                'customer_name' => $invoice->customer_name,
                'bank_code' => $invoice->bank_code,
                'method' => 'transfer',
                'reference_no' => $invoice->invoice_no,
                'amount' => $invoice->total_amount,
                'note' => 'Migrasi status Lunas invoice lama '.$invoice->invoice_no,
                'created_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('payment_allocations')->insert([
                'payment_id' => $paymentId,
                'invoice_id' => $invoice->id,
                'proforma_invoice_id' => null,
                'amount' => $invoice->total_amount,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payments');
    }
};
