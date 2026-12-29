<?php

use App\Models\Customer;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\FeatureAccess;
use Database\Seeders\FeatureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(FeatureSeeder::class);
});

function featureTestItem(array $overrides = []): Item
{
    return Item::query()->create(array_merge([
        'sku' => 'FTR-'.Str::upper(Str::random(6)),
        'name' => 'Barang Fitur',
        'unit' => 'pcs',
        'current_stock' => 20,
        'min_stock' => 10,
    ], $overrides));
}

function featureTestCustomer(array $overrides = []): Customer
{
    return Customer::query()->create(array_merge([
        'name' => 'PT Uji Fitur',
        'npwp' => 'NPWP-'.Str::upper(Str::random(12)),
        'address' => 'Jl. Uji No. 1, Jakarta',
    ], $overrides));
}

test('tamu diarahkan ke halaman login untuk halaman stok dan customer', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('items.index'))->assertRedirect(route('login'));
    $this->get(route('customers.index'))->assertRedirect(route('login'));
    $this->get(route('movements.index'))->assertRedirect(route('login'));
});

test('dashboard menampilkan ringkasan, stok menipis, pencarian, customer, dan form idempotency', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $lowItem = featureTestItem(['sku' => 'LOW-001', 'name' => 'Barang Menipis', 'current_stock' => 5, 'min_stock' => 10]);
    featureTestItem(['sku' => 'SAFE-001', 'name' => 'Botol Kaca', 'current_stock' => 50, 'min_stock' => 10]);
    featureTestItem(['sku' => 'SAFE-002', 'name' => 'Tutup Botol', 'current_stock' => 80, 'min_stock' => 10]);
    $customer = featureTestCustomer(['name' => 'PT Sumber Makmur']);

    StockMovement::query()->create([
        'item_id' => $lowItem->id,
        'customer_id' => $customer->id,
        'type' => 'in',
        'quantity' => 5,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Total Barang')
        ->assertSee('Stok Menipis')
        ->assertSee('LOW-001')
        ->assertSee('PT Sumber Makmur')
        ->assertSee('name="customer_id"', false)
        ->assertSee('name="idempotency_key"', false);

    $this->get(route('dashboard', ['q' => 'Tutup']))
        ->assertOk()
        ->assertSee('SAFE-002')
        ->assertViewHas('items', fn ($items) => $items->total() === 1 && $items->first()->sku === 'SAFE-002');
});

test('tabel stok menggunakan pagination Laravel', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    foreach (range(1, 12) as $number) {
        featureTestItem([
            'sku' => sprintf('PAG-%03d', $number),
            'name' => sprintf('Barang %02d', $number),
        ]);
    }

    $this->get(route('items.index'))
        ->assertOk()
        ->assertViewHas('items', fn ($items) => $items->count() === 10 && $items->total() === 12);
});

test('pencarian master barang mengembalikan sebagian hasil secara async tanpa memuat ulang halaman', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    featureTestItem(['sku' => 'GTW-250', 'name' => 'Geotextile Woven 250g Reguler 4m x 150m']);
    featureTestItem(['sku' => 'GTW-200', 'name' => 'Geotextile Woven 200g HS 4m x 200m']);
    featureTestItem(['sku' => 'GTNW-150', 'name' => 'Geotextile Non Woven 150g 4m x 100m']);

    $response = $this->getJson(route('items.index', ['q' => 'geotextile woven']));

    $response->assertOk()
        ->assertJsonStructure(['html', 'count_text'])
        ->assertJsonPath('count_text', 'Total 2 barang ditemukan.');

    $html = $response->json('html');

    expect($html)
        ->toContain('GTW-250')
        ->toContain('GTW-200')
        ->not->toContain('GTNW-150');

    $this->getJson(route('items.index', ['q' => 'tidak-ada-barang']))
        ->assertOk()
        ->assertJsonPath('count_text', 'Total 0 barang ditemukan.')
        ->assertJsonPath('html', fn ($html) => str_contains($html, 'Belum ada barang yang cocok dengan pencarian'));

    $this->get(route('items.index', ['q' => 'geotextile woven']))
        ->assertOk()
        ->assertSee('GTW-250')
        ->assertSee('Total 2 barang ditemukan.');
});

