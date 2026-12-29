<?php

use App\Models\Invoice;
use App\Models\Item;
use App\Models\ProformaInvoice;
use App\Models\ProformaInvoiceItem;
use App\Models\StockMovement;
use App\Models\TaxInvoice;
use App\Models\User;
use App\Services\FeatureAccess;
use App\Services\InvoiceService;
use App\Services\ProformaInvoiceService;
use App\Services\TaxInvoiceService;
use Database\Seeders\FeatureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(FeatureSeeder::class);
});

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function proformaTestPayload(array $overrides = []): array
{
    $items = $overrides['items'] ?? [
        [
            'description' => 'Geotextile Non Woven 150g',
            'quantity' => '3200',
            'unit' => 'm2',
            'unit_price' => '4200',
        ],
    ];

    unset($overrides['items']);

    return array_merge([
        'pi_no' => '',
        'pi_date' => '2026-12-25',
        'customer_id' => null,
        'customer_name' => 'YUANXING TRADE INDONESIA',
        'customer_npwp' => '50.616.812.9-451.000',
        'customer_address' => "RUKO MAISONATTE BLOK W 05/93,\nKAB. TANGERANG BANTEN",
        'po_no' => 'PO-100',
        'ppn_rate' => '12',
        'dp_percent' => '30',
        'tax_invoice_mode' => ProformaInvoice::TAX_MODE_SPLIT,
        'signer_name' => 'CHEN DAXI',
        'bank_code' => 'bca',
        'notes' => 'Harga sudah termasuk PPN.',
    ], $overrides, ['items' => $items]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function piInvoicePayload(ProformaInvoice $pi, string $type, array $overrides = []): array
{
    $allocation = $pi->allocationFor($type);

    return array_merge([
        'proforma_invoice_id' => $pi->id,
        'invoice_type' => $type,
        'invoice_no' => '',
        'invoice_date' => '2026-12-25',
        'customer_id' => $pi->customer_id,
        'customer_name' => $pi->customer_name,
        'customer_npwp' => $pi->customer_npwp,
        'customer_address' => $pi->customer_address,
        'po_no' => $pi->po_no,
        'pi_no' => $pi->pi_no,
        'delivery_note_no' => '',
        'ppn_rate' => '12',
        'signer_name' => 'CHEN DAXI',
        'bank_code' => 'bca',
        'payment_status' => Invoice::PAYMENT_UNPAID,
        'paid_at' => '',
        'items' => [[
            'description' => $pi->invoiceSummaryDescription($type),
            'quantity' => '1',
            'unit' => $type === Invoice::TYPE_FULL ? $pi->items->first()->unit : 'paket',
            'unit_price' => $type === Invoice::TYPE_FULL ? (string) $pi->items->first()->unit_price : (string) $allocation['subtotal'],
        ]],
    ], $overrides);
}

test('PI dapat dibuat dengan nomor otomatis dan perhitungan DP bebas', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->get(route('proforma-invoices.create'))
        ->assertOk()
        ->assertSee('Buat Proforma Invoice (PI)');

    $response = $this->post(route('proforma-invoices.store'), proformaTestPayload());

    $pi = ProformaInvoice::query()->with('items')->firstOrFail();

    $response->assertRedirect(route('proforma-invoices.show', $pi))
        ->assertSessionHas('success');

    expect($pi->pi_no)->toBe('001/PI/SCPD/XII/2026')
        ->and($pi->pi_date->format('Y-m-d'))->toBe('2026-12-25')
        ->and($pi->customer_name)->toBe('YUANXING TRADE INDONESIA')
        ->and($pi->po_no)->toBe('PO-100')
        ->and((float) $pi->subtotal)->toBe(13440000.0)
        ->and((float) $pi->dpp_amount)->toBe(12320000.0)
        ->and((float) $pi->ppn_amount)->toBe(1478400.0)
        ->and((float) $pi->total_amount)->toBe(14918400.0)
        ->and((float) $pi->dp_percent)->toBe(30.0)
        ->and((float) $pi->dp_amount)->toBe(4475520.0)
        ->and((float) $pi->settlement_amount)->toBe(10442880.0)
        ->and($pi->tax_invoice_mode)->toBe(ProformaInvoice::TAX_MODE_SPLIT)
        ->and($pi->items)->toHaveCount(1)
        ->and((float) $pi->items->first()->line_total)->toBe(13440000.0);

    $this->get(route('proforma-invoices.show', $pi))
        ->assertOk()
        ->assertSee('PROFORMA INVOICE')
        ->assertSee('001/PI/SCPD/XII/2026')
        ->assertSee('images/invoice-header.jpg', false)
        ->assertSee('DP 30%')
        ->assertDontSee('PELUNASAN')
        ->assertDontSee('SISA PELUNASAN')
        ->assertSee('4.475.520')
        ->assertDontSee('10.442.880')
        ->assertSee('Cetak PI Pelunasan')
        ->assertSee(route('proforma-invoices.pelunasan.store', $pi), false);

    // PI Pelunasan belum ada sampai tombol Cetak PI Pelunasan ditekan.
    $this->get(route('proforma-invoices.pelunasan', $pi))
        ->assertRedirect(route('proforma-invoices.show', $pi))
        ->assertSessionHas('error');

    $this->get(route('invoices.index', ['tab' => 'pi']))
        ->assertOk()
        ->assertSee('Daftar Proforma Invoice (PI)')
        ->assertSee('Total 1 dokumen PI ditemukan.')
        ->assertSee('001/PI/SCPD/XII/2026')
        ->assertSee('PI DP 30%')
        ->assertDontSee('PI Pelunasan 70%')
        ->assertSee('Cetak PI DP')
        ->assertSee('Cetak PI Pelunasan')
        ->assertSee('PI (Proforma Invoice)');

    Carbon::setTestNow('2026-12-28 10:00:00');

    $this->post(route('proforma-invoices.pelunasan.store', $pi))
        ->assertRedirect()
        ->assertSessionHas('success');

    $pelunasan = ProformaInvoice::query()->where('parent_pi_id', $pi->id)->firstOrFail();

    expect($pelunasan->pi_no)->toBe('002/PI/SCPD/XII/2026')
        ->and($pelunasan->document_type)->toBe(ProformaInvoice::DOCUMENT_PELUNASAN)
        ->and($pelunasan->parent_pi_id)->toBe($pi->id)
        ->and($pelunasan->customer_name)->toBe($pi->customer_name)
        ->and($pelunasan->customer_npwp)->toBe($pi->customer_npwp)
        ->and($pelunasan->customer_address)->toBe($pi->customer_address)
        ->and($pelunasan->po_no)->toBe('PO-100')
        ->and((float) $pelunasan->subtotal)->toBe((float) $pi->subtotal)
        ->and((float) $pelunasan->dpp_amount)->toBe((float) $pi->dpp_amount)
        ->and((float) $pelunasan->ppn_amount)->toBe((float) $pi->ppn_amount)
        ->and((float) $pelunasan->total_amount)->toBe((float) $pi->total_amount)
        ->and((float) $pelunasan->dp_percent)->toBe((float) $pi->dp_percent)
        ->and((float) $pelunasan->dp_amount)->toBe((float) $pi->dp_amount)
        ->and((float) $pelunasan->settlement_amount)->toBe((float) $pi->settlement_amount)
        ->and($pelunasan->tax_invoice_mode)->toBe($pi->tax_invoice_mode)
        ->and($pelunasan->signer_name)->toBe($pi->signer_name)
        ->and($pelunasan->bank_code)->toBe($pi->bank_code)
        ->and($pelunasan->notes)->toBe($pi->notes)
        ->and($pelunasan->items)->toHaveCount(1)
        ->and($pelunasan->items->first()->description)->toBe('Geotextile Non Woven 150g')
        ->and((float) $pelunasan->items->first()->unit_price)->toBe(4200.0);

    $this->get(route('proforma-invoices.pelunasan', $pelunasan))
        ->assertOk()
        ->assertSee('PROFORMA INVOICE PELUNASAN')
        ->assertSee('002/PI/SCPD/XII/2026')
        ->assertSee('001/PI/SCPD/XII/2026')
        ->assertSee('Terbilang Pelunasan')
        ->assertSee('PELUNASAN')
        ->assertDontSee('SISA PELUNASAN')
        ->assertSee('10.442.880')
        ->assertSee('28/12/2026');

    // Klik ulang tombol tidak membuat dokumen ganda.
    $this->post(route('proforma-invoices.pelunasan.store', $pi))
        ->assertRedirect(route('proforma-invoices.pelunasan', $pelunasan))
        ->assertSessionHas('success');

    expect(ProformaInvoice::query()->where('parent_pi_id', $pi->id)->count())->toBe(1);

    $this->get(route('proforma-invoices.show', $pi))
        ->assertOk()
        ->assertSee('002/PI/SCPD/XII/2026')
        ->assertSee(route('proforma-invoices.pelunasan', $pelunasan), false);

    $this->get(route('invoices.index', ['tab' => 'pi']))
        ->assertOk()
        ->assertSee('Total 2 dokumen PI ditemukan.')
        ->assertSee('001/PI/SCPD/XII/2026')
        ->assertSee('002/PI/SCPD/XII/2026')
        ->assertSee('PI DP 30%')
        ->assertSee('PI Pelunasan 70%')
        ->assertSee('Cetak PI DP')
        ->assertSee('Cetak Pelunasan')
        ->assertSee(route('proforma-invoices.pelunasan', $pelunasan), false);
});

test('PI Pelunasan memakai nomor PI baru, dapat diubah dan dihapus tanpa mengubah PI induk atau stok', function () {
    Carbon::setTestNow('2026-12-28 10:00:00');
    $this->actingAs(User::factory()->superadmin()->create());

    $item = Item::query()->create([
        'sku' => 'PI-STOCK-1',
        'name' => 'Geotextile Uji PI',
        'unit' => 'm2',
        'current_stock' => 15,
        'min_stock' => 5,
    ]);
    $stockBefore = (float) $item->current_stock;

    $service = app(ProformaInvoiceService::class);
    $first = $service->create(proformaTestPayload(['pi_date' => '2026-12-25']));
    $second = $service->create(proformaTestPayload([
        'pi_date' => '2026-12-26',
        'customer_name' => 'PT CUSTOMER LAIN',
    ]));

    expect($first->pi_no)->toBe('001/PI/SCPD/XII/2026')
        ->and($second->pi_no)->toBe('002/PI/SCPD/XII/2026');

    $this->post(route('proforma-invoices.pelunasan.store', $first))
        ->assertRedirect();

    $child = ProformaInvoice::query()->where('parent_pi_id', $first->id)->firstOrFail();

    // Nomor PI Pelunasan diambil dari urutan bulanan setelah PI customer lain.
    expect($child->pi_no)->toBe('003/PI/SCPD/XII/2026')
        ->and($child->pi_no)->not->toBe($first->pi_no)
        ->and($child->pi_no)->not->toBe($second->pi_no)
        ->and($child->pi_date->format('Y-m-d'))->toBe('2026-12-28')
        ->and($child->document_type)->toBe(ProformaInvoice::DOCUMENT_PELUNASAN);

    // PI induk terkunci setelah memiliki PI Pelunasan.
    $this->get(route('proforma-invoices.edit', $first))
        ->assertRedirect(route('proforma-invoices.show', $first))
        ->assertSessionHas('error');

    $this->from(route('proforma-invoices.show', $first))
        ->put(route('proforma-invoices.update', $first), proformaTestPayload([
            'pi_no' => '',
            'po_no' => 'PO-BARU',
        ]))
        ->assertSessionHasErrors('pi_no');

    $this->from(route('proforma-invoices.show', $first))
        ->delete(route('proforma-invoices.destroy', $first))
        ->assertSessionHasErrors('pi_no');

    expect(ProformaInvoice::query()->find($first->id))->not->toBeNull();

    // PI Pelunasan dapat diubah seperti PI biasa.
    $this->get(route('proforma-invoices.edit', $child))
        ->assertOk()
        ->assertSee('Edit PI Pelunasan')
        ->assertSee('PI Pelunasan dari PI Induk 001/PI/SCPD/XII/2026');

    $this->put(route('proforma-invoices.update', $child), proformaTestPayload([
        'pi_no' => '',
        'pi_date' => '2026-12-28',
        'po_no' => 'PO-PELUNASAN',
    ]))->assertRedirect(route('proforma-invoices.pelunasan', $child));

    $child->refresh();
    $first->refresh();

    expect($child->po_no)->toBe('PO-PELUNASAN')
        ->and($child->pi_no)->toBe('003/PI/SCPD/XII/2026')
        ->and((float) $child->settlement_amount)->toBe((float) $first->settlement_amount)
        ->and($first->po_no)->toBe('PO-100');

    // PI Pelunasan tampil sebagai baris dokumen sendiri di menu PI.
    $this->get(route('invoices.index', ['tab' => 'pi']))
        ->assertOk()
        ->assertSee('Total 3 dokumen PI ditemukan.')
        ->assertSee($first->pi_no)
        ->assertSee($second->pi_no)
        ->assertSee($child->pi_no)
        ->assertSee('PI DP 30%')
        ->assertSee('PI Pelunasan 70%');

    // Menghapus PI Pelunasan tidak menghapus PI induk dan membuka kembali kunci PI induk.
    $this->delete(route('proforma-invoices.destroy', $child))
        ->assertRedirect(route('invoices.index', ['tab' => 'pi']));

    expect(ProformaInvoice::query()->find($child->id))->toBeNull()
        ->and(ProformaInvoice::query()->find($first->id))->not->toBeNull()
        ->and($first->fresh()->hasAnyDocuments())->toBeFalse();

    $this->get(route('proforma-invoices.edit', $first))->assertOk();

    expect((float) $item->fresh()->current_stock)->toBe($stockBefore)
        ->and(StockMovement::query()->count())->toBe(0);
});

test('PI Pelunasan tidak dapat ditagihkan langsung lewat Invoice atau Faktur Pajak', function () {
    Carbon::setTestNow('2026-12-28 10:00:00');
    $this->actingAs(User::factory()->superadmin()->create());

    $parent = app(ProformaInvoiceService::class)->create(proformaTestPayload());
    $child = app(ProformaInvoiceService::class)->createPelunasan($parent);

    $this->from(route('invoices.create', ['pi' => $child->id, 'type' => Invoice::TYPE_SETTLEMENT]))
        ->post(route('invoices.store'), piInvoicePayload($child, Invoice::TYPE_SETTLEMENT))
        ->assertSessionHasErrors('invoice_type');

    $this->from(route('tax-invoices.create', ['pi' => $child->id, 'type' => TaxInvoice::TYPE_SETTLEMENT]))
        ->post(route('tax-invoices.store'), [
            'proforma_invoice_id' => $child->id,
            'type' => TaxInvoice::TYPE_SETTLEMENT,
            'tax_invoice_no' => '010.000-26.00000099',
            'tax_invoice_date' => '2026-12-28',
        ])->assertSessionHasErrors('type');

    expect(Invoice::query()->count())->toBe(0)
        ->and(TaxInvoice::query()->count())->toBe(0);

    $this->get(route('tax-invoices.create', ['pi' => $child->id, 'type' => TaxInvoice::TYPE_SETTLEMENT]))
        ->assertRedirect(route('proforma-invoices.show', $child))
        ->assertSessionHas('error');

    // PI induk tetap dapat ditagihkan seperti biasa.
    $this->post(route('invoices.store'), piInvoicePayload($parent, Invoice::TYPE_DP))->assertRedirect();

    expect(Invoice::query()->count())->toBe(1);
});

test('DP bebas 50 persen dan mode FK full dapat disimpan', function () {
    $user = User::factory()->superadmin()->create();
    $this->actingAs($user);

    $this->post(route('proforma-invoices.store'), proformaTestPayload([
        'dp_percent' => '50',
        'tax_invoice_mode' => ProformaInvoice::TAX_MODE_FULL,
    ]))->assertRedirect();

    $pi = ProformaInvoice::query()->firstOrFail();

    expect((float) $pi->dp_percent)->toBe(50.0)
        ->and((float) $pi->dp_amount)->toBe(7459200.0)
        ->and((float) $pi->settlement_amount)->toBe(7459200.0)
        ->and($pi->tax_invoice_mode)->toBe(ProformaInvoice::TAX_MODE_FULL);

    $available = app(TaxInvoiceService::class)->availableTypes($pi);
    expect(array_column($available, 'type'))->toBe([TaxInvoice::TYPE_FULL]);

    $this->get(route('proforma-invoices.show', $pi))
        ->assertOk()
        ->assertSee('DP 50%')
        ->assertSee('Faktur Pajak Full');
});

test('PI dapat diubah sebelum ada dokumen dan terkunci setelah ada dokumen', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = app(ProformaInvoiceService::class)->create(proformaTestPayload());

    $this->get(route('proforma-invoices.edit', $pi))
        ->assertOk()
        ->assertSee('Edit Proforma Invoice');

    $this->put(route('proforma-invoices.update', $pi), proformaTestPayload([
        'pi_no' => '',
        'dp_percent' => '50',
        'po_no' => 'PO-200',
    ]))->assertRedirect(route('proforma-invoices.show', $pi));

    $pi->refresh();
    expect($pi->po_no)->toBe('PO-200')
        ->and((float) $pi->dp_percent)->toBe(50.0)
        ->and((float) $pi->dp_amount)->toBe(7459200.0)
        ->and($pi->pi_no)->toBe('001/PI/SCPD/XII/2026');

    app(InvoiceService::class)->create(piInvoicePayload($pi, Invoice::TYPE_DP));

    $this->get(route('proforma-invoices.edit', $pi))
        ->assertRedirect(route('proforma-invoices.show', $pi))
        ->assertSessionHas('error');

    $this->from(route('proforma-invoices.show', $pi))
        ->put(route('proforma-invoices.update', $pi), proformaTestPayload(['pi_no' => '', 'dp_percent' => '70']))
        ->assertSessionHasErrors('pi_no');

    $this->from(route('proforma-invoices.show', $pi))
        ->delete(route('proforma-invoices.destroy', $pi))
        ->assertSessionHasErrors('pi_no');

    expect(ProformaInvoice::query()->find($pi->id))->not->toBeNull();
});

