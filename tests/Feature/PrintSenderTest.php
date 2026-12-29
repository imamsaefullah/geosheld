<?php

use App\Models\PrintSender;
use App\Models\User;
use Database\Seeders\FeatureSeeder;
use Database\Seeders\PrintSenderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([FeatureSeeder::class, PrintSenderSeeder::class]);
});

test('seeder membuat pengirim awal hanya bila belum ada pengirim', function () {
    expect(PrintSender::query()->count())->toBe(1);

    $sender = PrintSender::query()->firstOrFail();

    expect($sender->company_name)->toBe('PT. SANCHUAN PACKING INDONESIA')
        ->and($sender->address)->toBe('JL. LANUD GORDA KP. MALANG NENGAH RT 001 RW 001 KIBIN, KAB SERANG, BANTEN')
        ->and($sender->attention)->toBe('UP IMAM SAEFULLA');

    $this->seed(PrintSenderSeeder::class);

    expect(PrintSender::query()->count())->toBe(1);
});

test('halaman kelola pengirim hanya dapat diakses superadmin', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create();

    $this->actingAs($superadmin)
        ->get(route('print-senders.index'))
        ->assertOk()
        ->assertSee('Kelola Pengirim')
        ->assertSee('PT. SANCHUAN PACKING INDONESIA')
        ->assertSee('UP IMAM SAEFULLA')
        ->assertSee('Kembali ke Cetak Alamat');

    $this->actingAs($admin)
        ->get(route('print-senders.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('print-senders.store'), [
            'company_name' => 'PT BARU',
            'address' => 'Jl. Baru',
        ])
        ->assertForbidden();
});

test('superadmin dapat menambah pengirim baru beserta validasinya', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->post(route('print-senders.store'), [
        'company_name' => '  PT. SANCHUAN PACKING INDONESIA ',
        'address' => "JL. LANUD GORDA\r\nKIBIN, KAB SERANG, BANTEN",
        'attention' => '  UP BUDI SANTOSO  ',
    ])
        ->assertRedirect(route('print-senders.index'))
        ->assertSessionHas('success', 'Pengirim PT. SANCHUAN PACKING INDONESIA berhasil ditambahkan.');

    $this->assertDatabaseHas('print_senders', [
        'company_name' => 'PT. SANCHUAN PACKING INDONESIA',
        'address' => 'JL. LANUD GORDA KIBIN, KAB SERANG, BANTEN',
        'attention' => 'UP BUDI SANTOSO',
        'sort_order' => 2,
    ]);

    $this->from(route('print-senders.index'))
        ->post(route('print-senders.store'), [
            'company_name' => '',
            'address' => '',
        ])
        ->assertRedirect(route('print-senders.index'))
        ->assertSessionHasErrors(['company_name', 'address']);
});

test('superadmin dapat mengubah pengirim', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $sender = PrintSender::query()->firstOrFail();

    $this->put(route('print-senders.update', $sender), [
        'company_name' => 'PT. SANCHUAN PACKING INDONESIA',
        'address' => 'JL. LANUD GORDA KP. MALANG NENGAH RT 001 RW 001 KIBIN, KAB SERANG, BANTEN',
        'attention' => 'UP IMAM SAEFULLA',
    ])
        ->assertRedirect(route('print-senders.index'))
        ->assertSessionHas('success', 'Pengirim PT. SANCHUAN PACKING INDONESIA berhasil diperbarui.');

    expect($sender->fresh()->attention)->toBe('UP IMAM SAEFULLA');

    $this->put(route('print-senders.update', $sender), [
        'company_name' => 'PT. SANCHUAN PACKING INDONESIA',
        'address' => 'JL. LANUD GORDA KP. MALANG NENGAH RT 001 RW 001 KIBIN, KAB SERANG, BANTEN',
        'attention' => 'UP IMAM SAEFULLA BARU',
    ])->assertRedirect(route('print-senders.index'));

    expect($sender->fresh()->attention)->toBe('UP IMAM SAEFULLA BARU');
});

test('superadmin tidak dapat menghapus pengirim terakhir', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $sender = PrintSender::query()->firstOrFail();

    $this->delete(route('print-senders.destroy', $sender))
        ->assertRedirect(route('print-senders.index'))
        ->assertSessionHas('error', 'Minimal harus ada satu pengirim agar label dapat dicetak.');

    expect(PrintSender::query()->count())->toBe(1);
});

test('superadmin dapat menghapus pengirim selama masih ada pengirim lain', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $first = PrintSender::query()->firstOrFail();

    $second = PrintSender::query()->create([
        'company_name' => 'PT. SANCHUAN PACKING INDONESIA',
        'address' => $first->address,
        'attention' => 'UP BUDI SANTOSO',
        'sort_order' => 2,
    ]);

    $this->delete(route('print-senders.destroy', $second))
        ->assertRedirect(route('print-senders.index'))
        ->assertSessionHas('success', 'Pengirim PT. SANCHUAN PACKING INDONESIA berhasil dihapus.');

    $this->assertDatabaseMissing('print_senders', ['id' => $second->id]);
    expect(PrintSender::query()->count())->toBe(1);
});
