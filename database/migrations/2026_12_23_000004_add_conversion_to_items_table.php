<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan satuan konversi opsional pada master barang.
     *
     * Contoh: 1 ROLL Geotextile 4m x 100m = 400 m2.
     */
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('secondary_unit', 50)->nullable()->after('unit');
            $table->decimal('conversion_factor', 15, 3)->nullable()->after('secondary_unit');
        });

        // Isi otomatis untuk barang lama yang namanya memuat ukuran, mis. "4m x 100m".
        DB::table('items')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->chunkById(100, function ($items): void {
                foreach ($items as $item) {
                    if (strtoupper(trim((string) $item->unit)) !== 'ROLL') {
                        continue;
                    }

                    if (preg_match('/(\d+(?:[.,]\d+)?)\s*m\s*x\s*(\d+(?:[.,]\d+)?)\s*m/i', (string) $item->name, $matches) !== 1) {
                        continue;
                    }

                    $width = (float) str_replace(',', '.', $matches[1]);
                    $length = (float) str_replace(',', '.', $matches[2]);
                    $factor = round($width * $length, 3);

                    if ($factor <= 0) {
                        continue;
                    }

                    DB::table('items')->where('id', $item->id)->update([
                        'secondary_unit' => 'm2',
                        'conversion_factor' => $factor,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['secondary_unit', 'conversion_factor']);
        });
    }
};
