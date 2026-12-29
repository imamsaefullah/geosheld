<?php

use App\Models\LandingSetting;
use App\Models\User;
use App\Support\LandingCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('landing page memakai konten bawaan bila pengaturan belum tersimpan', function () {
    expect(LandingSetting::query()->count())->toBe(0);

    $this->get('/')
        ->assertOk()
        ->assertSee('Woven Geotextile untuk konstruksi yang')
        ->assertSee('sales@geosheld.co.id')
        ->assertSee('Kawasan Industri Jababeka, Cikarang, Bekasi')
        ->assertSee('Senin–Jumat, 08.00–17.00 WIB');
});

test('halaman kelola landing page hanya dapat diakses superadmin', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create();

    $this->get(route('landing-settings.edit'))->assertRedirect(route('login'));

    $this->actingAs($admin)
        ->get(route('landing-settings.edit'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('landing-settings.update'), LandingSetting::defaults())
        ->assertForbidden();

    $this->actingAs($superadmin)
        ->get(route('landing-settings.edit'))
        ->assertOk()
        ->assertSee('Kelola Landing Page')
        ->assertSee('Kelola Gambar')
        ->assertSee('Lihat Landing Page')
        ->assertSee('name="meta_title"', false)
        ->assertSee('name="hero_highlight"', false)
        ->assertSee('name="contact_phone"', false);
});

test('superadmin dapat memperbarui konten landing page', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $payload = array_merge(LandingSetting::defaults(), [
        'meta_title' => '  Judul Uji — Geosheld ',
        'meta_description' => 'Deskripsi uji landing.',
        'topbar_tagline' => 'Tagline Uji',
        'hero_badge' => 'Badge Uji',
        'hero_title' => 'Judul Hero Uji',
        'hero_highlight' => 'Highlight Uji',
        'hero_lead' => "Lead hero uji coba.\nBaris kedua menyatu.",
        'hero_cta_label' => 'Hubungi Kami',
        'contact_email' => 'uji@geosheld.co.id',
        'contact_phone' => '+62 21 9999 8888',
        'contact_address' => 'Jl. Uji No. 1, Serang',
        'contact_hours' => 'Senin–Sabtu, 09.00–16.00 WIB',
        'footer_description' => 'Deskripsi footer uji.',
    ]);

    $this->put(route('landing-settings.update'), $payload)
        ->assertRedirect(route('landing-settings.edit'))
        ->assertSessionHas('success', 'Konten landing page berhasil diperbarui.');

    expect(LandingSetting::query()->count())->toBe(1);

    $setting = LandingSetting::query()->firstOrFail();

    expect($setting->meta_title)->toBe('Judul Uji — Geosheld')
        ->and($setting->hero_lead)->toBe('Lead hero uji coba. Baris kedua menyatu.');

    $this->get('/')
        ->assertOk()
        ->assertSee('<title>Judul Uji — Geosheld</title>', false)
        ->assertSee('<meta name="description" content="Deskripsi uji landing.">', false)
        ->assertSee('Tagline Uji')
        ->assertSee('Badge Uji')
        ->assertSee('Judul Hero Uji')
        ->assertSee('Highlight Uji')
        ->assertSee('Lead hero uji coba. Baris kedua menyatu.')
        ->assertSee('Hubungi Kami')
        ->assertSee('uji@geosheld.co.id')
        ->assertSee('+62 21 9999 8888')
        ->assertSee('tel:+622199998888', false)
        ->assertSee('Jl. Uji No. 1, Serang')
        ->assertSee('Senin–Sabtu, 09.00–16.00 WIB')
        ->assertSee('Deskripsi footer uji.');

    // Menyimpan ulang tetap memperbarui baris yang sama, bukan menambah baris baru.
    $this->put(route('landing-settings.update'), array_merge($payload, [
        'hero_title' => 'Judul Hero Diperbarui',
    ]))->assertRedirect(route('landing-settings.edit'));

    expect(LandingSetting::query()->count())->toBe(1);
    expect(LandingSetting::query()->firstOrFail()->hero_title)->toBe('Judul Hero Diperbarui');
});

