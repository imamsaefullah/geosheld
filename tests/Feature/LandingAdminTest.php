<?php

use App\Models\LandingImage;
use App\Models\LandingSetting;
use App\Models\User;
use App\Support\LandingCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('daftar kelola landing page hanya dapat diakses superadmin', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create();

    $this->get(route('landing-admin.index'))->assertRedirect(route('login'));

    $this->actingAs($admin)
        ->get(route('landing-admin.index'))
        ->assertForbidden();

    $this->actingAs($superadmin)
        ->get(route('landing-admin.index'))
        ->assertOk();
});

test('daftar kelola landing page menampilkan kartu untuk setiap produk', function () {
    $response = $this->actingAs(User::factory()->superadmin()->create())
        ->get(route('landing-admin.index'));

    $response->assertOk()
        ->assertSee('Kelola Landing Page')
        ->assertSee(count(LandingCatalog::all()).' halaman produk');

    foreach (LandingCatalog::all() as $slug => $product) {
        $imagesUrl = LandingCatalog::adminUrl('landing-images.index', $slug);
        $settingsUrl = LandingCatalog::adminUrl('landing-settings.edit', $slug);
        $publicUrl = $slug === LandingCatalog::DEFAULT_SLUG
            ? route('home')
            : route('landing.product', ['slug' => $slug]);

        $response->assertSee($product['label'])
            ->assertSee('href="'.e($imagesUrl).'"', false)
            ->assertSee('href="'.e($settingsUrl).'"', false)
            ->assertSee('href="'.e($publicUrl).'"', false);
    }
});

test('kartu landing page menampilkan gambar hero dan jumlah galeri per produk', function () {
    LandingImage::query()
        ->where('product_slug', 'geomembran')
        ->where('section', LandingImage::SECTION_HERO)
        ->update(['path' => 'images/landing/hero-geomembran.jpg']);

    $this->actingAs(User::factory()->superadmin()->create())
        ->get(route('landing-admin.index'))
        ->assertOk()
        ->assertSee('images/landing/hero-geomembran.jpg')
        ->assertSee('8 gambar galeri')
        ->assertSee('Teks bawaan');
});

test('tautan kelola gambar dan teks dari daftar landing page mengarah ke produk yang dipilih', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->get(LandingCatalog::adminUrl('landing-images.index', 'karung-cream'))
        ->assertOk()
        ->assertSee('Karung Cream')
        ->assertSee('aria-current="page"', false);

    $this->get(LandingCatalog::adminUrl('landing-settings.edit', 'karung-cream'))
        ->assertOk()
        ->assertSee('Karung Cream')
        ->assertSee('aria-current="page"', false);

    expect(LandingCatalog::adminUrl('landing-images.index', LandingCatalog::DEFAULT_SLUG))
        ->toBe(route('landing-images.index'))
        ->and(LandingCatalog::adminUrl('landing-images.index', 'geomembran'))
        ->toBe(route('landing-images.index', ['produk' => 'geomembran']));
});

test('kartu menandai halaman produk yang teksnya sudah diatur', function () {
    LandingSetting::query()->create(array_merge(LandingSetting::defaults('karung-putih'), [
        'product_slug' => 'karung-putih',
    ]));

    $this->actingAs(User::factory()->superadmin()->create())
        ->get(route('landing-admin.index'))
        ->assertOk()
        ->assertSee('Teks sudah diatur')
        ->assertSee('Teks bawaan');
});
