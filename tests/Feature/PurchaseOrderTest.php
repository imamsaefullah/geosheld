<?php

use App\Models\Invoice;
use App\Models\ProformaInvoice;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use App\Services\FeatureAccess;
use App\Services\PurchaseOrderService;
use Database\Seeders\FeatureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(FeatureSeeder::class);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function purchaseOrderTestPayload(array $overrides = []): array
{
    $items = $overrides['items'] ?? [
        [
            'description' => 'Woven Geotextile 200 gsm',
            'quantity' => '3200',
            'unit' => 'm2',
            'unit_price' => '4200',
        ],
    ];

    unset($overrides['items']);

    return array_merge([
        'po_no' => '',
        'po_date' => '2026-12-25',
        'customer_id' => null,
        'customer_name' => 'YUANXING TRADE INDONESIA',
        'customer_npwp' => '50.616.812.9-451.000',
        'customer_address' => "RUKO MAISONATTE BLOK W 05/93,\nKAB. TANGERANG BANTEN",
        'ppn_rate' => '12',
        'signer_name' => 'CHEN DAXI',
        'notes' => 'Harga sudah termasuk PPN.',
    ], $overrides, ['items' => $items]);
}

test('PO dapat dibuat dengan nomor otomatis, tampil di tab PO, dan dapat dicetak', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->get(route('invoices.index', ['tab' => 'po']))
        ->assertOk()
        ->assertSee('Rekap PO Masuk')
        ->assertSee('Tambah PO Masuk')
        ->assertSee('Rekap PO Masuk')
        ->assertSee('Daftar Rekap PO Masuk');

    $this->get(route('purchase-orders.create'))
        ->assertOk()
        ->assertSee('Tambah Rekap PO Masuk');

    $response = $this->post(route('purchase-orders.store'), purchaseOrderTestPayload());

    $po = PurchaseOrder::query()->with('items')->firstOrFail();

    $response->assertRedirect(route('purchase-orders.show', $po))
        ->assertSessionHas('success');

    expect($po->po_no)->toBe('001/PO/SCPD/XII/2026')
        ->and($po->po_date->format('Y-m-d'))->toBe('2026-12-25')
        ->and($po->customer_name)->toBe('YUANXING TRADE INDONESIA')
        ->and((float) $po->subtotal)->toBe(13440000.0)
        ->and((float) $po->dpp_amount)->toBe(12320000.0)
        ->and((float) $po->ppn_amount)->toBe(1478400.0)
        ->and((float) $po->total_amount)->toBe(14918400.0)
        ->and($po->items)->toHaveCount(1)
        ->and((float) $po->items->first()->line_total)->toBe(13440000.0);

    $this->get(route('purchase-orders.show', $po))
        ->assertOk()
        ->assertSee('REKAP PO MASUK')
        ->assertSee('001/PO/SCPD/XII/2026')
        ->assertSee('images/invoice-header.jpg', false)
        ->assertSee('14.918.400')
        ->assertSee('Buat PI dari PO Masuk')
        ->assertSee('Buat Invoice dari PO Masuk')
        ->assertSee('Belum ada PI dari PO masuk ini.')
        ->assertSee('Belum ada Invoice dari PO masuk ini.');

    $this->get(route('invoices.index', ['tab' => 'po', 'q' => 'YUANXING']))
        ->assertOk()
        ->assertSee('001/PO/SCPD/XII/2026')
        ->assertSee('14.918.400');
});