test('update landing page memvalidasi isian wajib dan format email', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->from(route('landing-settings.edit'))
        ->put(route('landing-settings.update'), array_fill_keys(array_keys(LandingSetting::defaults()), ''))
        ->assertRedirect(route('landing-settings.edit'))
        ->assertSessionHasErrors([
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
        ]);

    $this->from(route('landing-settings.edit'))
        ->put(route('landing-settings.update'), array_merge(LandingSetting::defaults(), [
            'contact_email' => 'bukan-email',
        ]))
        ->assertRedirect(route('landing-settings.edit'))
        ->assertSessionHasErrors('contact_email');

    expect(LandingSetting::query()->count())->toBe(0);
});

test('setiap halaman produk memiliki pengaturan konten sendiri di admin', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->get(route('landing-settings.edit', ['produk' => 'geotextile-non-woven']))
        ->assertOk()
        ->assertSee('Geotextile Non Woven Profesional — Geosheld')
        ->assertSee('name="produk" value="geotextile-non-woven"', false)
        ->assertSee(route('landing-settings.update', ['produk' => 'geotextile-non-woven']), false)
        ->assertSee('Geotextile Non Woven', false);

    $payload = array_merge(LandingSetting::defaults('geotextile-non-woven'), [
        'meta_title' => 'Judul Khusus Non Woven — Geosheld',
        'hero_title' => 'Hero khusus Geotextile Non Woven',
        'contact_email' => 'nonwoven@geosheld.co.id',
    ]);

    $this->put(route('landing-settings.update', ['produk' => 'geotextile-non-woven']), array_merge($payload, [
        'produk' => 'geotextile-non-woven',
    ]))
        ->assertRedirect(route('landing-settings.edit', ['produk' => 'geotextile-non-woven']))
        ->assertSessionHas('success', 'Konten landing page berhasil diperbarui.');

    expect(LandingSetting::query()->where('product_slug', 'geotextile-woven')->count())->toBe(0)
        ->and(LandingSetting::query()->where('product_slug', 'geotextile-non-woven')->count())->toBe(1);

    $this->get(route('landing.product', ['slug' => 'geotextile-non-woven']))
        ->assertOk()
        ->assertSee('<title>Judul Khusus Non Woven — Geosheld</title>', false)
        ->assertSee('Hero khusus Geotextile Non Woven')
        ->assertSee('nonwoven@geosheld.co.id');

    // Halaman Woven tidak ikut berubah.
    $this->get('/')
        ->assertOk()
        ->assertSee('Woven Geotextile Profesional — Geosheld')
        ->assertDontSee('Hero khusus Geotextile Non Woven');
});

test('slug produk landing admin yang tidak dikenal menghasilkan 404', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->get(route('landing-settings.edit', ['produk' => 'tidak-ada']))->assertNotFound();
    $this->get(route('landing-images.index', ['produk' => 'tidak-ada']))->assertNotFound();
});

test('produk selain Woven mewarisi kontak Woven yang tersimpan sebagai nilai awal', function () {
    LandingSetting::query()->create(array_merge(LandingSetting::defaults(), [
        'contact_email' => 'kontak-bersama@geosheld.co.id',
        'contact_phone' => '+62 21 7777 6666',
        'contact_address' => 'Alamat bersama',
        'contact_hours' => 'Senin–Jumat',
    ]));

    $defaults = LandingSetting::defaults('geomembran');

    expect($defaults['contact_email'])->toBe('kontak-bersama@geosheld.co.id')
        ->and($defaults['contact_phone'])->toBe('+62 21 7777 6666')
        ->and($defaults['hero_title'])->toBe(LandingCatalog::find('geomembran')['hero_title']);
});
