<?php

namespace App\Models;

use App\Support\LandingCatalog;
use Illuminate\Database\Eloquent\Model;

class LandingImage extends Model
{
    public const SECTION_HERO = 'hero';

    public const SECTION_ABOUT = 'about';

    public const SECTION_GALLERY = 'gallery';

    public const UPLOAD_PREFIX = 'images/landing/uploads/';

    /**
     * Pilihan tata letak kartu galeri di landing page.
     *
     * @var array<string, string>
     */
    public const GALLERY_LAYOUTS = [
        '' => 'Standar (1 × 1)',
        'wide' => 'Lebar (2 kolom)',
        'tall' => 'Tinggi (2 baris)',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_slug',
        'section',
        'slot',
        'path',
        'alt',
        'title',
        'tag',
        'layout',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * Gambar bawaan untuk satu halaman produk.
     *
     * @return list<array<string, mixed>>
     */
    public static function defaultTemplate(): array
    {
        return [
            [
                'section' => self::SECTION_HERO,
                'slot' => 'main',
                'path' => 'images/landing/hero-geotextile.jpg',
                'alt' => null,
                'title' => null,
                'tag' => null,
                'layout' => '',
                'sort_order' => 0,
            ],
            [
                'section' => self::SECTION_ABOUT,
                'slot' => 'main',
                'path' => 'images/landing/gallery-site-02.jpg',
                'alt' => 'Gulungan Woven Geotextile dan lembaran yang telah digelar di lokasi proyek',
                'title' => null,
                'tag' => null,
                'layout' => '',
                'sort_order' => 1,
            ],
            [
                'section' => self::SECTION_ABOUT,
                'slot' => 'secondary',
                'path' => 'images/landing/gallery-site-04.jpg',
                'alt' => 'Detail sambungan tumpang tindih Woven Geotextile di lapangan',
                'title' => null,
                'tag' => null,
                'layout' => '',
                'sort_order' => 2,
            ],
            [
                'section' => self::SECTION_GALLERY,
                'slot' => null,
                'path' => 'images/landing/gallery-site-05.jpg',
                'alt' => 'Hamparan Woven Geotextile pada proyek jalan dilihat dari dekat',
                'title' => 'Hamparan Woven Geotextile pada badan jalan',
                'tag' => 'Stabilisasi jalan',
                'layout' => 'wide',
                'sort_order' => 1,
            ],
            [
                'section' => self::SECTION_GALLERY,
                'slot' => null,
                'path' => 'images/landing/gallery-site-08.jpg',
                'alt' => 'Woven Geotextile digelar di bawah area jembatan dengan crane di latar belakang',
                'title' => 'Pemasangan pada area oprit jembatan',
                'tag' => 'Jembatan & oprit',
                'layout' => 'tall',
                'sort_order' => 2,
            ],
            [
                'section' => self::SECTION_GALLERY,
                'slot' => null,
                'path' => 'images/landing/gallery-site-01.jpg',
                'alt' => 'Hamparan geotextile memanjang di lokasi proyek dengan excavator',
                'title' => 'Penggelaran lembaran pada area kerja',
                'tag' => 'Aplikasi lapangan',
                'layout' => 'tall',
                'sort_order' => 3,
            ],
            [
                'section' => self::SECTION_GALLERY,
                'slot' => null,
                'path' => 'images/landing/gallery-site-02.jpg',
                'alt' => 'Gulungan Woven Geotextile dan lembaran yang sudah digelar',
                'title' => 'Gulungan siap pasang & lembaran terhampar',
                'tag' => 'Produk roll',
                'layout' => '',
                'sort_order' => 4,
            ],
            [
                'section' => self::SECTION_GALLERY,
                'slot' => null,
                'path' => 'images/landing/gallery-site-03.jpg',
                'alt' => 'Woven Geotextile dipasang di sisi jalan beton',
                'title' => 'Pemasangan di tepi barrier beton',
                'tag' => 'Perkuatan jalan',
                'layout' => '',
                'sort_order' => 5,
            ],
            [
                'section' => self::SECTION_GALLERY,
                'slot' => null,
                'path' => 'images/landing/gallery-site-04.jpg',
                'alt' => 'Detail sambungan tumpang tindih Woven Geotextile',
                'title' => 'Detail overlap antar lembaran',
                'tag' => 'Detail pemasangan',
                'layout' => '',
                'sort_order' => 6,
            ],
            [
                'section' => self::SECTION_GALLERY,
                'slot' => null,
                'path' => 'images/landing/gallery-site-06.jpg',
                'alt' => 'Roll geotextile dan area hamparan di lokasi proyek',
                'title' => 'Persiapan pemasangan di lokasi proyek',
                'tag' => 'Logistik proyek',
                'layout' => '',
                'sort_order' => 7,
            ],
            [
                'section' => self::SECTION_GALLERY,
                'slot' => null,
                'path' => 'images/landing/gallery-site-07.jpg',
                'alt' => 'Hamparan geotextile memanjang dengan gulungan di dekatnya',
                'title' => 'Hamparan memanjang sepanjang area kerja',
                'tag' => 'Timbunan & reklamasi',
                'layout' => 'wide',
                'sort_order' => 8,
            ],
        ];
    }

    /**
     * Pastikan halaman produk memiliki baris gambar bawaan sendiri.
     */
    public static function seedDefaultsFor(string $slug): void
    {
        $exists = static::query()->where('product_slug', $slug)->exists();

        if ($exists) {
            return;
        }

        $product = LandingCatalog::find($slug);
        $label = $product['short_name'] ?? 'Produk';

        foreach (static::defaultTemplate() as $item) {
            static::query()->create(array_merge($item, [
                'product_slug' => $slug,
                'alt' => static::personalizeAlt($item['alt'], $label),
            ]));
        }
    }

    public static function personalizeAlt(?string $alt, string $label): ?string
    {
        if (! is_string($alt) || $alt === '') {
            return $alt;
        }

        $alt = str_ireplace('Woven Geotextile', '__PRODUK__', $alt);
        $alt = str_ireplace('geotextile', $label, $alt);

        return str_ireplace('__PRODUK__', $label, $alt);
    }

    /**
     * Ambil gambar pada slot tertentu untuk satu halaman produk, atau siapkan model baru dengan nilai bawaan.
     *
     * @param  array<string, mixed>  $fallback
     */
    public static function forSlot(string $slug, string $section, string $slot, array $fallback = []): self
    {
        return static::query()->firstOrNew(
            ['product_slug' => $slug, 'section' => $section, 'slot' => $slot],
            array_merge([
                'path' => '',
                'alt' => null,
                'title' => null,
                'tag' => null,
                'layout' => '',
                'sort_order' => 0,
            ], $fallback),
        );
    }

    public function layoutClass(): string
    {
        return match ($this->layout) {
            'wide' => 'gallery-item--wide',
            'tall' => 'gallery-item--tall',
            default => '',
        };
    }

    public function layoutLabel(): string
    {
        return self::GALLERY_LAYOUTS[$this->layout ?? ''] ?? self::GALLERY_LAYOUTS[''];
    }

    public function isManagedUpload(): bool
    {
        return str_starts_with((string) $this->path, self::UPLOAD_PREFIX);
    }

    public function filename(): string
    {
        return basename((string) $this->path);
    }
}