test('PI dapat dihapus jika belum ada dokumen turunan', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = app(ProformaInvoiceService::class)->create(proformaTestPayload());

    $this->delete(route('proforma-invoices.destroy', $pi))
        ->assertRedirect(route('invoices.index', ['tab' => 'pi']));

    expect(ProformaInvoice::query()->find($pi->id))->toBeNull()
        ->and(ProformaInvoiceItem::query()->count())->toBe(0);
});

test('Invoice DP dan Invoice Pelunasan dari PI membagi nilai proporsional tanpa mengurangi stok', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = app(ProformaInvoiceService::class)->create(proformaTestPayload(['customer_npwp' => '50.616.812.9-451.000']));

    $this->get(route('invoices.create', ['pi' => $pi->id, 'type' => Invoice::TYPE_DP]))
        ->assertOk()
        ->assertSee('Invoice dari PI '.$pi->pi_no)
        ->assertSee('Invoice DP');

    $this->post(route('invoices.store'), piInvoicePayload($pi, Invoice::TYPE_DP))
        ->assertRedirect();

    $dp = Invoice::query()->where('invoice_type', Invoice::TYPE_DP)->with('items')->firstOrFail();

    expect($dp->proforma_invoice_id)->toBe($pi->id)
        ->and($dp->pi_no)->toBe($pi->pi_no)
        ->and($dp->invoice_no)->toBe('001/INV/SCPD/XII/2026')
        ->and((float) $dp->term_percent)->toBe(30.0)
        ->and((float) $dp->subtotal)->toBe(4032000.0)
        ->and((float) $dp->dpp_amount)->toBe(3696000.0)
        ->and((float) $dp->ppn_amount)->toBe(443520.0)
        ->and((float) $dp->total_amount)->toBe(4475520.0)
        ->and($dp->payment_status)->toBe(Invoice::PAYMENT_UNPAID)
        ->and($dp->items)->toHaveCount(1)
        ->and($dp->items->first()->stock_movement_id)->toBeNull();

    $this->get(route('invoices.show', $dp))
        ->assertOk()
        ->assertSee('INVOICE DP')
        ->assertSee('Konteks PI '.$pi->pi_no)
        ->assertSee('4.475.520');

    // Invoice DP kedua untuk PI yang sama ditolak.
    $this->from(route('invoices.create', ['pi' => $pi->id, 'type' => Invoice::TYPE_DP]))
        ->post(route('invoices.store'), piInvoicePayload($pi, Invoice::TYPE_DP))
        ->assertSessionHasErrors('invoice_type');

    $this->post(route('invoices.store'), piInvoicePayload($pi, Invoice::TYPE_SETTLEMENT))
        ->assertRedirect();

    $settlement = Invoice::query()->where('invoice_type', Invoice::TYPE_SETTLEMENT)->with('items')->firstOrFail();

    expect($settlement->proforma_invoice_id)->toBe($pi->id)
        ->and($settlement->invoice_no)->toBe('002/INV/SCPD/XII/2026')
        ->and((float) $settlement->term_percent)->toBe(70.0)
        ->and((float) $settlement->subtotal)->toBe(9408000.0)
        ->and((float) $settlement->dpp_amount)->toBe(8624000.0)
        ->and((float) $settlement->ppn_amount)->toBe(1034880.0)
        ->and((float) $settlement->total_amount)->toBe(10442880.0)
        ->and($settlement->items)->toHaveCount(1)
        ->and($settlement->items->first()->stock_movement_id)->toBeNull();

    expect(round((float) $dp->total_amount + (float) $settlement->total_amount, 2))
        ->toBe((float) $pi->total_amount);

    $this->get(route('invoices.show', $settlement))
        ->assertOk()
        ->assertSee('INVOICE PELUNASAN')
        ->assertSee('Total PI Rp 14.918.400')
        ->assertSee('DP 30%')
        ->assertSee('10.442.880')
        ->assertSee('Geotextile Non Woven 150g');

    // Pelunasan kedua ditolak.
    $this->from(route('invoices.create', ['pi' => $pi->id, 'type' => Invoice::TYPE_SETTLEMENT]))
        ->post(route('invoices.store'), piInvoicePayload($pi, Invoice::TYPE_SETTLEMENT))
        ->assertSessionHasErrors('invoice_type');

    // Invoice Penuh ditolak karena PI sudah memiliki dokumen.
    $this->from(route('invoices.create', ['pi' => $pi->id, 'type' => Invoice::TYPE_FULL]))
        ->post(route('invoices.store'), piInvoicePayload($pi, Invoice::TYPE_FULL))
        ->assertSessionHasErrors('invoice_type');
});

