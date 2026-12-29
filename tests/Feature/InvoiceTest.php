<?php

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\FeatureAccess;
use App\Services\InvoiceService;
use App\Services\StockService;
use App\Support\NumberInput;
use App\Support\Terbilang;
use Database\Seeders\FeatureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(FeatureSeeder::class);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function invoiceTestPayload(array $overrides = []): array
{
    $items = $overrides['items'] ?? [
        [
            'description' => 'Geotextile Non Woven 150g',
            'quantity' => '2.000',
            'unit' => 'm2',
            'unit_price' => '4.200',
        ],
    ];

    unset($overrides['items']);

    return array_merge([
        'invoice_no' => '',
        'invoice_date' => '2026-12-21',
        'customer_id' => null,
        'customer_name' => 'PT. DAPENG MAOYI INDONESIA',
        'customer_npwp' => '50.616.812.9-451.000',
        'customer_address' => "RUKO MAISONATTE BLOK W 05/93,\nCLUSTER VILLAGIO, CIAKAR, PANONGAN\nKAB. TANGERANG BANTEN",
        'po_no' => '',
        'pi_no' => '',
        'delivery_note_no' => '',
        'ppn_rate' => '12',
        'signer_name' => '',
    ], $overrides, ['items' => $items]);
}

test('tamu diarahkan ke login untuk menu invoice', function () {
    $this->get(route('invoices.index'))->assertRedirect(route('login'));
    $this->get(route('invoices.create'))->assertRedirect(route('login'));
    $this->post(route('invoices.store'), invoiceTestPayload())->assertRedirect(route('login'));
});

test('invoice dapat dibuat dengan nomor otomatis, total terhitung, dan tampilan cetak sesuai model', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $customer = Customer::query()->create([
        'name' => 'PT. DAPENG MAOYI INDONESIA',
        'npwp' => '50.616.812.9-451.000',
        'address' => "RUKO MAISONATTE BLOK W 05/93,\nCLUSTER VILLAGIO, CIAKAR, PANONGAN\nKAB. TANGERANG BANTEN",
    ]);

    $response = $this->post(route('invoices.store'), invoiceTestPayload([
        'customer_id' => $customer->id,
    ]));

    $invoice = Invoice::query()->with('items')->firstOrFail();

    $response->assertRedirect(route('invoices.show', $invoice))
        ->assertSessionHas('success');

    expect($invoice->invoice_no)->toBe('001/INV/SCPD/XII/2026')
        ->and($invoice->invoice_date->format('Y-m-d'))->toBe('2026-12-21')
        ->and($invoice->customer_id)->toBe($customer->id)
        ->and($invoice->customer_name)->toBe('PT. DAPENG MAOYI INDONESIA')
        ->and($invoice->signer_name)->toBe('CHEN DAXI')
        ->and($invoice->bank_code)->toBe('bca')
        ->and((float) $invoice->subtotal)->toBe(8400000.0)
        ->and((float) $invoice->dpp_amount)->toBe(7700000.0)
        ->and((float) $invoice->ppn_amount)->toBe(924000.0)
        ->and((float) $invoice->total_amount)->toBe(9324000.0)
        ->and($invoice->items)->toHaveCount(1)
        ->and((float) $invoice->items->first()->quantity)->toBe(2000.0)
        ->and((float) $invoice->items->first()->unit_price)->toBe(4200.0)
        ->and((float) $invoice->items->first()->line_total)->toBe(8400000.0)
        ->and($invoice->totalQuantity())->toBe(2000.0)
        ->and($invoice->summaryUnit())->toBe('m2');

    $this->get(route('invoices.show', $invoice))
        ->assertOk()
        ->assertSee('images/invoice-header.jpg', false)
        ->assertSee('印尼三川包装有限公司')
        ->assertSee('PT.SANCHUAN PACKING INDONESIA')
        ->assertSee('INVOICE')
        ->assertSee('Kepada YTH,')
        ->assertSee('PT. DAPENG MAOYI INDONESIA')
        ->assertSee('50.616.812.9-451.000')
        ->assertSee('RUKO MAISONATTE BLOK W 05/93,')
        ->assertSee('CLUSTER VILLAGIO, CIAKAR, PANONGAN')
        ->assertSee('001/INV/SCPD/XII/2026')
        ->assertSee('21/12/2026')
        ->assertSee('No surat Jalan')
        ->assertSee('Geotextile Non Woven 150g')
        ->assertSee('2.000')
        ->assertSee('m2')
        ->assertSee('4.200')
        ->assertSee('8.400.000')
        ->assertSee('SUB TOTAL')
        ->assertSee('DPP PPN')
        ->assertSee('PPN 12%')
        ->assertSee('colspan="4" rowspan="4"', false)
        ->assertDontSee('colspan="2"', false)
        ->assertSee('summary-label-cell', false)
        ->assertSee('summary-value-cell', false)
        ->assertDontSee('invoice-summary', false)
        ->assertSee('Sembilan Juta Tiga Ratus Dua Puluh Empat Ribu Rupiah')
        ->assertSee('492 3000049')
        ->assertSee('PT. SAN CHUAN PACKING INDONESIA')
        ->assertSee('BCA')
        ->assertSee('Hormat Kami,')
        ->assertSee('CHEN DAXI')
        ->assertSee('Cetak / Simpan PDF')
        ->assertSee('window.print()', false)
        ->assertSee('@media print', false);

    $this->get(route('invoices.index'))
        ->assertOk()
        ->assertSee('001/INV/SCPD/XII/2026')
        ->assertSee('PT. DAPENG MAOYI INDONESIA')
        ->assertSee('Rp 9.324.000');
});

