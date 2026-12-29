<?php

use App\Support\LandingCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('setiap produk memiliki halaman landing dengan konten dan temanya sendiri', function () {
    foreach (LandingCatalog::all() as $slug => $product) {
        $url = $slug === LandingCatalog::DEFAULT_SLUG
            ? route('home')
            : route('landing.product', ['slug' => $slug]);

        $this->get($url)
            ->assertOk()
            ->assertSee('class="theme-'.$product['theme'].'"', false)
            ->assertSee('data-theme="'.$product['theme'].'"', false)
            ->assertSee($product['meta_title'])
            ->assertSee($product['hero_badge'])
            ->assertSee($product['hero_highlight'])
            ->assertSee($product['about_title'])
            ->assertSee($product['specs_title'])
            ->assertSee($product['applications_title'])
            ->assertSee($product['features_title'])
            ->assertSee($product['faq_title'])
            ->assertSee($product['contact_title'])
            ->assertSee($product['footer_tagline'])
            ->assertSee('<option value="'.$product['label'].'" selected>', false)
            ->assertSee('name="product_slug" value="'.$slug.'"', false);
    }
});

test('halaman produk menampilkan tautan menu produk dan konteks formulir yang sesuai', function () {
    $response = $this->get(route('landing.product', ['slug' => 'geotextile-non-woven']));

    $response->assertOk()
        ->assertSee('Geotextile Non Woven Profesional — Geosheld')
        ->assertSee('Geotextile Non Woven untuk filtrasi dan perlindungan yang')
        ->assertSee('Lapisan filtrasi yang fleksibel untuk menjaga aliran air dan stabilitas tanah')
        ->assertSee('action="'.route('contact.send').'"', false)
        ->assertSee('aria-current="page"', false);

    foreach (LandingCatalog::all() as $slug => $product) {
        $url = $slug === LandingCatalog::DEFAULT_SLUG
            ? route('home')
            : route('landing.product', ['slug' => $slug]);

        $response->assertSee('href="'.$url.'" data-product-option="'.$product['label'].'"', false);
    }
});

test('slug produk yang tidak dikenal menghasilkan 404', function () {
    $this->get('/produk/produk-tidak-ada')->assertNotFound();
});

test('form kontak halaman produk mengarah kembali ke halaman produk tersebut', function () {
    $this->followingRedirects()
        ->from(route('landing.product', ['slug' => 'geomembran']))
        ->post(route('contact.send'), [
            'product_slug' => 'geomembran',
            'product' => 'Geomembran HDPE 1,5 mm',
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'company' => 'PT Contoh Lingkungan',
            'message' => 'Kebutuhan kolam penampungan 2.000 m2 di Bekasi.',
        ])
        ->assertOk()
        ->assertSee('Terima kasih! Permintaan penawaran Geomembran Anda telah kami terima.');
});

test('form kontak menolak slug produk yang tidak valid', function () {
    $this->from(route('landing.product', ['slug' => 'geomembran']))
        ->post(route('contact.send'), [
            'product_slug' => 'slug-tidak-valid',
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'message' => 'Kebutuhan produk.',
        ])
        ->assertSessionHasErrors('product_slug');
});

test('halaman utama tetap memakai Geotextile Woven sebagai produk default', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('class="theme-woven"', false)
        ->assertSee('data-theme="woven"', false)
        ->assertSee('Woven Geotextile Profesional — Geosheld')
        ->assertSee('<option value="Geotextile Woven" selected>', false)
        ->assertSee('name="product_slug" value="geotextile-woven"', false);
});