test('Invoice Penuh dari PI menyalin barang dan total PI', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = app(ProformaInvoiceService::class)->create(proformaTestPayload());

    $payload = piInvoicePayload($pi, Invoice::TYPE_FULL, [
        'items' => [[
            'description' => 'Geotextile Non Woven 150g',
            'quantity' => '3200',
            'unit' => 'm2',
            'unit_price' => '4200',
        ]],
    ]);

    $this->post(route('invoices.store'), $payload)->assertRedirect();

    $invoice = Invoice::query()->with('items')->firstOrFail();

    expect($invoice->proforma_invoice_id)->toBe($pi->id)
        ->and($invoice->invoice_type)->toBe(Invoice::TYPE_FULL)
        ->and((float) $invoice->subtotal)->toBe(13440000.0)
        ->and((float) $invoice->dpp_amount)->toBe(12320000.0)
        ->and((float) $invoice->ppn_amount)->toBe(1478400.0)
        ->and((float) $invoice->total_amount)->toBe(14918400.0)
        ->and($invoice->items)->toHaveCount(1)
        ->and($invoice->items->first()->description)->toBe('Geotextile Non Woven 150g')
        ->and($invoice->items->first()->stock_movement_id)->toBeNull();
});

test('status pembayaran invoice dapat diubah lewat edit invoice', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = app(ProformaInvoiceService::class)->create(proformaTestPayload());
    $this->post(route('invoices.store'), piInvoicePayload($pi, Invoice::TYPE_DP))->assertRedirect();

    $invoice = Invoice::query()->firstOrFail();

    $this->put(route('invoices.update', $invoice), piInvoicePayload($pi, Invoice::TYPE_DP, [
        'invoice_no' => '',
        'invoice_date' => '2026-12-26',
        'payment_status' => Invoice::PAYMENT_PAID,
        'paid_at' => '2026-12-26',
    ]))->assertRedirect(route('invoices.show', $invoice));

    $invoice->refresh();

    expect($invoice->payment_status)->toBe(Invoice::PAYMENT_PAID)
        ->and($invoice->paid_at?->format('Y-m-d'))->toBe('2026-12-26')
        ->and((float) $invoice->total_amount)->toBe(4475520.0);
});