test('nomor invoice berurutan per bulan dan mengikuti tanggal invoice', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->post(route('invoices.store'), invoiceTestPayload(['invoice_date' => '2026-12-05']))->assertRedirect();
    $this->post(route('invoices.store'), invoiceTestPayload(['invoice_date' => '2026-12-21']))->assertRedirect();
    $this->post(route('invoices.store'), invoiceTestPayload(['invoice_date' => '2027-01-03']))->assertRedirect();

    expect(Invoice::query()->orderBy('id')->pluck('invoice_no')->all())->toBe([
        '001/INV/SCPD/XII/2026',
        '002/INV/SCPD/XII/2026',
        '001/INV/SCPD/I/2027',
    ]);

    expect(app(InvoiceService::class)->previewNextNumber('2026-12-31'))->toBe('003/INV/SCPD/XII/2026');
});

test('invoice dapat diperbarui, nomor manual dipertahankan, dan barang lama diganti', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->post(route('invoices.store'), invoiceTestPayload([
        'invoice_no' => '012/INV/SCPD/XII/2026',
        'po_no' => 'PO-001',
    ]))->assertRedirect();

    $invoice = Invoice::query()->firstOrFail();

    expect($invoice->invoice_no)->toBe('012/INV/SCPD/XII/2026');

    $this->get(route('invoices.edit', $invoice))
        ->assertOk()
        ->assertSee('012/INV/SCPD/XII/2026')
        ->assertSee('Geotextile Non Woven 150g')
        ->assertSee('4.200');

    $this->put(route('invoices.update', $invoice), invoiceTestPayload([
        'invoice_no' => '',
        'invoice_date' => '2026-12-22',
        'po_no' => 'PO-77',
        'pi_no' => 'PI-88',
        'delivery_note_no' => 'SJ-99',
        'ppn_rate' => '11',
        'signer_name' => 'Budi Santoso',
        'items' => [
            ['description' => 'Barang A', 'quantity' => '1,5', 'unit' => 'roll', 'unit_price' => '2.500,50'],
            ['description' => 'Barang B', 'quantity' => '2', 'unit' => 'pcs', 'unit_price' => '1.000'],
        ],
    ]))
        ->assertRedirect(route('invoices.show', $invoice))
        ->assertSessionHas('success');

    $invoice->refresh()->load('items');

    expect($invoice->invoice_no)->toBe('012/INV/SCPD/XII/2026')
        ->and($invoice->invoice_date->format('Y-m-d'))->toBe('2026-12-22')
        ->and($invoice->po_no)->toBe('PO-77')
        ->and($invoice->pi_no)->toBe('PI-88')
        ->and($invoice->delivery_note_no)->toBe('SJ-99')
        ->and($invoice->signer_name)->toBe('Budi Santoso')
        ->and($invoice->items)->toHaveCount(2)
        ->and($invoice->items->pluck('description')->all())->toBe(['Barang A', 'Barang B'])
        ->and((float) $invoice->items[0]->line_total)->toBe(3750.75)
        ->and((float) $invoice->items[1]->line_total)->toBe(2000.0)
        ->and((float) $invoice->subtotal)->toBe(5750.75)
        ->and((float) $invoice->dpp_amount)->toBe(5271.52)
        ->and((float) $invoice->ppn_amount)->toBe(579.87)
        ->and((float) $invoice->total_amount)->toBe(6330.62)
        ->and($invoice->summaryUnit())->toBe('');

    expect(InvoiceItem::query()->where('description', 'Geotextile Non Woven 150g')->exists())->toBeFalse();

    $this->get(route('invoices.show', $invoice))
        ->assertOk()
        ->assertSee('SJ-99')
        ->assertSee('PPN 11%')
        ->assertSee('Enam Ribu Tiga Ratus Tiga Puluh Satu Rupiah')
        ->assertSee('Budi Santoso');
});

