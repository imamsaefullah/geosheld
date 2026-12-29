<?php

namespace App\Support;

class LandingCatalog
{
    public const DEFAULT_SLUG = 'geotextile-woven';

    /**
     * Konten halaman produk landing page, diurutkan sesuai menu produk.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        $files = [
            self::DEFAULT_SLUG => 'woven',
            'geotextile-non-woven' => 'non-woven',
            'geomembran' => 'geomembran',
            'karung-putih' => 'karung-putih',
            'gulungan-karung-jumbo-bag-tabular-rf-dan-non-rf' => 'jumbo-bag',
            'karung-cream' => 'karung-cream',
        ];

        $base = self::base();
        $icons = self::icons();
        $products = [];

        foreach ($files as $slug => $file) {
            /** @var array<string, mixed> $content */
            $content = require __DIR__.'/LandingProducts/'.$file.'.php';
            $product = array_merge($base, $content);

            foreach (['capabilities', 'features'] as $section) {
                foreach ($product[$section] as $index => $item) {
                    $product[$section][$index]['icon'] = $icons[$item['icon']] ?? '';
                }
            }

            $products[$slug] = $product;
        }

        return $products;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $slug): ?array
    {
        return self::all()[$slug] ?? null;
    }

    /**
     * @return list<string>
     */
    public static function productNames(): array
    {
        return array_values(array_map(
            static fn (array $product): string => $product['label'],
            self::all(),
        ));
    }

    /**
     * Menu tab produk untuk halaman admin landing page.
     *
     * @return list<array{label: string, slug: string, url: string, active: bool}>
     */
    public static function adminMenu(string $slug, string $mode = 'settings'): array
    {
        $routeName = $mode === 'images' ? 'landing-images.index' : 'landing-settings.edit';

        return array_map(
            static fn (array $item): array => [
                'label' => $item['label'],
                'slug' => $item['slug'],
                'url' => self::adminUrl($routeName, $item['slug']),
                'active' => $item['slug'] === $slug,
            ],
            array_values(self::all()),
        );
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function adminUrl(string $routeName, string $slug, array $parameters = []): string
    {
        if ($slug !== self::DEFAULT_SLUG) {
            $parameters['produk'] = $slug;
        }

        return route($routeName, $parameters);
    }

    /**
     * Bagian yang sama untuk seluruh halaman produk.
     *
     * @return array<string, mixed>
     */
    private static function base(): array
    {
        return [
            'hero_cta_label' => 'Minta Penawaran',
            'about_link' => 'Konsultasikan kebutuhan proyek Anda',
            'specs_eyebrow' => 'Spesifikasi Teknis',
            'specs_cta' => 'Minta Data Teknis & Penawaran',
            'specs_card_eyebrow' => 'Spesifikasi Umum',
            'specs_disclaimer' => 'Spesifikasi di atas merupakan gambaran umum dan dapat disesuaikan. Data teknis final mengikuti spesifikasi pesanan yang disepakati.',
            'applications_eyebrow' => 'Aplikasi Lapangan',
            'application_cta_title' => 'Belum yakin spesifikasi mana yang cocok?',
            'application_cta_description' => 'Ceritakan kondisi proyek Anda, tim kami akan membantu memberikan rekomendasi spesifikasi yang sesuai.',
            'application_cta_label' => 'Konsultasi Teknis',
            'process_eyebrow' => 'Cara Kami Bekerja',
            'process_title' => 'Proses pengadaan yang jelas dari kebutuhan hingga pengiriman',
            'process_lead' => 'Kami mendampingi Anda sejak tahap konsultasi teknis hingga material tiba di lokasi proyek.',
            'steps' => [
                [
                    'number' => '01',
                    'title' => 'Konsultasi Kebutuhan Teknis',
                    'description' => 'Sampaikan jenis pekerjaan, kondisi lapangan, luas area, dan metode pemasangan yang direncanakan.',
                ],
                [
                    'number' => '02',
                    'title' => 'Rekomendasi Spesifikasi & Penawaran',
                    'description' => 'Tim kami membantu memilih spesifikasi dan ukuran yang sesuai, lalu menyiapkan penawaran harga.',
                ],
                [
                    'number' => '03',
                    'title' => 'Produksi & Kontrol Kualitas',
                    'description' => 'Pesanan diproduksi sesuai spesifikasi dengan pemeriksaan dimensi, bahan, dan mutu produk.',
                ],
                [
                    'number' => '04',
                    'title' => 'Pengiriman & Dukungan Proyek',
                    'description' => 'Material dikemas dengan aman dan dikirim sesuai jadwal proyek, disertai dukungan teknis pemasangan.',
                ],
            ],
            'gallery_eyebrow' => 'Galeri Lapangan',
            'faq_eyebrow' => 'Pertanyaan Umum',
            'faq_lead' => 'Tidak menemukan jawaban yang Anda cari? Tim kami siap membantu menjawab pertanyaan teknis maupun komersial terkait kebutuhan proyek Anda.',
            'contact_eyebrow' => 'Hubungi Kami',
            'contact_form_title' => 'Formulir Permintaan Penawaran',
            'contact_form_description' => 'Isi data berikut, tim kami akan segera menghubungi Anda.',
            'footer_heading' => 'Produk & Layanan',
        ];
    }

    /**
     * Ikon SVG inline untuk kartu keunggulan dan kapabilitas.
     *
     * @return array<string, string>
     */
    private static function icons(): array
    {
        return [
            'shield_check' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z" /><path d="m9 12 2 2 4-4" />',
            'weave_grid' => '<path d="M3 7h18M3 12h18M3 17h18M8 4v16M16 4v16" />',
            'measure' => '<path d="M4 16 16 4l4 4L8 20l-4-4ZM14 6l4 4" />',
            'truck' => '<path d="M3 7h11v10H3zM14 10h4l3 3v4h-7z" /><circle cx="7" cy="18" r="2" /><circle cx="17" cy="18" r="2" />',
            'sun' => '<circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41 1.41" />',
            'drop' => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11Z" /><path d="M9 14a3 3 0 0 0 3 3" />',
            'roll' => '<path d="M4 16 16 4l4 4L8 20l-4-4ZM14 6l4 4M6 18l2-2" />',
            'panels' => '<path d="M3 7h18v10H3z" /><path d="M7 7v10M12 7v10M17 7v10" />',
            'layers' => '<path d="m12 3 9 5-9 5-9-5 9-5Z" /><path d="m3 12 9 5 9-5" /><path d="m3 17 9 5 9-5" />',
            'box' => '<path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" /><path d="m3 8 9 5 9-5M12 13v8" />',
            'print' => '<path d="M6 9V3h12v6" /><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" /><path d="M6 14h12v7H6z" />',
            'quality' => '<circle cx="12" cy="8" r="5" /><path d="m8.5 12.5-1.5 8 5-3 5 3-1.5-8" />',
        ];
    }
}