test('Faktur Pajak mode split dapat diterbitkan DP dan Pelunasan dengan atau tanpa Invoice', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = app(ProformaInvoiceService::class)->create(proformaTestPayload());
    $taxService = app(TaxInvoiceService::class);

    expect(array_column($taxService->availableTypes($pi), 'type'))
        ->toBe([TaxInvoice::TYPE_DP, TaxInvoice::TYPE_SETTLEMENT]);

    $this->get(route('tax-invoices.create', ['pi' => $pi->id, 'type' => TaxInvoice::TYPE_DP]))
        ->assertOk()
        ->assertSee('Faktur Pajak DP')
        ->assertSee('3.696.000')
        ->assertSee('443.520')
        ->assertSee('4.475.520');

    // FK DP terbit tanpa Invoice DP.
    $this->post(route('tax-invoices.store'), [
        'proforma_invoice_id' => $pi->id,
        'type' => TaxInvoice::TYPE_DP,
        'tax_invoice_no' => '010.000-26.00000001',
        'tax_invoice_date' => '2026-12-26',
        'customer_npwp' => '',
        'notes' => 'FK DP',
    ])->assertRedirect();

    $fkDp = TaxInvoice::query()->where('type', TaxInvoice::TYPE_DP)->firstOrFail();

    expect($fkDp->proforma_invoice_id)->toBe($pi->id)
        ->and($fkDp->invoice_id)->toBeNull()
        ->and($fkDp->tax_invoice_no)->toBe('010.000-26.00000001')
        ->and((float) $fkDp->dpp_amount)->toBe(3696000.0)
        ->and((float) $fkDp->ppn_amount)->toBe(443520.0)
        ->and((float) $fkDp->total_amount)->toBe(4475520.0)
        ->and($fkDp->customer_npwp)->toBe('50.616.812.9-451.000');

    // FK DP duplikat ditolak.
    $this->from(route('tax-invoices.create', ['pi' => $pi->id, 'type' => TaxInvoice::TYPE_DP]))
        ->post(route('tax-invoices.store'), [
            'proforma_invoice_id' => $pi->id,
            'type' => TaxInvoice::TYPE_DP,
            'tax_invoice_no' => '010.000-26.00000002',
            'tax_invoice_date' => '2026-12-26',
        ])->assertSessionHasErrors('type');

    // FK Full ditolak pada mode split.
    $this->from(route('tax-invoices.create', ['pi' => $pi->id, 'type' => TaxInvoice::TYPE_FULL]))
        ->post(route('tax-invoices.store'), [
            'proforma_invoice_id' => $pi->id,
            'type' => TaxInvoice::TYPE_FULL,
            'tax_invoice_no' => '010.000-26.00000003',
            'tax_invoice_date' => '2026-12-26',
        ])->assertSessionHasErrors('type');

    // Buat Invoice DP, lalu FK Pelunasan tertaut ke Invoice Pelunasan saat ada.
    $this->post(route('invoices.store'), piInvoicePayload($pi, Invoice::TYPE_DP))->assertRedirect();
    $this->post(route('invoices.store'), piInvoicePayload($pi, Invoice::TYPE_SETTLEMENT))->assertRedirect();
    $settlement = Invoice::query()->where('invoice_type', Invoice::TYPE_SETTLEMENT)->firstOrFail();

    $this->post(route('tax-invoices.store'), [
        'proforma_invoice_id' => $pi->id,
        'type' => TaxInvoice::TYPE_SETTLEMENT,
        'tax_invoice_no' => '010.000-26.00000004',
        'tax_invoice_date' => '2026-12-27',
        'notes' => '',
    ])->assertRedirect();

    $fkSettlement = TaxInvoice::query()->where('type', TaxInvoice::TYPE_SETTLEMENT)->firstOrFail();

    expect($fkSettlement->invoice_id)->toBe($settlement->id)
        ->and((float) $fkSettlement->dpp_amount)->toBe(8624000.0)
        ->and((float) $fkSettlement->ppn_amount)->toBe(1034880.0)
        ->and((float) $fkSettlement->total_amount)->toBe(10442880.0);

    $this->get(route('tax-invoices.show', $fkDp))
        ->assertOk()
        ->assertSee('FAKTUR PAJAK')
        ->assertSee('010.000-26.00000001')
        ->assertSee('Faktur Pajak DP')
        ->assertSee('4.475.520');

    $this->get(route('proforma-invoices.show', $pi))
        ->assertOk()
        ->assertSee('010.000-26.00000001')
        ->assertSee('010.000-26.00000004')
        ->assertDontSee('Terbitkan Faktur Pajak DP');

    // Nomor FK unik.
    $pi2 = app(ProformaInvoiceService::class)->create(proformaTestPayload(['pi_date' => '2026-12-28']));
    $this->from(route('tax-invoices.create', ['pi' => $pi2->id, 'type' => TaxInvoice::TYPE_DP]))
        ->post(route('tax-invoices.store'), [
            'proforma_invoice_id' => $pi2->id,
            'type' => TaxInvoice::TYPE_DP,
            'tax_invoice_no' => '010.000-26.00000001',
            'tax_invoice_date' => '2026-12-28',
        ])->assertSessionHasErrors('tax_invoice_no');
});