test('validasi invoice menolak data yang tidak lengkap atau tidak valid', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $existing = app(InvoiceService::class)->create(invoiceTestPayload());

    $this->from(route('invoices.create'))
        ->post(route('invoices.store'), [
            'invoice_no' => $existing->invoice_no,
            'invoice_date' => 'bukan-tanggal',
            'customer_id' => 999999,
            'customer_name' => '',
            'ppn_rate' => '120',
            'bank_code' => 'mandiri',
            'items' => [
                ['description' => '', 'quantity' => '0', 'unit' => '', 'unit_price' => '-5'],
                ['description' => 'Barang Valid', 'quantity' => 'abc', 'unit' => 'pcs', 'unit_price' => '1.000'],
            ],
        ])
        ->assertRedirect(route('invoices.create'))
        ->assertSessionHasErrors([
            'invoice_no',
            'invoice_date',
            'customer_id',
            'customer_name',
            'ppn_rate',
            'bank_code',
            'items.0.description',
            'items.0.quantity',
            'items.0.unit',
            'items.0.unit_price',
            'items.1.quantity',
        ]);

    $this->from(route('invoices.create'))
        ->post(route('invoices.store'), invoiceTestPayload(['items' => []]))
        ->assertRedirect(route('invoices.create'))
        ->assertSessionHasErrors('items');

    // Setelah gagal validasi, form tetap tampil dan input lama terisi kembali.
    $this->followingRedirects()
        ->from(route('invoices.create'))
        ->post(route('invoices.store'), invoiceTestPayload([
            'customer_name' => '',
            'items' => [
                ['description' => 'Barang Lama', 'quantity' => '2.000', 'unit' => 'm2', 'unit_price' => '4.200'],
            ],
        ]))
        ->assertOk()
        ->assertSee('Nama customer wajib diisi.')
        ->assertSee('Barang Lama')
        ->assertSee('value="2.000"', false)
        ->assertSee('value="4.200"', false);

    expect(Invoice::query()->count())->toBe(1);
});