test('master barang dapat diexport ke CSV yang kompatibel dengan Excel sesuai filter', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    featureTestItem(['sku' => 'GTW-250', 'name' => 'Geotextile Woven 250g', 'unit' => 'ROLL', 'current_stock' => 50, 'min_stock' => 10]);
    featureTestItem(['sku' => 'GTW-200', 'name' => 'Geotextile Woven 200g', 'unit' => 'ROLL', 'current_stock' => 5, 'min_stock' => 10]);
    featureTestItem(['sku' => 'GTNW-150', 'name' => 'Geotextile Non Woven 150g', 'unit' => 'ROLL', 'current_stock' => 25, 'min_stock' => 10]);

    $response = $this->get(route('items.export', ['q' => 'geotextile woven']));

    $response->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $disposition = $response->headers->get('content-disposition');

    expect($disposition)
        ->toContain('attachment')
        ->toContain('master-barang-')
        ->toContain('.csv');

    $csv = $response->streamedContent();

    expect(str_starts_with($csv, "\xEF\xBB\xBF"))->toBeTrue()
        ->and($csv)->toContain('SKU;"Nama Barang";Satuan;"Stok Saat Ini";"Stok Minimum";Status')
        ->and($csv)->toContain('GTW-250;"Geotextile Woven 250g";ROLL;50;10;Aman')
        ->and($csv)->toContain('GTW-200;"Geotextile Woven 200g";ROLL;5;10;Menipis')
        ->and($csv)->not->toContain('GTNW-150');
});

test('export CSV menetralkan teks yang diawali karakter formula Excel', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    featureTestItem(['sku' => '=1+1', 'name' => '@SUM(A1:A2)', 'unit' => 'pcs', 'current_stock' => 10, 'min_stock' => 2]);

    $csv = $this->get(route('items.export', ['q' => 'SUM']))
        ->assertOk()
        ->streamedContent();

    expect($csv)->toContain("'=1+1;'@SUM(A1:A2);pcs;10;2;Aman");
});

test('export master barang mengikuti autentikasi dan hak akses fitur barang', function () {
    $this->get(route('items.export'))->assertRedirect(route('login'));

    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create();

    $this->actingAs($superadmin)
        ->put(route('features.update'), ['user_id' => $admin->id, 'features' => []])
        ->assertRedirect(route('features.index', ['user' => $admin->id]));

    app(FeatureAccess::class)->flush();

    $this->actingAs($admin)->get(route('items.export'))->assertForbidden();

    $this->actingAs($superadmin)
        ->put(route('features.update'), ['user_id' => $admin->id, 'features' => ['items.view']])
        ->assertRedirect(route('features.index', ['user' => $admin->id]));

    app(FeatureAccess::class)->flush();

    $this->actingAs($admin)->get(route('items.export'))->assertOk();
});

test('barang baru dapat dibuat beserta stok awal', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->post(route('items.store'), [
        'sku' => 'NEW-001',
        'name' => 'Kardus Baru',
        'unit' => 'pcs',
        'min_stock' => 10,
        'opening_stock' => 25,
    ])
        ->assertRedirect(route('items.index'))
        ->assertSessionHas('success');

    $item = Item::query()->where('sku', 'NEW-001')->firstOrFail();
    $movement = $item->movements()->firstOrFail();

    expect($item->current_stock)->toBe(25)
        ->and($item->movements()->count())->toBe(1)
        ->and($movement->type)->toBe('in')
        ->and($movement->quantity)->toBe(25)
        ->and($movement->customer_id)->toBeNull();
});

test('SKU duplikat ditolak saat menambah barang', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    featureTestItem(['sku' => 'DUP-001']);

    $this->from(route('items.create'))
        ->post(route('items.store'), [
            'sku' => 'DUP-001',
            'name' => 'Duplikat',
            'unit' => 'pcs',
            'min_stock' => 1,
        ])
        ->assertRedirect(route('items.create'))
        ->assertSessionHasErrors('sku');

    expect(Item::query()->where('sku', 'DUP-001')->count())->toBe(1);
});

test('barang dapat diperbarui tanpa mengubah stok saat ini', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $item = featureTestItem(['sku' => 'OLD-001', 'current_stock' => 40]);

    $this->put(route('items.update', $item), [
        'sku' => 'NEW-001',
        'name' => 'Nama Baru',
        'unit' => 'box',
        'min_stock' => 15,
    ])
        ->assertRedirect(route('items.index'))
        ->assertSessionHas('success');

    $item->refresh();

    expect($item->sku)->toBe('NEW-001')
        ->and($item->name)->toBe('Nama Baru')
        ->and($item->unit)->toBe('box')
        ->and($item->min_stock)->toBe(15)
        ->and($item->current_stock)->toBe(40);
});

