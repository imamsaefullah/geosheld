<?php

use App\Models\PrintAddress;
use App\Models\PrintSender;
use App\Models\User;
use Database\Seeders\FeatureSeeder;
use Database\Seeders\PrintAddressSeeder;
use Database\Seeders\PrintSenderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([FeatureSeeder::class, PrintSenderSeeder::class]);
});

test('seeder mengimpor semua alamat dari CSV termasuk baris dengan koma dan kutip', function () {
    $this->seed(PrintAddressSeeder::class);

    expect(PrintAddress::query()->count())->toBe(89);

    $this->assertDatabaseHas('print_addresses', [
        'company_name' => 'PCM Indopesona - Jual Terpal, Karung, Waring',
        'recipient' => 'DELLA',
    ]);

    $geolexa = PrintAddress::query()->where('company_name', 'PT GEOLEXA ACUAN SEJAHTERA')->firstOrFail();

    expect($geolexa->address)->toContain('RUKO CINERE TERRACE COMMERCIAL BLOK JA-07.')
        ->and($geolexa->recipient)->toBe('UP BU FITRIYANI (+62 878-8123-0238 )');
});

test('menu cetak alamat hanya dapat diakses superadmin dan tampil di sidebar', function () {
    $this->seed(PrintAddressSeeder::class);

    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create();

    $this->actingAs($superadmin)
        ->get(route('print-addresses.index'))
        ->assertOk()
        ->assertSee('Menu Pembantu')
        ->assertSee('Cetak Alamat')
        ->assertSee('PCM Indopesona - Jual Terpal, Karung, Waring')
        ->assertSee('2 kolom × 5 baris (10 alamat per A4)')
        ->assertSee('3 kolom × 4 baris (12 alamat per A4)')
        ->assertSee('name="sender_id"', false)
        ->assertSee('PT. SANCHUAN PACKING INDONESIA — UP IMAM SAEFULLA')
        ->assertSee('Kelola Pengirim');

    $this->actingAs($admin)
        ->get(route('print-addresses.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('print-addresses.print'))
        ->assertForbidden();
});

test('halaman cetak membagi alamat ke halaman A4 dan hanya mencetak yang dipilih', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    foreach (range(1, 12) as $index) {
        PrintAddress::query()->create([
            'company_name' => 'PT UJI '.$index,
            'address' => 'Jl. Uji No. '.$index,
            'recipient' => 'PIC '.$index,
            'sort_order' => $index,
        ]);
    }

    $ids = PrintAddress::query()->orderBy('id')->pluck('id')->all();

    $this->get(route('print-addresses.print', [
        'ids' => $ids,
        'layout' => '2x5',
    ]))
        ->assertOk()
        ->assertSee('Cetak Alamat')
        ->assertSee('12 alamat')
        ->assertSee('2 halaman A4')
        ->assertSee('PT UJI 1')
        ->assertSee('PT UJI 12')
        ->assertSee('PT. SANCHUAN PACKING INDONESIA')
        ->assertSee('JL. LANUD GORDA KP. MALANG NENGAH RT 001 RW 001 KIBIN, KAB SERANG, BANTEN')
        ->assertSee('UP IMAM SAEFULLA')
        ->assertSee('Pengirim')
        ->assertSee('Penerima')
        ->assertSee('--cols: 2; --rows: 5;', false)
        ->assertViewHas('pages', fn ($pages) => $pages->count() === 2
            && $pages->first()->count() === 10
            && $pages->last()->count() === 2);

    $this->get(route('print-addresses.print', [
        'ids' => [$ids[0], $ids[1]],
        'layout' => '3x4',
    ]))
        ->assertOk()
        ->assertSee('2 alamat')
        ->assertSee('1 halaman A4')
        ->assertSee('PT UJI 1')
        ->assertSee('PT UJI 2')
        ->assertDontSee('PT UJI 3')
        ->assertSee('--cols: 3; --rows: 4;', false);
});

test('halaman cetak memakai pengirim yang dipilih dari dropdown', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    PrintAddress::query()->create([
        'company_name' => 'PT TUJUAN',
        'address' => 'Jl. Tujuan No. 1',
        'recipient' => 'PIC Tujuan',
        'sort_order' => 1,
    ]);

    $staff = PrintSender::query()->create([
        'company_name' => 'PT. SANCHUAN PACKING INDONESIA',
        'address' => 'JL. LANUD GORDA KP. MALANG NENGAH RT 001 RW 001 KIBIN, KAB SERANG, BANTEN',
        'attention' => 'UP BUDI SANTOSO',
        'sort_order' => 2,
    ]);

    $this->get(route('print-addresses.print', [
        'layout' => '2x5',
        'sender_id' => $staff->id,
    ]))
        ->assertOk()
        ->assertSee('UP BUDI SANTOSO')
        ->assertSee('PT TUJUAN')
        ->assertSee('Pengirim: PT. SANCHUAN PACKING INDONESIA (UP BUDI SANTOSO)')
        ->assertDontSee('UP IMAM SAEFULLA');
});

