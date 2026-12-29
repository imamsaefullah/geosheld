<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_images', function (Blueprint $table) {
            $table->id();
            $table->string('section', 20);
            $table->string('slot', 20)->nullable();
            $table->string('path');
            $table->string('alt')->nullable();
            $table->string('title')->nullable();
            $table->string('tag', 100)->nullable();
            $table->string('layout', 20)->default('');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['section', 'slot']);
            $table->index(['section', 'sort_order']);
        });

        $now = now();

        DB::table('landing_images')->insert([
            [
                'section' => 'hero',
                'slot' => 'main',
                'path' => 'images/landing/hero-geotextile.jpg',
                'alt' => null,
                'title' => null,
                'tag' => null,
                'layout' => '',
                'sort_order' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'section' => 'about',
                'slot' => 'main',
                'path' => 'images/landing/gallery-site-02.jpg',
                'alt' => 'Gulungan Woven Geotextile dan lembaran yang telah digelar di lokasi proyek',
                'title' => null,
                'tag' => null,
                'layout' => '',
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'section' => 'about',
                'slot' => 'secondary',
                'path' => 'images/landing/gallery-site-04.jpg',
                'alt' => 'Detail sambungan tumpang tindih Woven Geotextile di lapangan',
                'title' => null,
                'tag' => null,
                'layout' => '',
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $gallery = [
            [
                'src' => 'images/landing/gallery-site-05.jpg',
                'alt' => 'Hamparan Woven Geotextile pada proyek jalan dilihat dari dekat',
                'title' => 'Hamparan Woven Geotextile pada badan jalan',
                'tag' => 'Stabilisasi jalan',
                'layout' => 'wide',
            ],
            [
                'src' => 'images/landing/gallery-site-08.jpg',
                'alt' => 'Woven Geotextile digelar di bawah area jembatan dengan crane di latar belakang',
                'title' => 'Pemasangan pada area oprit jembatan',
                'tag' => 'Jembatan & oprit',
                'layout' => 'tall',
            ],
            [
                'src' => 'images/landing/gallery-site-01.jpg',
                'alt' => 'Hamparan geotextile memanjang di lokasi proyek dengan excavator',
                'title' => 'Penggelaran lembaran pada area kerja',
                'tag' => 'Aplikasi lapangan',
                'layout' => 'tall',
            ],
            [
                'src' => 'images/landing/gallery-site-02.jpg',
                'alt' => 'Gulungan Woven Geotextile dan lembaran yang sudah digelar',
                'title' => 'Gulungan siap pasang & lembaran terhampar',
                'tag' => 'Produk roll',
                'layout' => '',
            ],
            [
                'src' => 'images/landing/gallery-site-03.jpg',
                'alt' => 'Woven Geotextile dipasang di sisi jalan beton',
                'title' => 'Pemasangan di tepi barrier beton',
                'tag' => 'Perkuatan jalan',
                'layout' => '',
            ],
            [
                'src' => 'images/landing/gallery-site-04.jpg',
                'alt' => 'Detail sambungan tumpang tindih Woven Geotextile',
                'title' => 'Detail overlap antar lembaran',
                'tag' => 'Detail pemasangan',
                'layout' => '',
            ],
            [
                'src' => 'images/landing/gallery-site-06.jpg',
                'alt' => 'Roll geotextile dan area hamparan di lokasi proyek',
                'title' => 'Persiapan pemasangan di lokasi proyek',
                'tag' => 'Logistik proyek',
                'layout' => '',
            ],
            [
                'src' => 'images/landing/gallery-site-07.jpg',
                'alt' => 'Hamparan geotextile memanjang dengan gulungan di dekatnya',
                'title' => 'Hamparan memanjang sepanjang area kerja',
                'tag' => 'Timbunan & reklamasi',
                'layout' => 'wide',
            ],
        ];

        foreach ($gallery as $index => $item) {
            DB::table('landing_images')->insert([
                'section' => 'gallery',
                'slot' => null,
                'path' => $item['src'],
                'alt' => $item['alt'],
                'title' => $item['title'],
                'tag' => $item['tag'],
                'layout' => $item['layout'],
                'sort_order' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_images');
    }
};
