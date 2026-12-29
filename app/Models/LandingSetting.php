<?php

namespace App\Models;

use App\Support\LandingCatalog;
use Illuminate\Database\Eloquent\Model;

class LandingSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_slug',
        'meta_title',
        'meta_description',
        'topbar_tagline',
        'hero_badge',
        'hero_title',
        'hero_highlight',
        'hero_lead',
        'hero_cta_label',
        'contact_email',
        'contact_phone',
        'contact_address',
        'contact_hours',
        'footer_description',
    ];

    /**
     * Kontak bawaan bila pengaturan belum pernah disimpan.
     *
     * @var array<string, string>
     */
    private const CONTACT_DEFAULTS = [
        'contact_email' => 'sales@geosheld.co.id',
        'contact_phone' => '+62 21 5550 1234',
        'contact_address' => 'Kawasan Industri Jababeka, Cikarang, Bekasi',
        'contact_hours' => 'Senin–Jumat, 08.00–17.00 WIB',
    ];

    /**
     * Konten bawaan landing page per produk bila pengaturan belum pernah disimpan.
     *
     * @return array<string, string>
     */
    public static function defaults(string $slug = LandingCatalog::DEFAULT_SLUG): array
    {
        $product = LandingCatalog::find($slug) ?? LandingCatalog::find(LandingCatalog::DEFAULT_SLUG);

        $defaults = [
            'meta_title' => $product['meta_title'],
            'meta_description' => $product['meta_description'],
            'topbar_tagline' => $product['topbar_tagline'],
            'hero_badge' => $product['hero_badge'],
            'hero_title' => $product['hero_title'],
            'hero_highlight' => $product['hero_highlight'],
            'hero_lead' => $product['hero_lead'],
            'hero_cta_label' => $product['hero_cta_label'],
            'footer_description' => $product['footer_description'],
        ];

        $contact = self::CONTACT_DEFAULTS;

        // Produk selain Woven mewarisi kontak halaman Woven yang tersimpan agar konsisten,
        // lalu tetap dapat diubah sendiri per halaman produk.
        if ($slug !== LandingCatalog::DEFAULT_SLUG) {
            $woven = static::query()->where('product_slug', LandingCatalog::DEFAULT_SLUG)->first();

            if ($woven) {
                foreach (array_keys($contact) as $field) {
                    $value = $woven->getAttribute($field);

                    if (is_string($value) && $value !== '') {
                        $contact[$field] = $value;
                    }
                }
            }
        }

        return array_merge($defaults, $contact);
    }

    /**
     * Pengaturan aktif untuk produk tertentu; mengembalikan nilai bawaan bila belum tersimpan.
     */
    public static function forProduct(string $slug = LandingCatalog::DEFAULT_SLUG): self
    {
        return static::query()->firstOrNew(
            ['product_slug' => $slug],
            static::defaults($slug),
        );
    }

    /**
     * Alias kompatibilitas untuk pengaturan halaman produk default (Geotextile Woven).
     */
    public static function current(string $slug = LandingCatalog::DEFAULT_SLUG): self
    {
        return static::forProduct($slug);
    }

    /**
     * Daftar produk untuk dropdown menu dan formulir kontak landing page.
     *
     * @return list<string>
     */
    public static function products(): array
    {
        return LandingCatalog::productNames();
    }

    public static function defaultProduct(): string
    {
        return static::products()[0];
    }

    public function phoneHref(): string
    {
        $number = preg_replace('/[^0-9+]/', '', (string) $this->contact_phone) ?? '';

        return 'tel:'.$number;
    }
}