test('invoice dapat dicari berdasarkan nomor, customer, dan referensi', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    app(InvoiceService::class)->create(invoiceTestPayload([
        'invoice_no' => '012/INV/SCPD/XII/2026',
        'customer_name' => 'PT. DAPENG MAOYI INDONESIA',
        'po_no' => 'PO-KHUSUS',
    ]));

    app(InvoiceService::class)->create(invoiceTestPayload([
        'invoice_no' => '013/INV/SCPD/XII/2026',
        'customer_name' => 'PT. ARUNIKA COFFEE',
        'po_no' => 'PO-LAIN',
    ]));

    $this->get(route('invoices.index', ['q' => 'DAPENG']))
        ->assertOk()
        ->assertSee('012/INV/SCPD/XII/2026')
        ->assertDontSee('013/INV/SCPD/XII/2026');

    $this->get(route('invoices.index', ['q' => 'PO-LAIN']))
        ->assertOk()
        ->assertSee('013/INV/SCPD/XII/2026')
        ->assertDontSee('012/INV/SCPD/XII/2026');
});

test('invoice dapat dihapus beserta seluruh barangnya', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $invoice = app(InvoiceService::class)->create(invoiceTestPayload());

    $this->delete(route('invoices.destroy', $invoice))
        ->assertRedirect(route('invoices.index'))
        ->assertSessionHas('success');

    expect(Invoice::query()->find($invoice->id))->toBeNull()
        ->and(InvoiceItem::query()->count())->toBe(0);
});

test('invoice mengikuti checklist fitur admin', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create();

    $invoice = app(InvoiceService::class)->create(invoiceTestPayload());

    $this->actingAs($admin);

    $this->get(route('invoices.index'))->assertForbidden();
    $this->get(route('invoices.show', $invoice))->assertForbidden();
    $this->get(route('invoices.create'))->assertForbidden();
    $this->post(route('invoices.store'), invoiceTestPayload())->assertForbidden();
    $this->put(route('invoices.update', $invoice), invoiceTestPayload())->assertForbidden();
    $this->delete(route('invoices.destroy', $invoice))->assertForbidden();

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(route('invoices.index'), false);

    // Hanya boleh melihat dan mencetak.
    $this->actingAs($superadmin)
        ->put(route('features.update'), ['user_id' => $admin->id, 'features' => ['invoices.view']])
        ->assertRedirect(route('features.index', ['user' => $admin->id]));

    app(FeatureAccess::class)->flush();

    $this->actingAs($admin);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('invoices.index'), false);

    $this->get(route('invoices.index'))
        ->assertOk()
        ->assertSee($invoice->invoice_no)
        ->assertDontSee(route('invoices.create'), false);

    $this->get(route('invoices.show', $invoice))
        ->assertOk()
        ->assertSee($invoice->invoice_no)
        ->assertDontSee(route('invoices.edit', $invoice), false);

    $this->get(route('invoices.create'))->assertForbidden();
    $this->post(route('invoices.store'), invoiceTestPayload())->assertForbidden();
    $this->put(route('invoices.update', $invoice), invoiceTestPayload())->assertForbidden();
    $this->delete(route('invoices.destroy', $invoice))->assertForbidden();

    // Mengaktifkan fitur kelola otomatis mengaktifkan fitur lihat.
    $this->actingAs($superadmin)
        ->put(route('features.update'), ['user_id' => $admin->id, 'features' => ['invoices.manage']])
        ->assertRedirect(route('features.index', ['user' => $admin->id]));

    app(FeatureAccess::class)->flush();

    expect($admin->features()->pluck('features.code')->sort()->values()->all())
        ->toBe(['invoices.manage', 'invoices.view']);

    $this->actingAs($admin);

    $this->get(route('invoices.create'))->assertOk();
    $this->post(route('invoices.store'), invoiceTestPayload())->assertRedirect();
    $this->get(route('invoices.edit', $invoice))->assertOk();

    // Superadmin tetap dapat mengakses invoice tanpa checklist.
    $this->actingAs($superadmin)->get(route('invoices.index'))->assertOk();
});

