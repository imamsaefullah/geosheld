<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('landing page menampilkan halaman Woven Geotextile profesional', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Woven Geotextile Profesional')
        ->assertSee('Woven Geotextile untuk konstruksi yang')
        ->assertSee('Spesifikasi Teknis')
        ->assertSee('Aplikasi Lapangan')
        ->assertSee('Galeri Lapangan')
        ->assertSee('Formulir Permintaan Penawaran')
        ->assertSee('images/landing/hero-geotextile.jpg', false)
        ->assertSee('images/landing/gallery-site-01.jpg', false)
        ->assertSee('images/landing/gallery-site-08.jpg', false)
        ->assertSee('action="'.route('contact.send').'"', false)
        ->assertSee('name="product"', false)
        ->assertSee('name="name"', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="company"', false)
        ->assertSee('name="message"', false)
        ->assertSee('data-nav-dropdown', false)
        ->assertSee('data-product-option="Geotextile Woven"', false)
        ->assertSee('data-product-option="Geotextile Non Woven"', false)
        ->assertSee('data-product-option="Geomembran"', false)
        ->assertSee('data-product-option="Karung Putih"', false)
        ->assertSee('data-product-option="Gulungan Karung Jumbo Bag Tabular RF dan Non RF"', false)
        ->assertSee('data-product-option="Karung Cream"', false)
        ->assertSee('<option value="Geotextile Woven" selected>', false)
        ->assertSee('<option value="Geotextile Non Woven"', false);
});

test('form kontak landing memvalidasi input dan menampilkan pesan sukses', function () {
    $this->from('/')
        ->post(route('contact.send'), [
            'name' => '',
            'email' => 'bukan-email',
            'message' => '',
        ])
        ->assertRedirect('/')
        ->assertSessionHasErrors(['name', 'email', 'message']);

    $this->followingRedirects()
        ->from('/')
        ->post(route('contact.send'), [
            'product' => 'Woven Geotextile 300 gsm',
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'company' => 'PT Contoh Konstruksi',
            'message' => 'Kebutuhan stabilisasi jalan 5.000 m2 di Bekasi.',
        ])
        ->assertOk()
        ->assertSee('Terima kasih! Permintaan penawaran Woven Geotextile Anda telah kami terima.');
});
