<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('entry_no', 100)->unique();
            $table->date('entry_date');
            $table->string('type', 10);
            $table->string('category', 100)->nullable();
            $table->string('description');
            $table->decimal('amount', 18, 2);
            $table->string('method', 30)->default('tunai');
            $table->string('bank_code', 30)->nullable();
            $table->string('reference_no', 150)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['entry_date', 'id']);
            $table->index('type');
            $table->index('method');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_entries');
    }
};