test('barang dihapus secara soft delete dan riwayat mutasinya tetap tampil', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $item = featureTestItem(['sku' => 'DEL-001', 'name' => 'Barang Dihapus']);

    StockMovement::query()->create([
        'item_id' => $item->id,
        'type' => 'in',
        'quantity' => 20,
        'reference_no' => 'REF-DEL-001',
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    $this->delete(route('items.destroy', $item))
        ->assertRedirect(route('items.index'))
        ->assertSessionHas('success');

    expect(Item::withTrashed()->find($item->id)->trashed())->toBeTrue();

    $this->get(route('items.index'))
        ->assertOk()
        ->assertDontSee('DEL-001');

    $this->get(route('movements.index'))
        ->assertOk()
        ->assertSee('Barang Dihapus')
        ->assertSee('REF-DEL-001');
});

test('customer baru dapat dibuat', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->post(route('customers.store'), [
        'name' => 'PT Nusantara Foods',
        'npwp' => '01.234.567.8-901.000',
        'address' => 'Jl. Industri Raya No. 12, Cikarang, Bekasi',
    ])
        ->assertRedirect(route('customers.index'))
        ->assertSessionHas('success');

    $customer = Customer::query()->where('npwp', '01.234.567.8-901.000')->firstOrFail();

    expect($customer->name)->toBe('PT Nusantara Foods')
        ->and($customer->address)->toBe('Jl. Industri Raya No. 12, Cikarang, Bekasi');

    $this->get(route('customers.index'))
        ->assertOk()
        ->assertSee('PT Nusantara Foods')
        ->assertSee('01.234.567.8-901.000');
});

test('NPWP duplikat ditolak saat menambah customer', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    featureTestCustomer(['npwp' => '05.555.555.5-555.000']);

    $this->from(route('customers.create'))
        ->post(route('customers.store'), [
            'name' => 'PT Duplikat',
            'npwp' => '05.555.555.5-555.000',
            'address' => 'Jl. Duplikat No. 1',
        ])
        ->assertRedirect(route('customers.create'))
        ->assertSessionHasErrors('npwp');

    expect(Customer::query()->where('npwp', '05.555.555.5-555.000')->count())->toBe(1);
});

test('customer dapat diperbarui dan dicari berdasarkan nama atau NPWP', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $customer = featureTestCustomer(['name' => 'PT Lama', 'npwp' => '06.666.666.6-666.000']);
    featureTestCustomer(['name' => 'PT Lain', 'npwp' => '07.777.777.7-777.000']);

    $this->put(route('customers.update', $customer), [
        'name' => 'PT Baru',
        'npwp' => '08.888.888.8-888.000',
        'address' => 'Jl. Baru No. 8, Bandung',
    ])
        ->assertRedirect(route('customers.index'))
        ->assertSessionHas('success');

    $customer->refresh();

    expect($customer->name)->toBe('PT Baru')
        ->and($customer->npwp)->toBe('08.888.888.8-888.000')
        ->and($customer->address)->toBe('Jl. Baru No. 8, Bandung');

    $this->get(route('customers.index', ['q' => '08.888']))
        ->assertOk()
        ->assertSee('PT Baru')
        ->assertViewHas('customers', fn ($customers) => $customers->total() === 1);
});

