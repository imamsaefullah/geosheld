<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proforma_invoices', function (Blueprint $table) {
            $table->foreignId('parent_pi_id')
                ->nullable()
                ->after('id')
                ->constrained('proforma_invoices')
                ->cascadeOnDelete();
            $table->string('document_type', 20)->default('regular')->after('parent_pi_id');
            $table->unique('parent_pi_id');
        });
    }

    public function down(): void
    {
        Schema::table('proforma_invoices', function (Blueprint $table) {
            $table->dropUnique(['parent_pi_id']);
            $table->dropConstrainedForeignId('parent_pi_id');
            $table->dropColumn('document_type');
        });
    }
};