test('Faktur Pajak mode full hanya menerbitkan satu FK full dengan nilai total PI', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = app(ProformaInvoiceService::class)->create(proformaTestPayload([
        'tax_invoice_mode' => ProformaInvoice::TAX_MODE_FULL,
    ]));

    $this->from(route('tax-invoices.create', ['pi' => $pi->id, 'type' => TaxInvoice::TYPE_DP]))
        ->post(route('tax-invoices.store'), [
            'proforma_invoice_id' => $pi->id,
            'type' => TaxInvoice::TYPE_DP,
            'tax_invoice_no' => '010.000-26.00000010',
            'tax_invoice_date' => '2026-12-28',
        ])->assertSessionHasErrors('type');

    $this->post(route('tax-invoices.store'), [
        'proforma_invoice_id' => $pi->id,
        'type' => TaxInvoice::TYPE_FULL,
        'tax_invoice_no' => '010.000-26.00000011',
        'tax_invoice_date' => '2026-12-28',
    ])->assertRedirect();

    $fk = TaxInvoice::query()->firstOrFail();

    expect($fk->type)->toBe(TaxInvoice::TYPE_FULL)
        ->and((float) $fk->dpp_amount)->toBe(12320000.0)
        ->and((float) $fk->ppn_amount)->toBe(1478400.0)
        ->and((float) $fk->total_amount)->toBe(14918400.0);

    $this->from(route('proforma-invoices.show', $pi))
        ->post(route('tax-invoices.store'), [
            'proforma_invoice_id' => $pi->id,
            'type' => TaxInvoice::TYPE_FULL,
            'tax_invoice_no' => '010.000-26.00000012',
            'tax_invoice_date' => '2026-12-28',
        ])->assertSessionHasErrors('type');
});