test('customer dihapus secara soft delete dan riwayat mutasinya tetap tampil', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $customer = featureTestCustomer(['name' => 'PT Dihapus']);
    $item = featureTestItem();

    StockMovement::query()->create([
        'item_id' => $item->id,
        'customer_id' => $customer->id,
        'type' => 'out',
        'quantity' => 5,
        'reference_no' => 'REF-CUST-DEL',
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    $this->delete(route('customers.destroy', $customer))
        ->assertRedirect(route('customers.index'))
        ->assertSessionHas('success');

    expect(Customer::withTrashed()->find($customer->id)->trashed())->toBeTrue();

    $this->get(route('customers.index'))
        ->assertOk()
        ->assertViewHas('customers', fn ($customers) => $customers->total() === 0);

    $this->get(route('movements.index'))
        ->assertOk()
        ->assertSee('PT Dihapus')
        ->assertSee('REF-CUST-DEL');
});

test('mutasi keluar melalui form mengurangi stok dan tercatat untuk customer', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $item = featureTestItem(['current_stock' => 20]);
    $customer = featureTestCustomer(['name' => 'PT Tujuan Kirim']);

    $this->post(route('movements.store'), [
        'item_id' => $item->id,
        'customer_id' => $customer->id,
        'type' => 'out',
        'quantity' => 8,
        'reference_no' => 'SJ-100',
        'note' => 'Kirim ke produksi',
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now()->format('Y-m-d\TH:i'),
    ])
        ->assertRedirect(route('movements.index'))
        ->assertSessionHas('success');

    $movement = StockMovement::query()->where('reference_no', 'SJ-100')->firstOrFail();

    expect($item->fresh()->current_stock)->toBe(12)
        ->and($movement->customer_id)->toBe($customer->id);

    $this->get(route('movements.index'))
        ->assertOk()
        ->assertSee('PT Tujuan Kirim')
        ->assertSee('SJ-100');
});

test('mutasi tanpa customer ditolak oleh validasi', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $item = featureTestItem(['current_stock' => 20]);

    $this->from(route('movements.index'))
        ->post(route('movements.store'), [
            'item_id' => $item->id,
            'type' => 'out',
            'quantity' => 5,
            'idempotency_key' => (string) Str::uuid(),
            'moved_at' => now()->format('Y-m-d\TH:i'),
        ])
        ->assertRedirect(route('movements.index'))
        ->assertSessionHasErrors('customer_id');

    expect($item->fresh()->current_stock)->toBe(20)
        ->and(StockMovement::query()->count())->toBe(0);
});

test('mutasi keluar melebihi stok ditolak tanpa mengubah stok', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $item = featureTestItem(['current_stock' => 20]);
    $customer = featureTestCustomer();

    $this->from(route('movements.index'))
        ->post(route('movements.store'), [
            'item_id' => $item->id,
            'customer_id' => $customer->id,
            'type' => 'out',
            'quantity' => 50,
            'idempotency_key' => (string) Str::uuid(),
            'moved_at' => now()->format('Y-m-d\TH:i'),
        ])
        ->assertRedirect(route('movements.index'))
        ->assertSessionHasErrors('quantity');

    expect($item->fresh()->current_stock)->toBe(20)
        ->and(StockMovement::query()->count())->toBe(0);
});

test('idempotency_key dan reference_no duplikat ditolak oleh validasi', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $item = featureTestItem(['current_stock' => 20]);
    $customer = featureTestCustomer();
    $key = (string) Str::uuid();

    $payload = [
        'item_id' => $item->id,
        'customer_id' => $customer->id,
        'type' => 'in',
        'quantity' => 2,
        'reference_no' => 'REF-DUP-001',
        'idempotency_key' => $key,
        'moved_at' => now()->format('Y-m-d\TH:i'),
    ];

    $this->post(route('movements.store'), $payload)->assertSessionHasNoErrors();

    $this->post(route('movements.store'), $payload)
        ->assertSessionHasErrors('idempotency_key');

    $this->post(route('movements.store'), array_merge($payload, [
        'idempotency_key' => (string) Str::uuid(),
    ]))->assertSessionHasErrors('reference_no');

    expect($item->fresh()->current_stock)->toBe(22)
        ->and(StockMovement::query()->count())->toBe(1);
});

test('validasi jumlah minimal 1 dan tipe mutasi yang valid', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $item = featureTestItem(['current_stock' => 20]);
    $customer = featureTestCustomer();

    $this->from(route('movements.index'))
        ->post(route('movements.store'), [
            'item_id' => $item->id,
            'customer_id' => $customer->id,
            'type' => 'in',
            'quantity' => 0,
            'idempotency_key' => (string) Str::uuid(),
            'moved_at' => now()->format('Y-m-d\TH:i'),
        ])
        ->assertSessionHasErrors('quantity');

    $this->from(route('movements.index'))
        ->post(route('movements.store'), [
            'item_id' => $item->id,
            'customer_id' => $customer->id,
            'type' => 'transfer',
            'quantity' => 5,
            'idempotency_key' => (string) Str::uuid(),
            'moved_at' => now()->format('Y-m-d\TH:i'),
        ])
        ->assertSessionHasErrors('type');

    expect($item->fresh()->current_stock)->toBe(20)
        ->and(StockMovement::query()->count())->toBe(0);
});