test('invoice dapat dibuat dari referensi surat jalan dan dikonversi ke m2 tanpa mengurangi stok lagi', function () {
    $superadmin = User::factory()->superadmin()->create();
    $this->actingAs($superadmin);

    $customer = Customer::query()->create([
        'name' => 'YUANXING TRADE INDONESIA',
        'npwp' => '1000 0000 0363 9379',
        'address' => 'PERGUDANGAN ARYA ELANG MAS BLOK D NO.5, TANGERANG, BANTEN',
    ]);

    $item = Item::query()->create([
        'sku' => 'GTNW150G',
        'name' => 'Geotextile Non Woven 150g 4m x 100m',
        'unit' => 'ROLL',
        'secondary_unit' => 'm2',
        'conversion_factor' => 400,
        'current_stock' => 20,
        'min_stock' => 5,
    ]);

    $movement = app(StockService::class)->recordMovement([
        'item_id' => $item->id,
        'customer_id' => $customer->id,
        'type' => StockMovement::TYPE_OUT,
        'quantity' => 8,
        'reference_no' => 'SCPY00016/23/12',
        'idempotency_key' => 'test-reference-invoice-1',
        'moved_at' => '2026-12-23 11:16:00',
    ]);

    expect($item->fresh()->current_stock)->toBe(12);

    $this->get(route('invoices.create', ['reference' => 'SCPY00016/23/12']))
        ->assertOk()
        ->assertSee('Ambil dari Referensi Surat Jalan')
        ->assertSee('SCPY00016/23/12')
        ->assertSee('YUANXING TRADE INDONESIA')
        ->assertSee('Geotextile Non Woven 150g 4m x 100m')
        ->assertSee('Satuan jual')
        ->assertSee('3.200 m2')
        ->assertSee('1 ROLL = 400 m2')
        ->assertSee('data-conversion-factor="400"', false)
        ->assertSee('name="items[0][conversion_factor]" value="400"', false);

    $payload = invoiceTestPayload([
        'invoice_date' => '2026-12-23',
        'customer_id' => $customer->id,
        'customer_name' => $customer->name,
        'customer_npwp' => $customer->npwp,
        'customer_address' => $customer->address,
        'delivery_note_no' => '',
        'items' => [
            [
                'description' => $item->name,
                'quantity' => '3.200',
                'unit' => 'm2',
                'unit_price' => '4.200',
                'stock_movement_id' => $movement->id,
                'base_quantity' => '8',
                'base_unit' => 'ROLL',
                'conversion_unit' => 'm2',
                'conversion_factor' => '400',
            ],
        ],
    ]);

    $this->post(route('invoices.store'), $payload)
        ->assertRedirect();

    $invoice = Invoice::query()->with('items.stockMovement')->firstOrFail();
    $line = $invoice->items->first();

    expect($invoice->delivery_note_no)->toBe('SCPY00016/23/12')
        ->and($invoice->customer_id)->toBe($customer->id)
        ->and($line->stock_movement_id)->toBe($movement->id)
        ->and($line->description)->toBe($item->name)
        ->and((float) $line->quantity)->toBe(3200.0)
        ->and($line->unit)->toBe('m2')
        ->and((float) $line->base_quantity)->toBe(8.0)
        ->and($line->base_unit)->toBe('ROLL')
        ->and($line->conversion_unit)->toBe('m2')
        ->and((float) $line->conversion_factor)->toBe(400.0)
        ->and((float) $line->line_total)->toBe(13440000.0)
        ->and((float) $invoice->dpp_amount)->toBe(12320000.0)
        ->and((float) $invoice->ppn_amount)->toBe(1478400.0)
        ->and((float) $invoice->total_amount)->toBe(14918400.0);

    // Stok tidak berkurang dua kali; cukup 8 ROLL yang sudah tercatat di mutasi keluar.
    expect($item->fresh()->current_stock)->toBe(12);

    $this->get(route('invoices.show', $invoice))
        ->assertOk()
        ->assertSee('No surat Jalan')
        ->assertSee('SCPY00016/23/12')
        ->assertSee('3.200')
        ->assertSee('12.320.000')
        ->assertSee('1.478.400')
        ->assertSee('14.918.400');

    // Referensi yang sama tidak bisa ditagih dua kali.
    $this->from(route('invoices.create'))
        ->post(route('invoices.store'), $payload)
        ->assertRedirect(route('invoices.create'))
        ->assertSessionHasErrors('items');

    expect(Invoice::query()->count())->toBe(1);

    // Mutasi yang sudah dipakai invoice tidak bisa dibatalkan.
    expect(fn () => app(StockService::class)->cancelMovement($movement, $superadmin->id, 'Salah input'))
        ->toThrow(ValidationException::class);

    expect($movement->fresh()->isCancelled())->toBeFalse();

    // Menghapus invoice melepas referensi sehingga bisa ditagih lagi.
    $this->delete(route('invoices.destroy', $invoice))->assertRedirect(route('invoices.index'));

    expect(InvoiceItem::query()->count())->toBe(0)
        ->and($movement->fresh()->invoiceItem)->toBeNull();

    $this->post(route('invoices.store'), $payload)->assertRedirect();

    $this->get(route('invoices.create'))
        ->assertOk()
        ->assertDontSee('option value="SCPY00016/23/12"', false);
});