test('Faktur Pajak dapat dihapus lalu diterbitkan ulang', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = app(ProformaInvoiceService::class)->create(proformaTestPayload());
    $fk = app(TaxInvoiceService::class)->create($pi, [
        'type' => TaxInvoice::TYPE_DP,
        'tax_invoice_no' => '010.000-26.00000020',
        'tax_invoice_date' => '2026-12-28',
    ]);

    $this->delete(route('tax-invoices.destroy', $fk))
        ->assertRedirect(route('proforma-invoices.show', $pi));

    expect(TaxInvoice::query()->find($fk->id))->toBeNull();

    $this->post(route('tax-invoices.store'), [
        'proforma_invoice_id' => $pi->id,
        'type' => TaxInvoice::TYPE_DP,
        'tax_invoice_no' => '010.000-26.00000021',
        'tax_invoice_date' => '2026-12-29',
    ])->assertRedirect();

    expect(TaxInvoice::query()->count())->toBe(1);
});

test('PI dan Faktur Pajak mengikuti checklist fitur admin', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create();

    $pi = app(ProformaInvoiceService::class)->create(proformaTestPayload());
    $fk = app(TaxInvoiceService::class)->create($pi, [
        'type' => TaxInvoice::TYPE_DP,
        'tax_invoice_no' => '010.000-26.00000030',
        'tax_invoice_date' => '2026-12-28',
    ]);

    $this->actingAs($admin);

    $this->get(route('invoices.index', ['tab' => 'pi']))->assertForbidden();
    $this->get(route('proforma-invoices.show', $pi))->assertForbidden();
    $this->get(route('tax-invoices.show', $fk))->assertForbidden();

    app(FeatureAccess::class)->flush();

    $this->actingAs($superadmin)
        ->put(route('features.update'), ['user_id' => $admin->id, 'features' => ['invoices.view']])
        ->assertRedirect();

    $this->actingAs($admin);

    $this->get(route('invoices.index', ['tab' => 'pi']))->assertOk()->assertSee($pi->pi_no);
    $this->get(route('proforma-invoices.show', $pi))->assertOk();
    $this->get(route('tax-invoices.show', $fk))->assertOk();

    $this->get(route('proforma-invoices.create'))->assertForbidden();
    $this->get(route('tax-invoices.create', ['pi' => $pi->id, 'type' => TaxInvoice::TYPE_SETTLEMENT]))->assertForbidden();
    $this->post(route('proforma-invoices.store'), proformaTestPayload())->assertForbidden();
    $this->post(route('tax-invoices.store'), [
        'proforma_invoice_id' => $pi->id,
        'type' => TaxInvoice::TYPE_SETTLEMENT,
        'tax_invoice_no' => '010.000-26.00000031',
        'tax_invoice_date' => '2026-12-28',
    ])->assertForbidden();
    $this->delete(route('tax-invoices.destroy', $fk))->assertForbidden();

    app(FeatureAccess::class)->flush();

    $this->actingAs($superadmin)
        ->put(route('features.update'), ['user_id' => $admin->id, 'features' => ['invoices.manage']])
        ->assertRedirect();

    $this->actingAs($admin);

    $this->get(route('proforma-invoices.create'))->assertOk();
});