test('riwayat mutasi dapat difilter berdasarkan barang, customer, tipe, dan rentang tanggal', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $itemA = featureTestItem(['sku' => 'AAA-001', 'name' => 'Barang A']);
    $itemB = featureTestItem(['sku' => 'BBB-001', 'name' => 'Barang B']);
    $customerA = featureTestCustomer(['name' => 'PT Alpha']);
    $customerB = featureTestCustomer(['name' => 'PT Beta']);

    StockMovement::query()->create(['item_id' => $itemA->id, 'customer_id' => $customerA->id, 'type' => 'in', 'quantity' => 10, 'reference_no' => 'REF-A-IN-1', 'idempotency_key' => (string) Str::uuid(), 'moved_at' => now()->subDays(5)]);
    StockMovement::query()->create(['item_id' => $itemA->id, 'customer_id' => $customerB->id, 'type' => 'out', 'quantity' => 4, 'reference_no' => 'REF-A-OUT', 'idempotency_key' => (string) Str::uuid(), 'moved_at' => now()->subDays(2)]);
    StockMovement::query()->create(['item_id' => $itemB->id, 'customer_id' => $customerB->id, 'type' => 'in', 'quantity' => 7, 'reference_no' => 'REF-B-IN', 'idempotency_key' => (string) Str::uuid(), 'moved_at' => now()->subDay()]);

    $this->get(route('movements.index', ['item_id' => $itemA->id]))
        ->assertOk()
        ->assertSee('REF-A-IN-1')
        ->assertSee('REF-A-OUT')
        ->assertDontSee('REF-B-IN');

    $this->get(route('movements.index', ['customer_id' => $customerA->id]))
        ->assertOk()
        ->assertSee('REF-A-IN-1')
        ->assertDontSee('REF-A-OUT')
        ->assertDontSee('REF-B-IN');

    $this->get(route('movements.index', ['type' => 'out']))
        ->assertOk()
        ->assertSee('REF-A-OUT')
        ->assertDontSee('REF-A-IN-1')
        ->assertDontSee('REF-B-IN');

    $this->get(route('movements.index', [
        'date_from' => now()->subDays(3)->toDateString(),
        'date_to' => now()->toDateString(),
    ]))
        ->assertOk()
        ->assertSee('REF-A-OUT')
        ->assertSee('REF-B-IN')
        ->assertDontSee('REF-A-IN-1');
});

test('superadmin dapat membatalkan mutasi dan riwayat tetap tampil dengan alasan pembatalan', function () {
    $superadmin = User::factory()->superadmin()->create(['name' => 'Superadmin Pembatal']);
    $item = featureTestItem(['name' => 'Barang Salah Input', 'current_stock' => 30, 'unit' => 'pcs']);
    $customer = featureTestCustomer(['name' => 'PT Salah Pilih']);

    $this->actingAs($superadmin)
        ->post(route('movements.store'), [
            'item_id' => $item->id,
            'customer_id' => $customer->id,
            'type' => 'out',
            'quantity' => 5,
            'reference_no' => 'SALAH-001',
            'note' => 'Transaksi keliru',
            'idempotency_key' => (string) Str::uuid(),
            'moved_at' => now()->format('Y-m-d\TH:i'),
        ])
        ->assertRedirect(route('movements.index'))
        ->assertSessionHas('success');

    $movement = StockMovement::query()->where('reference_no', 'SALAH-001')->firstOrFail();

    expect($item->fresh()->current_stock)->toBe(25);

    $this->post(route('movements.cancel', $movement), [
        'reason' => 'Salah pilih customer',
    ])
        ->assertRedirect(route('movements.index'))
        ->assertSessionHas('success');

    $movement->refresh();

    expect($movement->isCancelled())->toBeTrue()
        ->and($movement->cancelled_by)->toBe($superadmin->id)
        ->and($movement->cancel_reason)->toBe('Salah pilih customer')
        ->and($item->fresh()->current_stock)->toBe(30)
        ->and(StockMovement::query()->count())->toBe(1);

    $this->get(route('movements.index'))
        ->assertOk()
        ->assertSee('Dibatalkan')
        ->assertSee('Alasan: Salah pilih customer')
        ->assertSee('Superadmin Pembatal')
        ->assertSee(route('movements.destroy', $movement), false)
        ->assertDontSee(route('movements.cancel', $movement), false)
        ->assertViewHas('summary', fn ($summary) => $summary['in'] === 0 && $summary['out'] === 0);
});

