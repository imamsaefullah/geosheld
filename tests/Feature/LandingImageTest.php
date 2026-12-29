<?php

use App\Models\LandingImage;
use App\Models\User;
use App\Support\LandingCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('halaman kelola gambar landing page hanya dapat diakses superadmin', function () {
    $admin = User::factory()->create();
    $superadmin = User::factory()->superadmin()->create();

    $this->get(route('landing-images.index'))->assertRedirect(route('login'));

    $this->actingAs($admin)
        ->get(route('landing-images.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('landing-images.gallery.store'), [])
        ->assertForbidden();

    $this->actingAs($superadmin)
        ->get(route('landing-images.index'))
        ->assertOk()
        ->assertSee('Kelola Gambar Landing Page')
        ->assertSee('Gambar Hero')
        ->assertSee('Gambar Bagian Tentang')
        ->assertSee('Galeri Lapangan')
        ->assertSee('Tambah Gambar');
});

test('landing page memakai gambar bawaan yang tersimpan di database', function () {
    $defaultSlug = LandingCatalog::DEFAULT_SLUG;

    expect(LandingImage::query()->where('product_slug', $defaultSlug)->where('section', LandingImage::SECTION_HERO)->count())->toBe(1)
        ->and(LandingImage::query()->where('product_slug', $defaultSlug)->where('section', LandingImage::SECTION_ABOUT)->count())->toBe(2)
        ->and(LandingImage::query()->where('product_slug', $defaultSlug)->where('section', LandingImage::SECTION_GALLERY)->count())->toBe(8)
        ->and(LandingImage::query()->where('product_slug', 'geotextile-non-woven')->where('section', LandingImage::SECTION_HERO)->count())->toBe(1)
        ->and(LandingImage::query()->where('product_slug', 'geotextile-non-woven')->where('section', LandingImage::SECTION_GALLERY)->count())->toBe(8);

    $this->get('/')
        ->assertOk()
        ->assertSee('images/landing/hero-geotextile.jpg', false)
        ->assertSee('images/landing/gallery-site-05.jpg', false)
        ->assertSee('images/landing/gallery-site-07.jpg', false)
        ->assertSee('images/landing/gallery-site-02.jpg', false)
        ->assertSee('images/landing/gallery-site-04.jpg', false);
});

test('superadmin dapat mengganti gambar hero dan gambar bagian tentang', function () {
    Storage::fake('landing');

    $this->actingAs(User::factory()->superadmin()->create());

    $hero = LandingImage::query()
        ->where('product_slug', LandingCatalog::DEFAULT_SLUG)
        ->where('section', LandingImage::SECTION_HERO)
        ->firstOrFail();

    $this->put(route('landing-images.update', $hero), [
        'image' => UploadedFile::fake()->image('hero-baru.jpg', 1600, 900),
    ])
        ->assertRedirect(route('landing-images.index'))
        ->assertSessionHas('success', 'Gambar hero berhasil diperbarui.');

    $hero->refresh();
    $firstHeroPath = $hero->path;

    expect($firstHeroPath)->toStartWith(LandingImage::UPLOAD_PREFIX);
    Storage::disk('landing')->assertExists(basename($firstHeroPath));

    $this->get('/')
        ->assertOk()
        ->assertSee($firstHeroPath, false)
        ->assertDontSee('images/landing/hero-geotextile.jpg', false);

    // Mengganti ulang menghapus file unggahan sebelumnya.
    $this->put(route('landing-images.update', $hero), [
        'image' => UploadedFile::fake()->image('hero-lagi.png', 1600, 900),
    ])->assertRedirect(route('landing-images.index'));

    $hero->refresh();

    expect($hero->path)->not->toBe($firstHeroPath)
        ->and($hero->path)->toStartWith(LandingImage::UPLOAD_PREFIX);

    Storage::disk('landing')->assertMissing(basename($firstHeroPath));
    Storage::disk('landing')->assertExists(basename($hero->path));

    $about = LandingImage::query()
        ->where('product_slug', LandingCatalog::DEFAULT_SLUG)
        ->where('section', LandingImage::SECTION_ABOUT)
        ->where('slot', 'main')
        ->firstOrFail();

    $this->put(route('landing-images.update', $about), [
        'alt' => '  Deskripsi gambar tentang yang baru  ',
        'image' => UploadedFile::fake()->image('tentang-baru.jpg', 1200, 900),
    ])
        ->assertRedirect(route('landing-images.index'))
        ->assertSessionHas('success', 'Gambar bagian tentang berhasil diperbarui.');

    $about->refresh();

    expect($about->alt)->toBe('Deskripsi gambar tentang yang baru')
        ->and($about->path)->toStartWith(LandingImage::UPLOAD_PREFIX);

    Storage::disk('landing')->assertExists(basename($about->path));

    $this->get('/')
        ->assertOk()
        ->assertSee('Deskripsi gambar tentang yang baru')
        ->assertSee($about->path, false);
});

test('superadmin dapat menambah, mengubah, mengurutkan, dan menghapus gambar galeri', function () {
    Storage::fake('landing');

    $this->actingAs(User::factory()->superadmin()->create());

    $initialCount = LandingImage::query()
        ->where('product_slug', LandingCatalog::DEFAULT_SLUG)
        ->where('section', LandingImage::SECTION_GALLERY)
        ->count();

    $this->post(route('landing-images.gallery.store'), [
        'image' => UploadedFile::fake()->image('galeri-baru.jpg', 1200, 800),
        'title' => '  Galeri Uji  ',
        'tag' => 'Uji coba',
        'alt' => 'Deskripsi galeri uji',
        'layout' => 'wide',
    ])
        ->assertRedirect(route('landing-images.index'))
        ->assertSessionHas('success', 'Gambar galeri berhasil ditambahkan.');

    expect(LandingImage::query()
        ->where('product_slug', LandingCatalog::DEFAULT_SLUG)
        ->where('section', LandingImage::SECTION_GALLERY)
        ->count())->toBe($initialCount + 1);

    $image = LandingImage::query()->where('title', 'Galeri Uji')->firstOrFail();

    expect($image->section)->toBe(LandingImage::SECTION_GALLERY)
        ->and($image->tag)->toBe('Uji coba')
        ->and($image->alt)->toBe('Deskripsi galeri uji')
        ->and($image->layout)->toBe('wide')
        ->and($image->sort_order)->toBe($initialCount + 1);

    $firstUploadedPath = $image->path;

    Storage::disk('landing')->assertExists(basename($firstUploadedPath));

    $this->get('/')
        ->assertOk()
        ->assertSee('Galeri Uji')
        ->assertSee($firstUploadedPath, false);

    // Ubah keterangan tanpa mengganti file.
    $this->put(route('landing-images.update', $image), [
        'title' => 'Galeri Uji Diperbarui',
        'tag' => '',
        'alt' => '',
        'layout' => '',
    ])
        ->assertRedirect(route('landing-images.index'))
        ->assertSessionHas('success', 'Gambar galeri berhasil diperbarui.');

    $image->refresh();

    expect($image->title)->toBe('Galeri Uji Diperbarui')
        ->and($image->tag)->toBeNull()
        ->and($image->alt)->toBeNull()
        ->and($image->layout)->toBe('');

    Storage::disk('landing')->assertExists(basename($firstUploadedPath));

    // Ganti file gambar dan tata letak.
    $this->put(route('landing-images.update', $image), [
        'title' => 'Galeri Uji Diperbarui',
        'layout' => 'tall',
        'image' => UploadedFile::fake()->image('galeri-replace.jpg', 1000, 700),
    ])->assertRedirect(route('landing-images.index'));

    $image->refresh();
    $secondUploadedPath = $image->path;

    expect($secondUploadedPath)->not->toBe($firstUploadedPath)
        ->and($image->layout)->toBe('tall');

    Storage::disk('landing')->assertMissing(basename($firstUploadedPath));
    Storage::disk('landing')->assertExists(basename($secondUploadedPath));

    // Urutkan gambar: pindahkan gambar kedua ke posisi pertama.
    $gallery = LandingImage::query()
        ->where('product_slug', LandingCatalog::DEFAULT_SLUG)
        ->where('section', LandingImage::SECTION_GALLERY)
        ->orderBy('sort_order')
        ->orderBy('id')
        ->get()
        ->values();

    $first = $gallery[0];
    $second = $gallery[1];

    $this->patch(route('landing-images.move', $second), ['direction' => 'up'])
        ->assertRedirect(route('landing-images.index'))
        ->assertSessionHas('success', 'Urutan gambar galeri berhasil diperbarui.');

    expect($second->fresh()->sort_order)->toBe(1)
        ->and($first->fresh()->sort_order)->toBe(2);

    // Hapus gambar galeri beserta file unggahannya.
    $this->delete(route('landing-images.destroy', $image))
        ->assertRedirect(route('landing-images.index'))
        ->assertSessionHas('success', 'Gambar galeri berhasil dihapus.');

    expect(LandingImage::query()->find($image->id))->toBeNull();

    Storage::disk('landing')->assertMissing(basename($secondUploadedPath));

    $this->get('/')
        ->assertOk()
        ->assertDontSee('Galeri Uji Diperbarui');
});

test('pengelolaan gambar memvalidasi file dan melindungi gambar utama dari penghapusan', function () {
    Storage::fake('landing');

    $this->actingAs(User::factory()->superadmin()->create());

    $hero = LandingImage::query()
        ->where('product_slug', LandingCatalog::DEFAULT_SLUG)
        ->where('section', LandingImage::SECTION_HERO)
        ->firstOrFail();

    $this->from(route('landing-images.index'))
        ->put(route('landing-images.update', $hero), [])
        ->assertRedirect(route('landing-images.index'))
        ->assertSessionHasErrors('image');

    $this->from(route('landing-images.index'))
        ->put(route('landing-images.update', $hero), [
            'image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect(route('landing-images.index'))
        ->assertSessionHasErrors('image');

    $this->from(route('landing-images.index'))
        ->post(route('landing-images.gallery.store'), [
            'image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            'title' => '',
        ])
        ->assertRedirect(route('landing-images.index'))
        ->assertSessionHasErrors(['image', 'title']);

    expect(LandingImage::query()
        ->where('product_slug', LandingCatalog::DEFAULT_SLUG)
        ->where('section', LandingImage::SECTION_GALLERY)
        ->count())->toBe(8);

    $this->delete(route('landing-images.destroy', $hero))
        ->assertRedirect(route('landing-images.index'))
        ->assertSessionHas('error');

    expect(LandingImage::query()->find($hero->id))->not->toBeNull()
        ->and($hero->fresh()->path)->toBe('images/landing/hero-geotextile.jpg');
});

test('setiap halaman produk memiliki pengelolaan gambar sendiri', function () {
    Storage::fake('landing');

    $this->actingAs(User::factory()->superadmin()->create());

    $nonWovenIndex = route('landing-images.index', ['produk' => 'geotextile-non-woven']);

    $this->get($nonWovenIndex)
        ->assertOk()
        ->assertSee('Geotextile Non Woven')
        ->assertSee(route('landing-images.gallery.store', ['produk' => 'geotextile-non-woven']), false);

    $this->post(route('landing-images.gallery.store', ['produk' => 'geotextile-non-woven']), [
        'image' => UploadedFile::fake()->image('non-woven-gallery.jpg', 1200, 800),
        'title' => 'Galeri Khusus Non Woven',
        'tag' => 'Filtrasi',
        'alt' => 'Dokumentasi filtrasi non woven',
        'layout' => '',
    ])
        ->assertRedirect($nonWovenIndex)
        ->assertSessionHas('success', 'Gambar galeri berhasil ditambahkan.');

    $image = LandingImage::query()->where('title', 'Galeri Khusus Non Woven')->firstOrFail();

    expect($image->product_slug)->toBe('geotextile-non-woven');

    $this->get(route('landing.product', ['slug' => 'geotextile-non-woven']))
        ->assertOk()
        ->assertSee('Galeri Khusus Non Woven')
        ->assertSee($image->path, false);

    // Gambar tidak bocor ke halaman Woven dan jumlah galeri Woven tetap.
    $this->get('/')
        ->assertOk()
        ->assertDontSee('Galeri Khusus Non Woven');

    expect(LandingImage::query()
        ->where('product_slug', LandingCatalog::DEFAULT_SLUG)
        ->where('section', LandingImage::SECTION_GALLERY)
        ->count())->toBe(8);

    // Mengubah gambar tetap kembali ke halaman gambar produk yang sama.
    $this->put(route('landing-images.update', $image), [
        'title' => 'Galeri Khusus Non Woven Diperbarui',
        'tag' => '',
        'alt' => '',
        'layout' => '',
    ])
        ->assertRedirect($nonWovenIndex)
        ->assertSessionHas('success', 'Gambar galeri berhasil diperbarui.');

    // Mengganti hero Non Woven tidak mengubah hero Woven.
    $nonWovenHero = LandingImage::query()
        ->where('product_slug', 'geotextile-non-woven')
        ->where('section', LandingImage::SECTION_HERO)
        ->firstOrFail();

    $this->put(route('landing-images.update', $nonWovenHero), [
        'image' => UploadedFile::fake()->image('hero-non-woven.jpg', 1600, 900),
    ])->assertRedirect($nonWovenIndex);

    $nonWovenHero->refresh();

    expect($nonWovenHero->product_slug)->toBe('geotextile-non-woven')
        ->and(LandingImage::query()
            ->where('product_slug', LandingCatalog::DEFAULT_SLUG)
            ->where('section', LandingImage::SECTION_HERO)
            ->value('path'))->toBe('images/landing/hero-geotextile.jpg');

    $this->get(route('landing.product', ['slug' => 'geotextile-non-woven']))
        ->assertOk()
        ->assertSee($nonWovenHero->path, false);
});