test('halaman cetak menolak pilihan alamat, pengirim, atau tata letak yang tidak valid', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->from(route('print-addresses.index'))
        ->get(route('print-addresses.print', ['ids' => [999999]]))
        ->assertRedirect(route('print-addresses.index'))
        ->assertSessionHasErrors('ids.0');

    $this->from(route('print-addresses.index'))
        ->get(route('print-addresses.print', ['layout' => '1x1']))
        ->assertRedirect(route('print-addresses.index'))
        ->assertSessionHasErrors('layout');

    $this->from(route('print-addresses.index'))
        ->get(route('print-addresses.print', ['sender_id' => 999999]))
        ->assertRedirect(route('print-addresses.index'))
        ->assertSessionHasErrors('sender_id');
});

test('superadmin dapat menambah alamat baru beserta validasinya', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    PrintAddress::query()->create([
        'company_name' => 'PT LAMA',
        'address' => 'Jl. Lama No. 1',
        'recipient' => null,
        'sort_order' => 5,
    ]);

    $this->post(route('print-addresses.store'), [
        'company_name' => "  PT BARU   SEJAHTERA \n",
        'address' => "Jl. Baru No. 2\r\nKelurahan Baru\tKota Baru",
        'recipient' => '  ',
    ])
        ->assertRedirect(route('print-addresses.index'))
        ->assertSessionHas('success', 'Alamat PT BARU SEJAHTERA berhasil ditambahkan.');

    $this->assertDatabaseHas('print_addresses', [
        'company_name' => 'PT BARU SEJAHTERA',
        'address' => 'Jl. Baru No. 2 Kelurahan Baru Kota Baru',
        'recipient' => null,
        'sort_order' => 6,
    ]);

    $this->from(route('print-addresses.index'))
        ->post(route('print-addresses.store'), [
            'company_name' => '',
            'address' => '',
        ])
        ->assertRedirect(route('print-addresses.index'))
        ->assertSessionHasErrors(['company_name', 'address']);
});

test('superadmin dapat mengubah dan menghapus alamat', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $address = PrintAddress::query()->create([
        'company_name' => 'PT LAMA',
        'address' => 'Jl. Lama No. 1',
        'recipient' => 'Pak Lama',
        'sort_order' => 1,
    ]);

    $this->put(route('print-addresses.update', $address), [
        'company_name' => 'PT BARU',
        'address' => 'Jl. Baru No. 2',
        'recipient' => 'Pak Baru - 0812',
    ])
        ->assertRedirect(route('print-addresses.index'))
        ->assertSessionHas('success', 'Alamat PT BARU berhasil diperbarui.');

    expect($address->fresh())
        ->company_name->toBe('PT BARU')
        ->address->toBe('Jl. Baru No. 2')
        ->recipient->toBe('Pak Baru - 0812');

    $this->delete(route('print-addresses.destroy', $address))
        ->assertRedirect(route('print-addresses.index'))
        ->assertSessionHas('success', 'Alamat PT BARU berhasil dihapus.');

    $this->assertDatabaseMissing('print_addresses', ['id' => $address->id]);
});

test('admin biasa tidak dapat menambah, mengubah, atau menghapus alamat', function () {
    $this->actingAs(User::factory()->create());

    $address = PrintAddress::query()->create([
        'company_name' => 'PT LAMA',
        'address' => 'Jl. Lama No. 1',
        'recipient' => null,
        'sort_order' => 1,
    ]);

    $this->post(route('print-addresses.store'), [
        'company_name' => 'PT BARU',
        'address' => 'Jl. Baru No. 2',
    ])->assertForbidden();

    $this->put(route('print-addresses.update', $address), [
        'company_name' => 'PT BARU',
        'address' => 'Jl. Baru No. 2',
    ])->assertForbidden();

    $this->delete(route('print-addresses.destroy', $address))->assertForbidden();

    $this->assertDatabaseHas('print_addresses', [
        'id' => $address->id,
        'company_name' => 'PT LAMA',
    ]);
});