test('invoice dari referensi bisa diedit dan diganti satuan jualnya', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $customer = Customer::query()->create([
        'name' => 'YUANXING TRADE INDONESIA',
        'npwp' => '1000 0000 0363 9379',
        'address' => 'TANGERANG',
    ]);

    $item = Item::query()->create([
        'sku' => 'GTNW150G',
        'name' => 'Geotextile Non Woven 150g 4m x 100m',
        'unit' => 'ROLL',
        'secondary_unit' => 'm2',
        'conversion_factor' => 400,
        'current_stock' => 20,
        'min_stock' => 5,
    ]);

    $movement = app(StockService::class)->recordMovement([
        'item_id' => $item->id,
        'customer_id' => $customer->id,
        'type' => StockMovement::TYPE_OUT,
        'quantity' => 8,
        'reference_no' => 'SCPY00017/23/12',
        'idempotency_key' => 'test-reference-invoice-2',
        'moved_at' => '2026-12-23 12:00:00',
    ]);

    $invoice = app(InvoiceService::class)->create(invoiceTestPayload([
        'invoice_date' => '2026-12-23',
        'customer_id' => $customer->id,
        'customer_name' => $customer->name,
        'customer_npwp' => $customer->npwp,
        'customer_address' => $customer->address,
        'delivery_note_no' => '',
        'items' => [
            [
                'description' => $item->name,
                'quantity' => '8',
                'unit' => 'ROLL',
                'unit_price' => '1680000',
                'stock_movement_id' => $movement->id,
                'base_quantity' => '8',
                'base_unit' => 'ROLL',
                'conversion_unit' => 'm2',
                'conversion_factor' => '400',
            ],
        ],
    ]));

    expect($invoice->delivery_note_no)->toBe('SCPY00017/23/12')
        ->and((float) $invoice->total_amount)->toBe(14918400.0);

    $this->get(route('invoices.edit', $invoice))
        ->assertOk()
        ->assertSee('Satuan jual')
        ->assertSee('ROLL (satuan stok)')
        ->assertSee('m2 (konversi)')
        ->assertSee('data-base-quantity="8"', false)
        ->assertSee('data-conversion-factor="400"', false);

    // Simpan ulang dengan referensi yang sama dan konversi ke m2 tidak dianggap duplikat.
    $this->put(route('invoices.update', $invoice), invoiceTestPayload([
        'invoice_date' => '2026-12-23',
        'customer_id' => $customer->id,
        'customer_name' => $customer->name,
        'customer_npwp' => $customer->npwp,
        'customer_address' => $customer->address,
        'delivery_note_no' => '',
        'items' => [
            [
                'description' => $item->name,
                'quantity' => '3.200',
                'unit' => 'm2',
                'unit_price' => '4.200',
                'stock_movement_id' => $movement->id,
                'base_quantity' => '8',
                'base_unit' => 'ROLL',
                'conversion_unit' => 'm2',
                'conversion_factor' => '400',
            ],
        ],
    ]))->assertRedirect(route('invoices.show', $invoice));

    $invoice->refresh()->load('items');

    expect($invoice->delivery_note_no)->toBe('SCPY00017/23/12')
        ->and($invoice->items)->toHaveCount(1)
        ->and($invoice->items->first()->stock_movement_id)->toBe($movement->id)
        ->and((float) $invoice->items->first()->quantity)->toBe(3200.0)
        ->and($invoice->items->first()->unit)->toBe('m2')
        ->and((float) $invoice->total_amount)->toBe(14918400.0);

    // Referensi yang sudah ditagih tidak muncul lagi di pilihan.
    $this->get(route('invoices.create'))
        ->assertOk()
        ->assertDontSee('option value="SCPY00017/23/12"', false);
});