test('PI menolak persentase DP di luar rentang dan validasi data wajib', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->from(route('proforma-invoices.create'))
        ->post(route('proforma-invoices.store'), proformaTestPayload([
            'customer_name' => '',
            'dp_percent' => '100',
            'items' => [['description' => '', 'quantity' => '0', 'unit' => '', 'unit_price' => '-1']],
        ]))
        ->assertRedirect(route('proforma-invoices.create'))
        ->assertSessionHasErrors([
            'customer_name',
            'dp_percent',
            'items.0.description',
            'items.0.quantity',
            'items.0.unit',
            'items.0.unit_price',
        ]);

    expect(ProformaInvoice::query()->count())->toBe(0);
});

test('nomor PI berurutan per bulan dan sisa pelunasan tidak mengalami selisih pembulatan', function () {
    $service = app(ProformaInvoiceService::class);

    expect($service->previewNextNumber('2026-12-25'))->toBe('001/PI/SCPD/XII/2026');

    $first = $service->create(proformaTestPayload(['pi_date' => '2026-12-25']));
    $second = $service->create(proformaTestPayload(['pi_date' => '2026-12-26']));
    $third = $service->create(proformaTestPayload(['pi_date' => '2027-01-02']));

    expect($first->pi_no)->toBe('001/PI/SCPD/XII/2026')
        ->and($second->pi_no)->toBe('002/PI/SCPD/XII/2026')
        ->and($third->pi_no)->toBe('001/PI/SCPD/I/2027');

    $odd = $service->create(proformaTestPayload([
        'dp_percent' => '33.33',
        'items' => [['description' => 'Barang', 'quantity' => '1', 'unit' => 'pcs', 'unit_price' => '1000']],
    ]));

    $dp = $odd->allocationFor(Invoice::TYPE_DP);
    $settlement = $odd->allocationFor(Invoice::TYPE_SETTLEMENT);

    expect(round($dp['total_amount'] + $settlement['total_amount'], 2))->toBe((float) $odd->total_amount)
        ->and(round((float) $odd->dp_amount + (float) $odd->settlement_amount, 2))->toBe((float) $odd->total_amount);
});