test('PO dapat diubah sebelum ada dokumen dan terkunci setelah PI dibuat dari PO', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $po = app(PurchaseOrderService::class)->create(purchaseOrderTestPayload());

    $this->get(route('purchase-orders.edit', $po))
        ->assertOk()
        ->assertSee('Edit Rekap PO Masuk');

    $this->put(route('purchase-orders.update', $po), purchaseOrderTestPayload([
        'po_no' => '',
        'ppn_rate' => '11',
        'notes' => 'Revisi PO',
    ]))->assertRedirect(route('purchase-orders.show', $po));

    $po->refresh();
    expect($po->po_no)->toBe('001/PO/SCPD/XII/2026')
        ->and($po->notes)->toBe('Revisi PO')
        ->and((float) $po->ppn_rate)->toBe(11.0)
        ->and((float) $po->total_amount)->toBe(14795200.0);

    // Prefill PI dari PO.
    $this->get(route('proforma-invoices.create', ['po' => $po->id]))
        ->assertOk()
        ->assertSee('PI dibuat dari PO Masuk '.$po->po_no)
        ->assertSee('YUANXING TRADE INDONESIA')
        ->assertSee('Woven Geotextile 200 gsm')
        ->assertSee('name="purchase_order_id" value="'.$po->id.'"', false);

    $this->post(route('proforma-invoices.store'), [
        'purchase_order_id' => $po->id,
        'pi_no' => '',
        'pi_date' => '2026-12-25',
        'customer_id' => null,
        'customer_name' => 'YUANXING TRADE INDONESIA',
        'customer_npwp' => '50.616.812.9-451.000',
        'customer_address' => 'Tangerang',
        'po_no' => '',
        'ppn_rate' => '12',
        'dp_percent' => '30',
        'tax_invoice_mode' => ProformaInvoice::TAX_MODE_SPLIT,
        'signer_name' => 'CHEN DAXI',
        'bank_code' => 'bca',
        'notes' => '',
        'items' => [[
            'description' => 'Woven Geotextile 200 gsm',
            'quantity' => '3200',
            'unit' => 'm2',
            'unit_price' => '4200',
        ]],
    ])->assertRedirect();

    $pi = ProformaInvoice::query()->firstOrFail();

    expect($pi->purchase_order_id)->toBe($po->id)
        ->and($pi->po_no)->toBe($po->po_no)
        ->and((float) $pi->total_amount)->toBe(14918400.0);

    $this->get(route('proforma-invoices.show', $pi))
        ->assertOk()
        ->assertSee($po->po_no);

    // PO terkunci setelah memiliki PI.
    $this->get(route('purchase-orders.edit', $po))
        ->assertRedirect(route('purchase-orders.show', $po))
        ->assertSessionHas('error');

    $this->from(route('purchase-orders.show', $po))
        ->put(route('purchase-orders.update', $po), purchaseOrderTestPayload(['pi_no' => 'X']))
        ->assertSessionHasErrors('po_no');

    $this->from(route('purchase-orders.show', $po))
        ->delete(route('purchase-orders.destroy', $po))
        ->assertSessionHasErrors('po_no');

    expect(PurchaseOrder::query()->find($po->id))->not->toBeNull();

    $this->get(route('purchase-orders.show', $po))
        ->assertOk()
        ->assertSee($pi->pi_no)
        ->assertSee('terkunci');
});

test('Invoice dapat dibuat langsung dari PO dan PO tetap menyimpan tautan', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $po = app(PurchaseOrderService::class)->create(purchaseOrderTestPayload());

    $this->get(route('invoices.create', ['po' => $po->id]))
        ->assertOk()
        ->assertSee('Invoice dibuat dari PO Masuk '.$po->po_no)
        ->assertSee('Woven Geotextile 200 gsm');

    $this->post(route('invoices.store'), [
        'purchase_order_id' => $po->id,
        'invoice_no' => '',
        'invoice_date' => '2026-12-25',
        'customer_id' => null,
        'customer_name' => 'YUANXING TRADE INDONESIA',
        'customer_npwp' => '50.616.812.9-451.000',
        'customer_address' => 'Tangerang',
        'po_no' => $po->po_no,
        'pi_no' => '',
        'delivery_note_no' => '',
        'ppn_rate' => '12',
        'signer_name' => 'CHEN DAXI',
        'bank_code' => 'bca',
        'payment_status' => Invoice::PAYMENT_UNPAID,
        'paid_at' => '',
        'items' => [[
            'description' => 'Woven Geotextile 200 gsm',
            'quantity' => '3200',
            'unit' => 'm2',
            'unit_price' => '4200',
        ]],
    ])->assertRedirect();

    $invoice = Invoice::query()->with('purchaseOrder')->firstOrFail();

    expect($invoice->purchase_order_id)->toBe($po->id)
        ->and($invoice->purchaseOrder?->id)->toBe($po->id)
        ->and($invoice->po_no)->toBe($po->po_no)
        ->and($invoice->invoice_type)->toBe(Invoice::TYPE_FULL)
        ->and((float) $invoice->total_amount)->toBe(14918400.0);

    $this->get(route('purchase-orders.show', $po))
        ->assertOk()
        ->assertSee($invoice->invoice_no);
});

