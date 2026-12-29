<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landing_settings', function (Blueprint $table) {
            $table->string('product_slug', 100)->default('geotextile-woven')->after('id');
            $table->index('product_slug');
        });

        Schema::table('landing_images', function (Blueprint $table) {
            $table->string('product_slug', 100)->default('geotextile-woven')->after('id');
            $table->index('product_slug');
        });

        // Baris lama otomatis menjadi milik halaman Geotextile Woven.
        DB::table('landing_settings')->update(['product_slug' => 'geotextile-woven']);
        DB::table('landing_images')->update(['product_slug' => 'geotextile-woven']);

        $products = [
            'geotextile-non-woven' => 'Geotextile Non Woven',
            'geomembran' => 'Geomembran',
            'karung-putih' => 'Karung Putih',
            'gulungan-karung-jumbo-bag-tabular-rf-dan-non-rf' => 'Gulungan Karung Jumbo Bag Tabular',
            'karung-cream' => 'Karung Cream',
        ];

        $template = DB::table('landing_images')
            ->where('product_slug', 'geotextile-woven')
            ->orderBy('id')
            ->get();

        if ($template->isEmpty()) {
            return;
        }

        $now = now();
        $rows = [];

        foreach ($products as $slug => $label) {
            foreach ($template as $image) {
                $alt = $image->alt;

                if (is_string($alt) && $alt !== '') {
                    // Ganti penyebutan produk pada teks alternatif agar sesuai halaman masing-masing.
                    $alt = str_ireplace('Woven Geotextile', '__PRODUK__', $alt);
                    $alt = str_ireplace('geotextile', $label, $alt);
                    $alt = str_ireplace('__PRODUK__', $label, $alt);
                }

                $rows[] = [
                    'product_slug' => $slug,
                    'section' => $image->section,
                    'slot' => $image->slot,
                    'path' => $image->path,
                    'alt' => $alt,
                    'title' => $image->title,
                    'tag' => $image->tag,
                    'layout' => $image->layout,
                    'sort_order' => $image->sort_order,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 50) as $chunk) {
            DB::table('landing_images')->insert($chunk);
        }
    }

    public function down(): void
    {
        DB::table('landing_images')->where('product_slug', '!=', 'geotextile-woven')->delete();

        Schema::table('landing_images', function (Blueprint $table) {
            $table->dropIndex(['product_slug']);
            $table->dropColumn('product_slug');
        });

        Schema::table('landing_settings', function (Blueprint $table) {
            $table->dropIndex(['product_slug']);
            $table->dropColumn('product_slug');
        });
    }
};