test('alokasi DP dan pelunasan PI tetap sama dengan nominal DP meski ada pembulatan sen', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = app(ProformaInvoiceService::class)->create(proformaTestPayload([
        'dp_percent' => '50',
        'items' => [[
            'description' => 'GEOTEXTILE WOVEN 250Gram UK. 4X150M',
            'quantity' => '376',
            'unit' => 'roll',
            'unit_price' => '5120720.720721',
        ]],
    ]));

    $dp = $pi->allocationFor(Invoice::TYPE_DP);
    $settlement = $pi->allocationFor(Invoice::TYPE_SETTLEMENT);

    expect((float) $pi->subtotal)->toBe(1925390990.99)
        ->and((float) $pi->total_amount)->toBe(2137184000.0)
        ->and((float) $pi->dp_amount)->toBe(1068592000.0)
        ->and((float) $pi->settlement_amount)->toBe(1068592000.0)
        ->and($dp['total_amount'])->toBe((float) $pi->dp_amount)
        ->and($settlement['total_amount'])->toBe((float) $pi->settlement_amount)
        ->and($settlement['total_amount'])->toBe($dp['total_amount'])
        ->and(round($dp['subtotal'] + $dp['ppn_amount'], 2))->toBe($dp['total_amount'])
        ->and(round($settlement['subtotal'] + $settlement['ppn_amount'], 2))->toBe($settlement['total_amount'])
        ->and(round($dp['total_amount'] + $settlement['total_amount'], 2))->toBe((float) $pi->total_amount);

    $pelunasan = app(ProformaInvoiceService::class)->createPelunasan($pi);

    expect((float) $pelunasan->settlement_amount)->toBe((float) $pi->dp_amount)
        ->and($pelunasan->pi_no)->not->toBe($pi->pi_no);

    $this->get(route('proforma-invoices.pelunasan', $pelunasan))
        ->assertOk()
        ->assertSee('1.068.592.000')
        ->assertDontSee('1.068.591.999,99');
});

test('service menolak perubahan PI yang sudah memiliki Faktur Pajak', function () {
    $pi = app(ProformaInvoiceService::class)->create(proformaTestPayload());

    app(TaxInvoiceService::class)->create($pi, [
        'type' => TaxInvoice::TYPE_DP,
        'tax_invoice_no' => '010.000-26.00000040',
        'tax_invoice_date' => '2026-12-28',
    ]);

    expect(fn () => app(ProformaInvoiceService::class)->update($pi, proformaTestPayload()))
        ->toThrow(ValidationException::class);
});

test('invoice lama tetap berjenis full dan belum bayar', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->post(route('invoices.store'), [
        'invoice_no' => '',
        'invoice_date' => '2026-12-21',
        'customer_id' => null,
        'customer_name' => 'PT. DAPENG MAOYI INDONESIA',
        'customer_npwp' => '50.616.812.9-451.000',
        'customer_address' => 'Tangerang',
        'po_no' => '',
        'pi_no' => 'PI-LAMA',
        'delivery_note_no' => '',
        'ppn_rate' => '12',
        'signer_name' => '',
        'items' => [[
            'description' => 'Geotextile Non Woven 150g',
            'quantity' => '2.000',
            'unit' => 'm2',
            'unit_price' => '4.200',
        ]],
    ])->assertRedirect();

    $invoice = Invoice::query()->firstOrFail();

    expect($invoice->invoice_type)->toBe(Invoice::TYPE_FULL)
        ->and($invoice->proforma_invoice_id)->toBeNull()
        ->and($invoice->payment_status)->toBe(Invoice::PAYMENT_UNPAID)
        ->and($invoice->pi_no)->toBe('PI-LAMA')
        ->and((float) $invoice->total_amount)->toBe(9324000.0);
});