test('referensi nonaktif, sudah ditagih, atau customer berbeda ditolak', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $customerA = Customer::query()->create(['name' => 'CUSTOMER A', 'npwp' => '1', 'address' => 'A']);
    $customerB = Customer::query()->create(['name' => 'CUSTOMER B', 'npwp' => '2', 'address' => 'B']);

    $item = Item::query()->create([
        'sku' => 'ITEM-1',
        'name' => 'Barang Uji',
        'unit' => 'ROLL',
        'secondary_unit' => 'm2',
        'conversion_factor' => 400,
        'current_stock' => 20,
        'min_stock' => 0,
    ]);

    $movement = app(StockService::class)->recordMovement([
        'item_id' => $item->id,
        'customer_id' => $customerA->id,
        'type' => StockMovement::TYPE_OUT,
        'quantity' => 2,
        'reference_no' => 'SCPY00018/23/12',
        'idempotency_key' => 'test-reference-invoice-3',
        'moved_at' => '2026-12-23 13:00:00',
    ]);

    // Customer invoice tidak sama dengan customer pada surat jalan.
    $this->from(route('invoices.create'))
        ->post(route('invoices.store'), invoiceTestPayload([
            'customer_id' => $customerB->id,
            'customer_name' => $customerB->name,
            'items' => [
                [
                    'description' => $item->name,
                    'quantity' => '2',
                    'unit' => 'ROLL',
                    'unit_price' => '100.000',
                    'stock_movement_id' => $movement->id,
                ],
            ],
        ]))
        ->assertRedirect(route('invoices.create'))
        ->assertSessionHasErrors('items');

    // Qty yang tidak sesuai hasil konversi referensi ditolak.
    $this->from(route('invoices.create'))
        ->post(route('invoices.store'), invoiceTestPayload([
            'customer_id' => $customerA->id,
            'customer_name' => $customerA->name,
            'items' => [
                [
                    'description' => $item->name,
                    'quantity' => '100',
                    'unit' => 'm2',
                    'unit_price' => '4.200',
                    'stock_movement_id' => $movement->id,
                ],
            ],
        ]))
        ->assertRedirect(route('invoices.create'))
        ->assertSessionHasErrors('items');

    // Referensi yang sudah dibatalkan tidak bisa dipilih.
    app(StockService::class)->cancelMovement($movement, auth()->id(), 'Salah catat');

    $this->get(route('invoices.create', ['reference' => 'SCPY00018/23/12']))
        ->assertOk()
        ->assertSee('bukan pengiriman aktif');

    $this->from(route('invoices.create'))
        ->post(route('invoices.store'), invoiceTestPayload([
            'customer_id' => $customerA->id,
            'customer_name' => $customerA->name,
            'items' => [
                [
                    'description' => $item->name,
                    'quantity' => '2',
                    'unit' => 'ROLL',
                    'unit_price' => '100.000',
                    'stock_movement_id' => $movement->id,
                ],
            ],
        ]))
        ->assertRedirect(route('invoices.create'))
        ->assertSessionHasErrors('items');

    expect(Invoice::query()->count())->toBe(0);
});