test('pembatalan mutasi memerlukan alasan yang valid', function () {
    $superadmin = User::factory()->superadmin()->create();
    $item = featureTestItem(['current_stock' => 20]);
    $movement = StockMovement::query()->create([
        'item_id' => $item->id,
        'type' => 'out',
        'quantity' => 5,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    $this->actingAs($superadmin)
        ->from(route('movements.index'))
        ->post(route('movements.cancel', $movement), ['reason' => ''])
        ->assertRedirect(route('movements.index'))
        ->assertSessionHasErrors('reason');

    expect($movement->fresh()->isCancelled())->toBeFalse()
        ->and($item->fresh()->current_stock)->toBe(20);
});

test('hanya superadmin yang melihat dan dapat menjalankan aksi batalkan atau hapus mutasi', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create();
    $item = featureTestItem(['current_stock' => 20]);
    $movement = StockMovement::query()->create([
        'item_id' => $item->id,
        'type' => 'out',
        'quantity' => 4,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    $this->actingAs($superadmin)
        ->put(route('features.update'), [
            'user_id' => $admin->id,
            'features' => ['movements.view', 'movements.create'],
        ])
        ->assertRedirect(route('features.index', ['user' => $admin->id]));

    app(FeatureAccess::class)->flush();

    $this->actingAs($admin)
        ->get(route('movements.index'))
        ->assertOk()
        ->assertDontSee(route('movements.cancel', $movement), false)
        ->assertDontSee(route('movements.destroy', $movement), false);

    $this->actingAs($admin)
        ->post(route('movements.cancel', $movement), ['reason' => 'Coba batalkan'])
        ->assertForbidden();

    $this->actingAs($admin)
        ->delete(route('movements.destroy', $movement))
        ->assertForbidden();

    expect($movement->fresh()->isCancelled())->toBeFalse()
        ->and(StockMovement::query()->find($movement->id))->not->toBeNull();

    $this->actingAs($superadmin)
        ->get(route('movements.index'))
        ->assertOk()
        ->assertSee(route('movements.cancel', $movement), false)
        ->assertSee(route('movements.destroy', $movement), false);
});

test('superadmin dapat menghapus permanen mutasi dan stok barang disesuaikan', function () {
    $superadmin = User::factory()->superadmin()->create();
    $item = featureTestItem(['name' => 'Barang Hapus Permanen', 'current_stock' => 20, 'unit' => 'pcs']);

    $this->actingAs($superadmin)
        ->post(route('movements.store'), [
            'item_id' => $item->id,
            'customer_id' => featureTestCustomer()->id,
            'type' => 'out',
            'quantity' => 7,
            'reference_no' => 'HAPUS-001',
            'idempotency_key' => (string) Str::uuid(),
            'moved_at' => now()->format('Y-m-d\TH:i'),
        ])
        ->assertRedirect(route('movements.index'));

    $movement = StockMovement::query()->where('reference_no', 'HAPUS-001')->firstOrFail();

    expect($item->fresh()->current_stock)->toBe(13);

    $this->delete(route('movements.destroy', $movement))
        ->assertRedirect(route('movements.index'))
        ->assertSessionHas('success');

    expect(StockMovement::query()->find($movement->id))->toBeNull()
        ->and($item->fresh()->current_stock)->toBe(20);

    $this->get(route('movements.index'))
        ->assertOk()
        ->assertDontSee('HAPUS-001');
});

test('mutasi yang dibatalkan tidak dihitung di dashboard maupun daftar mutasi terbaru', function () {
    $superadmin = User::factory()->superadmin()->create();
    $item = featureTestItem(['current_stock' => 20]);
    $movement = StockMovement::query()->create([
        'item_id' => $item->id,
        'type' => 'out',
        'quantity' => 4,
        'reference_no' => 'BATAL-DASH-001',
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    $this->actingAs($superadmin)
        ->post(route('movements.cancel', $movement), ['reason' => 'Salah input'])
        ->assertRedirect(route('movements.index'));

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('stats', fn ($stats) => $stats['movements_today'] === 0)
        ->assertViewHas('recentMovements', fn ($movements) => $movements->isEmpty())
        ->assertDontSee('BATAL-DASH-001');
});