test('PO mengikuti checklist fitur admin', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create();

    $po = app(PurchaseOrderService::class)->create(purchaseOrderTestPayload());

    $this->actingAs($admin);

    $this->get(route('invoices.index', ['tab' => 'po']))->assertForbidden();
    $this->get(route('purchase-orders.show', $po))->assertForbidden();
    $this->get(route('purchase-orders.create'))->assertForbidden();
    $this->post(route('purchase-orders.store'), purchaseOrderTestPayload())->assertForbidden();

    app(FeatureAccess::class)->flush();

    $this->actingAs($superadmin)
        ->put(route('features.update'), ['user_id' => $admin->id, 'features' => ['invoices.view']])
        ->assertRedirect();

    $this->actingAs($admin);

    $this->get(route('invoices.index', ['tab' => 'po']))->assertOk()->assertSee($po->po_no);
    $this->get(route('purchase-orders.show', $po))->assertOk();

    $this->get(route('purchase-orders.create'))->assertForbidden();
    $this->get(route('purchase-orders.edit', $po))->assertForbidden();
    $this->post(route('purchase-orders.store'), purchaseOrderTestPayload())->assertForbidden();
    $this->put(route('purchase-orders.update', $po), purchaseOrderTestPayload())->assertForbidden();
    $this->delete(route('purchase-orders.destroy', $po))->assertForbidden();

    app(FeatureAccess::class)->flush();

    $this->actingAs($superadmin)
        ->put(route('features.update'), ['user_id' => $admin->id, 'features' => ['invoices.manage']])
        ->assertRedirect();

    $this->actingAs($admin);

    $this->get(route('purchase-orders.create'))->assertOk();
});

test('PO menolak data wajib yang kosong dan nomor PO berurutan per bulan', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->from(route('purchase-orders.create'))
        ->post(route('purchase-orders.store'), purchaseOrderTestPayload([
            'customer_name' => '',
            'items' => [['description' => '', 'quantity' => '0', 'unit' => '', 'unit_price' => '-1']],
        ]))
        ->assertRedirect(route('purchase-orders.create'))
        ->assertSessionHasErrors([
            'customer_name',
            'items.0.description',
            'items.0.quantity',
            'items.0.unit',
            'items.0.unit_price',
        ]);

    expect(PurchaseOrder::query()->count())->toBe(0);

    $service = app(PurchaseOrderService::class);

    expect($service->previewNextNumber('2026-12-25'))->toBe('001/PO/SCPD/XII/2026');

    $first = $service->create(purchaseOrderTestPayload(['po_date' => '2026-12-25']));
    $second = $service->create(purchaseOrderTestPayload(['po_date' => '2026-12-26']));
    $third = $service->create(purchaseOrderTestPayload(['po_date' => '2027-01-02']));

    expect($first->po_no)->toBe('001/PO/SCPD/XII/2026')
        ->and($second->po_no)->toBe('002/PO/SCPD/XII/2026')
        ->and($third->po_no)->toBe('001/PO/SCPD/I/2027');
});

test('PO menyimpan presisi harga satuan untuk perhitungan meski tampilan dua desimal', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->post(route('purchase-orders.store'), purchaseOrderTestPayload([
        'items' => [[
            'description' => 'GEOTEXTILE WOVEN 250Gram UK. 4X150M',
            'quantity' => '376',
            'unit' => 'roll',
            'unit_price' => '5.120.720,720720',
        ]],
    ]))->assertRedirect();

    $po = PurchaseOrder::query()->with('items')->firstOrFail();
    $item = $po->items->firstOrFail();

    expect((float) $item->unit_price)->toBe(5120720.72072)
        ->and((float) $item->line_total)->toBe(1925390990.99)
        ->and((float) $po->subtotal)->toBe(1925390990.99)
        ->and((float) $po->dpp_amount)->toBe(1764941741.74)
        ->and((float) $po->ppn_amount)->toBe(211793009.01)
        ->and((float) $po->total_amount)->toBe(2137184000.0);

    $this->get(route('purchase-orders.edit', $po))
        ->assertOk()
        ->assertSee('1.925.390.990,99')
        ->assertSee('2.137.184.000')
        ->assertSee('data-raw-value="5120720.72072"', false)
        ->assertSee('value="376"', false)
        ->assertSee('value="5.120.720,72"', false)
        ->assertDontSee('value="376.000"', false);
});

test('PO dapat dihapus jika belum ada dokumen turunan', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $po = app(PurchaseOrderService::class)->create(purchaseOrderTestPayload());

    $this->delete(route('purchase-orders.destroy', $po))
        ->assertRedirect(route('invoices.index', ['tab' => 'po']));

    expect(PurchaseOrder::query()->find($po->id))->toBeNull()
        ->and(PurchaseOrderItem::query()->count())->toBe(0);
});