test('master barang dapat menyimpan satuan konversi dan nilai konversi', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $item = Item::query()->create([
        'sku' => 'GTW-CONV',
        'name' => 'Geotextile 4m x 100m',
        'unit' => 'ROLL',
        'current_stock' => 0,
        'min_stock' => 0,
    ]);

    $this->put(route('items.update', $item), [
        'sku' => 'GTW-CONV',
        'name' => 'Geotextile 4m x 100m',
        'unit' => 'ROLL',
        'secondary_unit' => 'm2',
        'conversion_factor' => '400',
        'min_stock' => '0',
    ])->assertRedirect(route('items.index'));

    $item->refresh();

    expect($item->secondary_unit)->toBe('m2')
        ->and((float) $item->conversion_factor)->toBe(400.0);

    $this->put(route('items.update', $item), [
        'sku' => 'GTW-CONV',
        'name' => 'Geotextile 4m x 100m',
        'unit' => 'ROLL',
        'secondary_unit' => 'm2',
        'conversion_factor' => '',
        'min_stock' => '0',
    ])->assertSessionHasErrors('conversion_factor');
});

test('rekening penerimaan BCA dan BNI dapat dipilih dan tercetak di sebelah tanda tangan', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->get(route('invoices.create'))
        ->assertOk()
        ->assertSee('Rekening Penerimaan')
        ->assertSee('492 3000049')
        ->assertSee('6688558822')
        ->assertSee('BCA')
        ->assertSee('BNI');

    $this->post(route('invoices.store'), invoiceTestPayload([
        'bank_code' => 'bni',
    ]))->assertRedirect();

    $invoice = Invoice::query()->firstOrFail();

    expect($invoice->bank_code)->toBe('bni');

    $this->get(route('invoices.show', $invoice))
        ->assertOk()
        ->assertSee('6688558822')
        ->assertSee('PT. SAN CHUAN PACKING INDONESIA')
        ->assertSee('BNI')
        ->assertDontSee('492 3000049')
        ->assertSee('Hormat Kami,');

    $this->get(route('invoices.edit', $invoice))
        ->assertOk()
        ->assertSee('Rekening Penerimaan')
        ->assertSee('6688558822');

    $this->put(route('invoices.update', $invoice), invoiceTestPayload([
        'bank_code' => 'bca',
    ]))->assertRedirect(route('invoices.show', $invoice));

    $invoice->refresh();

    expect($invoice->bank_code)->toBe('bca');

    $this->get(route('invoices.show', $invoice))
        ->assertOk()
        ->assertSee('492 3000049')
        ->assertSee('BCA')
        ->assertDontSee('6688558822');
});

test('terbilang dan format angka Indonesia dihitung dengan benar', function () {
    expect(Terbilang::toRupiah(9324000))->toBe('Sembilan Juta Tiga Ratus Dua Puluh Empat Ribu Rupiah')
        ->and(Terbilang::toRupiah(0))->toBe('Nol Rupiah')
        ->and(Terbilang::toRupiah(1000))->toBe('Seribu Rupiah')
        ->and(Terbilang::toRupiah(1000000))->toBe('Satu Juta Rupiah')
        ->and(Terbilang::toRupiah(6383.33))->toBe('Enam Ribu Tiga Ratus Delapan Puluh Tiga Rupiah');

    expect(NumberInput::normalize('4.200'))->toBe('4200')
        ->and(NumberInput::normalize('4.200,50'))->toBe('4200.50')
        ->and(NumberInput::normalize('1,5'))->toBe('1.5')
        ->and(NumberInput::normalize('abc'))->toBe('abc')
        ->and(NumberInput::format('8400000.00', 2))->toBe('8.400.000')
        ->and(NumberInput::format('1.500', 3))->toBe('1,5');
});
