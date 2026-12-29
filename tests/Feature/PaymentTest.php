<?php

use App\Models\Invoice;
use App\Models\Item;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\ProformaInvoice;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\FeatureAccess;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\ProformaInvoiceService;
use Database\Seeders\FeatureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(FeatureSeeder::class);
});

/**
 * @param  array<string, mixed>  $overrides
 */
function paymentTestInvoice(array $overrides = []): Invoice
{
    $items = $overrides['items'] ?? [[
        'description' => 'Geotextile Non Woven 150g',
        'quantity' => '10',
        'unit' => 'm2',
        'unit_price' => '100000',
    ]];

    unset($overrides['items']);

    return app(InvoiceService::class)->create(array_merge([
        'invoice_date' => '2026-12-20',
        'customer_name' => 'PT Uji Pembayaran',
        'ppn_rate' => '12',
        'bank_code' => 'bni',
        'signer_name' => 'CHEN DAXI',
        'items' => $items,
    ], $overrides));
}

/**
 * @param  array<string, mixed>  $overrides
 */
function paymentTestPi(array $overrides = []): ProformaInvoice
{
    $items = $overrides['items'] ?? [[
        'description' => 'Geotextile Non Woven 150g',
        'quantity' => '3200',
        'unit' => 'm2',
        'unit_price' => '4200',
    ]];

    unset($overrides['items']);

    return app(ProformaInvoiceService::class)->create(array_merge([
        'pi_date' => '2026-12-20',
        'customer_name' => 'PT Uji Pembayaran',
        'ppn_rate' => '12',
        'dp_percent' => '30',
        'tax_invoice_mode' => ProformaInvoice::TAX_MODE_SPLIT,
        'bank_code' => 'bni',
        'signer_name' => 'CHEN DAXI',
        'items' => $items,
    ], $overrides));
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function paymentTestPayload(array $overrides = []): array
{
    return array_merge([
        'payment_no' => '',
        'payment_date' => '2026-12-21',
        'customer_id' => null,
        'customer_name' => 'PT Uji Pembayaran',
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'reference_no' => 'TRX-BNI-001',
        'amount' => '500.000',
        'note' => 'Cicilan pembayaran',
        'allocations' => [],
    ], $overrides);
}

test('pembayaran dapat dicatat sebelum invoice lalu dialokasikan', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->post(route('payments.store'), paymentTestPayload([
        'amount' => '1.500.000',
        'allocations' => [],
    ]))->assertRedirect();

    $payment = Payment::query()->firstOrFail();

    expect($payment->customer_name)->toBe('PT Uji Pembayaran')
        ->and((float) $payment->amount)->toBe(1500000.0)
        ->and($payment->allocatedAmount())->toBe(0.0)
        ->and($payment->remainingAmount())->toBe(1500000.0)
        ->and($payment->allocationStatusLabel())->toBe('Belum dialokasikan');

    $invoice = paymentTestInvoice();

    expect($invoice->payment_status)->toBe(Invoice::PAYMENT_UNPAID);

    $this->post(route('payments.allocations.store', $payment), [
        'target' => 'invoice:'.$invoice->id,
        'amount' => '1.110.000',
    ])->assertRedirect(route('payments.show', $payment))
        ->assertSessionHas('success');

    $payment->refresh()->load('allocations');
    $invoice->refresh();

    expect($invoice->payment_status)->toBe(Invoice::PAYMENT_PAID)
        ->and($invoice->paidAmount())->toBe(1110000.0)
        ->and($invoice->remainingAmount())->toBe(0.0)
        ->and($invoice->paid_at?->format('Y-m-d'))->toBe('2026-12-21')
        ->and($payment->allocatedAmount())->toBe(1110000.0)
        ->and($payment->remainingAmount())->toBe(390000.0)
        ->and($payment->allocationStatusLabel())->toBe('Teralokasi sebagian');

    $this->get(route('payments.show', $payment))
        ->assertOk()
        ->assertSee($payment->payment_no)
        ->assertSee('Invoice '.$invoice->invoice_no)
        ->assertSee('390.000');
});

test('pembayaran sebagian dan pelunasan memperbarui status invoice', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $invoice = paymentTestInvoice();

    $this->post(route('payments.store'), paymentTestPayload([
        'payment_date' => '2026-12-21',
        'amount' => '500.000',
        'allocations' => [
            ['target' => 'invoice:'.$invoice->id, 'amount' => '500.000'],
        ],
    ]))->assertRedirect();

    $firstPayment = Payment::query()->firstOrFail();
    $invoice->refresh();

    expect($invoice->payment_status)->toBe(Invoice::PAYMENT_PARTIAL)
        ->and($invoice->paid_at)->toBeNull()
        ->and($invoice->paidAmount())->toBe(500000.0)
        ->and($invoice->remainingAmount())->toBe(610000.0)
        ->and($invoice->paymentStatusLabel())->toBe('Dibayar Sebagian');

    $this->get(route('invoices.show', $invoice))
        ->assertOk()
        ->assertSee('Dibayar Sebagian')
        ->assertSee($firstPayment->payment_no);

    $this->post(route('payments.store'), paymentTestPayload([
        'payment_date' => '2026-12-25',
        'reference_no' => 'TRX-BNI-002',
        'amount' => '610.000',
        'allocations' => [
            ['target' => 'invoice:'.$invoice->id, 'amount' => '610.000'],
        ],
    ]))->assertRedirect();

    $invoice->refresh();

    expect($invoice->payment_status)->toBe(Invoice::PAYMENT_PAID)
        ->and($invoice->paidAmount())->toBe(1110000.0)
        ->and($invoice->remainingAmount())->toBe(0.0)
        ->and($invoice->paid_at?->format('Y-m-d'))->toBe('2026-12-25')
        ->and($invoice->paymentStatusLabel())->toBe('Lunas');

    $this->get(route('invoices.show', $invoice))
        ->assertOk()
        ->assertSee('Lunas');
});

test('satu pembayaran dapat dialokasikan ke beberapa invoice', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $invoiceA = paymentTestInvoice(['invoice_no' => 'INV-A-001', 'customer_name' => 'PT Alpha']);
    $invoiceB = paymentTestInvoice(['invoice_no' => 'INV-B-002', 'customer_name' => 'PT Beta']);

    $this->post(route('payments.store'), paymentTestPayload([
        'customer_name' => 'PT Alpha',
        'amount' => '1.500.000',
        'allocations' => [
            ['target' => 'invoice:'.$invoiceA->id, 'amount' => '700.000'],
            ['target' => 'invoice:'.$invoiceB->id, 'amount' => '800.000'],
        ],
    ]))->assertRedirect();

    $payment = Payment::query()->with('allocations')->firstOrFail();
    $invoiceA->refresh();
    $invoiceB->refresh();

    expect($payment->allocations)->toHaveCount(2)
        ->and($payment->allocatedAmount())->toBe(1500000.0)
        ->and($payment->isFullyAllocated())->toBeTrue()
        ->and($invoiceA->payment_status)->toBe(Invoice::PAYMENT_PARTIAL)
        ->and($invoiceA->paidAmount())->toBe(700000.0)
        ->and($invoiceB->payment_status)->toBe(Invoice::PAYMENT_PARTIAL)
        ->and($invoiceB->paidAmount())->toBe(800000.0);

    $this->get(route('payments.index'))
        ->assertOk()
        ->assertSee($payment->payment_no)
        ->assertSee('INV-A-001')
        ->assertSee('INV-B-002');
});

test('kelebihan pembayaran tersimpan sebagai kredit customer dan dapat dialokasikan ke PI', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $invoice = paymentTestInvoice();

    $this->post(route('payments.store'), paymentTestPayload([
        'amount' => '2.000.000',
        'allocations' => [
            ['target' => 'invoice:'.$invoice->id, 'amount' => '1.110.000'],
        ],
    ]))->assertRedirect();

    $payment = Payment::query()->firstOrFail();
    $invoice->refresh();

    expect($invoice->payment_status)->toBe(Invoice::PAYMENT_PAID)
        ->and($payment->remainingAmount())->toBe(890000.0)
        ->and($payment->allocationStatusLabel())->toBe('Teralokasi sebagian');

    $pi = paymentTestPi();

    $this->post(route('payments.allocations.store', $payment), [
        'target' => 'pi:'.$pi->id,
        'amount' => '890.000',
    ])->assertRedirect(route('payments.show', $payment));

    $payment->refresh()->load('allocations');
    $pi->refresh();

    expect($payment->remainingAmount())->toBe(0.0)
        ->and($payment->isFullyAllocated())->toBeTrue()
        ->and($pi->directPaidAmount())->toBe(890000.0)
        ->and($pi->paidAmount())->toBe(890000.0)
        ->and($pi->paymentStatusLabel())->toBe('Dibayar Sebagian');

    $this->get(route('proforma-invoices.show', $pi))
        ->assertOk()
        ->assertSee('Dibayar Sebagian')
        ->assertSee($payment->payment_no);
});

test('pembayaran langsung ke PI berpindah otomatis ke invoice DP dan pelunasan PI', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = paymentTestPi();
    $dpTotal = $pi->allocationFor(Invoice::TYPE_DP)['total_amount'];

    $payment = app(PaymentService::class)->create([
        'payment_date' => '2026-12-21',
        'customer_name' => $pi->customer_name,
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'reference_no' => 'BNI-PI-001',
        'amount' => '2.000.000',
        'allocations' => [
            ['target' => 'pi:'.$pi->id, 'amount' => '2.000.000'],
        ],
    ]);

    $pi->refresh();

    expect($pi->directPaidAmount())->toBe(2000000.0)
        ->and($pi->remainingAmount())->toBe(round((float) $pi->total_amount - 2000000, 2));

    $dpInvoice = app(InvoiceService::class)->create([
        'proforma_invoice_id' => $pi->id,
        'invoice_type' => Invoice::TYPE_DP,
        'invoice_date' => '2026-12-22',
    ]);

    $pi->refresh();
    $payment->refresh()->load('allocations');
    $dpInvoice->refresh();

    expect((float) $dpInvoice->total_amount)->toBe(round((float) $dpTotal, 2))
        ->and($dpInvoice->paidAmount())->toBe(2000000.0)
        ->and($dpInvoice->payment_status)->toBe(Invoice::PAYMENT_PARTIAL)
        ->and($payment->allocations)->toHaveCount(1)
        ->and($payment->allocations->first()->invoice_id)->toBe($dpInvoice->id)
        ->and($payment->allocations->first()->proforma_invoice_id)->toBeNull()
        ->and($pi->directPaidAmount())->toBe(0.0)
        ->and($pi->invoicePaidAmount())->toBe(2000000.0)
        ->and($pi->paidAmount())->toBe(2000000.0);

    // Lunasi Invoice DP.
    $dpRemaining = $dpInvoice->remainingAmount();

    app(PaymentService::class)->create([
        'payment_date' => '2026-12-23',
        'customer_name' => $pi->customer_name,
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => $dpRemaining,
        'allocations' => [
            ['target' => 'invoice:'.$dpInvoice->id, 'amount' => $dpRemaining],
        ],
    ]);

    $dpInvoice->refresh();

    expect($dpInvoice->payment_status)->toBe(Invoice::PAYMENT_PAID);

    $settlementInvoice = app(InvoiceService::class)->create([
        'proforma_invoice_id' => $pi->id,
        'invoice_type' => Invoice::TYPE_SETTLEMENT,
        'invoice_date' => '2026-12-24',
    ]);

    $settlementInvoice->refresh();

    expect($settlementInvoice->payment_status)->toBe(Invoice::PAYMENT_UNPAID)
        ->and($settlementInvoice->paidAmount())->toBe(0.0);

    app(PaymentService::class)->create([
        'payment_date' => '2026-12-26',
        'customer_name' => $pi->customer_name,
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => (float) $settlementInvoice->total_amount,
        'allocations' => [
            ['target' => 'invoice:'.$settlementInvoice->id, 'amount' => (float) $settlementInvoice->total_amount],
        ],
    ]);

    $pi->refresh();
    $settlementInvoice->refresh();

    expect($settlementInvoice->payment_status)->toBe(Invoice::PAYMENT_PAID)
        ->and($pi->paidAmount())->toBe(round((float) $pi->total_amount, 2))
        ->and($pi->remainingAmount())->toBe(0.0)
        ->and($pi->paymentStatusLabel())->toBe('Lunas');
});

test('pembayaran dialokasikan ke PI induk dan PI Pelunasan lalu pindah ke invoice DP dan pelunasan', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = paymentTestPi();
    $child = app(ProformaInvoiceService::class)->createPelunasan($pi);
    $dpTotal = round((float) $pi->dp_amount, 2);
    $settlementTotal = round((float) $child->settlement_amount, 2);

    $pi = ProformaInvoice::query()->with(['pelunasanDocument', 'paymentAllocations', 'invoices.paymentAllocations'])->findOrFail($pi->id);
    $child = ProformaInvoice::query()->with(['parentPi', 'paymentAllocations', 'invoices.paymentAllocations'])->findOrFail($child->id);

    expect($pi->targetRemainingAmount())->toBe($dpTotal)
        ->and($child->targetRemainingAmount())->toBe($settlementTotal)
        ->and($pi->documentSummary()['total'])->toBe($dpTotal)
        ->and($child->documentSummary()['total'])->toBe($settlementTotal);

    // Alokasi ke PI Pelunasan tidak boleh melebihi sisa pelunasan.
    $this->post(route('payments.store'), paymentTestPayload([
        'amount' => '12.000.000',
        'allocations' => [
            ['target' => 'pi:'.$child->id, 'amount' => '12.000.000'],
        ],
    ]))->assertSessionHasErrors('allocations');

    $payment = app(PaymentService::class)->create([
        'payment_date' => '2026-12-21',
        'customer_name' => $pi->customer_name,
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => $dpTotal + $settlementTotal,
        'allocations' => [
            ['target' => 'pi:'.$pi->id, 'amount' => $dpTotal],
            ['target' => 'pi:'.$child->id, 'amount' => $settlementTotal],
        ],
    ]);

    $pi->refresh();
    $child->refresh();

    expect($payment->allocations)->toHaveCount(2)
        ->and($pi->documentSummary()['status_key'])->toBe('paid')
        ->and($child->documentSummary()['status_key'])->toBe('paid')
        ->and($pi->documentSummary()['paid'])->toBe($dpTotal)
        ->and($child->documentSummary()['paid'])->toBe($settlementTotal)
        ->and($pi->paidAmount())->toBe(round((float) $pi->total_amount, 2))
        ->and($pi->remainingAmount())->toBe(0.0);

    // Invoice DP dari PI induk menarik alokasi DP, Invoice Pelunasan menarik alokasi PI Pelunasan.
    $dpInvoice = app(InvoiceService::class)->create([
        'proforma_invoice_id' => $pi->id,
        'invoice_type' => Invoice::TYPE_DP,
        'invoice_date' => '2026-12-22',
    ])->refresh();

    expect($dpInvoice->payment_status)->toBe(Invoice::PAYMENT_PAID)
        ->and($dpInvoice->paidAmount())->toBe($dpTotal);

    $settlementInvoice = app(InvoiceService::class)->create([
        'proforma_invoice_id' => $pi->id,
        'invoice_type' => Invoice::TYPE_SETTLEMENT,
        'invoice_date' => '2026-12-23',
    ])->refresh();

    $pi->refresh();
    $child->refresh();

    expect($settlementInvoice->payment_status)->toBe(Invoice::PAYMENT_PAID)
        ->and($settlementInvoice->paidAmount())->toBe($settlementTotal)
        ->and($pi->directPaidAmount())->toBe(0.0)
        ->and($child->directPaidAmount())->toBe(0.0)
        ->and($pi->invoicePaidAmount())->toBe(round((float) $pi->total_amount, 2))
        ->and($pi->remainingAmount())->toBe(0.0)
        ->and($child->remainingAmount())->toBe(0.0);
});

test('pembayaran penuh ke PI otomatis melunasi invoice penuh dari PI', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = paymentTestPi();
    $total = round((float) $pi->total_amount, 2);

    $payment = app(PaymentService::class)->create([
        'payment_date' => '2026-12-21',
        'customer_name' => $pi->customer_name,
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => $total,
        'allocations' => [
            ['target' => 'pi:'.$pi->id, 'amount' => $total],
        ],
    ]);

    $pi->refresh();

    expect($pi->paymentStatusLabel())->toBe('Lunas')
        ->and($pi->remainingAmount())->toBe(0.0);

    $invoice = app(InvoiceService::class)->create([
        'proforma_invoice_id' => $pi->id,
        'invoice_type' => Invoice::TYPE_FULL,
        'invoice_date' => '2026-12-22',
    ]);

    $invoice->refresh();
    $pi->refresh();
    $payment->refresh()->load('allocations');

    expect($invoice->payment_status)->toBe(Invoice::PAYMENT_PAID)
        ->and($invoice->paidAmount())->toBe($total)
        ->and($invoice->remainingAmount())->toBe(0.0)
        ->and($pi->directPaidAmount())->toBe(0.0)
        ->and($pi->invoicePaidAmount())->toBe($total)
        ->and($pi->paymentStatusLabel())->toBe('Lunas')
        ->and($payment->allocations->first()->invoice_id)->toBe($invoice->id);
});

test('melepas alokasi, menghapus pembayaran, dan menghapus invoice menghitung ulang status', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $invoice = paymentTestInvoice();

    $this->post(route('payments.store'), paymentTestPayload([
        'amount' => '1.110.000',
        'allocations' => [
            ['target' => 'invoice:'.$invoice->id, 'amount' => '1.110.000'],
        ],
    ]))->assertRedirect();

    $payment = Payment::query()->firstOrFail();
    $allocation = PaymentAllocation::query()->firstOrFail();
    $invoice->refresh();

    expect($invoice->payment_status)->toBe(Invoice::PAYMENT_PAID);

    $this->delete(route('payments.allocations.destroy', [$payment, $allocation]))
        ->assertRedirect(route('payments.show', $payment));

    $invoice->refresh();
    $payment->refresh();

    expect($invoice->payment_status)->toBe(Invoice::PAYMENT_UNPAID)
        ->and($invoice->paidAmount())->toBe(0.0)
        ->and($payment->allocatedAmount())->toBe(0.0);

    $this->post(route('payments.allocations.store', $payment), [
        'target' => 'invoice:'.$invoice->id,
        'amount' => '1.110.000',
    ])->assertRedirect();

    $invoice->refresh();
    expect($invoice->payment_status)->toBe(Invoice::PAYMENT_PAID);

    $this->delete(route('payments.destroy', $payment))
        ->assertRedirect(route('payments.index'));

    $invoice->refresh();

    expect(Payment::query()->find($payment->id))->toBeNull()
        ->and($invoice->payment_status)->toBe(Invoice::PAYMENT_UNPAID)
        ->and($invoice->paidAmount())->toBe(0.0);

    // Invoice dengan pembayaran dialokasikan lalu dihapus: pembayaran tetap ada sebagai kredit.
    $this->post(route('payments.store'), paymentTestPayload([
        'amount' => '1.110.000',
        'allocations' => [
            ['target' => 'invoice:'.$invoice->id, 'amount' => '1.110.000'],
        ],
    ]))->assertRedirect();

    $secondPayment = Payment::query()->latest('id')->firstOrFail();
    expect($invoice->refresh()->payment_status)->toBe(Invoice::PAYMENT_PAID);

    app(InvoiceService::class)->delete($invoice);

    $secondPayment->refresh();

    expect(PaymentAllocation::query()->where('invoice_id', $invoice->id)->count())->toBe(0)
        ->and($secondPayment->allocatedAmount())->toBe(0.0)
        ->and($secondPayment->remainingAmount())->toBe(1110000.0);
});

test('validasi pembayaran dan alokasi menolak nominal atau target yang tidak valid', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $invoice = paymentTestInvoice();

    $this->post(route('payments.store'), paymentTestPayload([
        'customer_name' => '',
        'amount' => '',
    ]))->assertSessionHasErrors(['customer_name', 'amount']);

    $this->post(route('payments.store'), paymentTestPayload([
        'amount' => '0',
    ]))->assertSessionHasErrors('amount');

    // Total alokasi melebihi jumlah pembayaran -> rollback, tidak ada pembayaran tersimpan.
    $this->post(route('payments.store'), paymentTestPayload([
        'amount' => '500.000',
        'allocations' => [
            ['target' => 'invoice:'.$invoice->id, 'amount' => '600.000'],
        ],
    ]))->assertSessionHasErrors('allocations');

    expect(Payment::query()->count())->toBe(0);

    // Alokasi melebihi sisa tagihan invoice.
    $this->post(route('payments.store'), paymentTestPayload([
        'amount' => '1.500.000',
        'allocations' => [
            ['target' => 'invoice:'.$invoice->id, 'amount' => '1.200.000'],
        ],
    ]))->assertSessionHasErrors('allocations');

    expect(Payment::query()->count())->toBe(0)
        ->and($invoice->refresh()->payment_status)->toBe(Invoice::PAYMENT_UNPAID);

    // Target tidak ditemukan dan format target tidak valid.
    $this->post(route('payments.store'), paymentTestPayload([
        'amount' => '500.000',
        'allocations' => [
            ['target' => 'invoice:999999', 'amount' => '500.000'],
        ],
    ]))->assertSessionHasErrors('allocations');

    $this->post(route('payments.store'), paymentTestPayload([
        'amount' => '500.000',
        'allocations' => [
            ['target' => 'invalid-target', 'amount' => '500.000'],
        ],
    ]))->assertSessionHasErrors('allocations');

    // Alokasi tambahan melebihi sisa pembayaran.
    $payment = app(PaymentService::class)->create([
        'payment_date' => '2026-12-21',
        'customer_name' => 'PT Uji Pembayaran',
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => '500.000',
        'allocations' => [
            ['target' => 'invoice:'.$invoice->id, 'amount' => '400.000'],
        ],
    ]);

    $this->post(route('payments.allocations.store', $payment), [
        'target' => 'invoice:'.$invoice->id,
        'amount' => '200.000',
    ])->assertSessionHasErrors('amount');

    $this->post(route('payments.allocations.store', $payment), [
        'target' => 'invoice:999999',
        'amount' => '50.000',
    ])->assertSessionHasErrors('allocations');

    expect($invoice->refresh()->paidAmount())->toBe(400000.0)
        ->and($invoice->payment_status)->toBe(Invoice::PAYMENT_PARTIAL);
});

test('edit pembayaran memperbarui alokasi dan status invoice terkait', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $invoiceA = paymentTestInvoice(['invoice_no' => 'INV-EDIT-A']);
    $invoiceB = paymentTestInvoice(['invoice_no' => 'INV-EDIT-B']);

    $this->post(route('payments.store'), paymentTestPayload([
        'amount' => '700.000',
        'allocations' => [
            ['target' => 'invoice:'.$invoiceA->id, 'amount' => '700.000'],
        ],
    ]))->assertRedirect();

    $payment = Payment::query()->firstOrFail();

    expect($invoiceA->refresh()->payment_status)->toBe(Invoice::PAYMENT_PARTIAL)
        ->and($invoiceB->refresh()->payment_status)->toBe(Invoice::PAYMENT_UNPAID);

    $this->put(route('payments.update', $payment), paymentTestPayload([
        'payment_no' => $payment->payment_no,
        'amount' => '800.000',
        'reference_no' => 'TRX-EDIT',
        'allocations' => [
            ['target' => 'invoice:'.$invoiceB->id, 'amount' => '800.000'],
        ],
    ]))->assertRedirect(route('payments.show', $payment));

    $payment->refresh();

    expect($payment->reference_no)->toBe('TRX-EDIT')
        ->and((float) $payment->amount)->toBe(800000.0)
        ->and($invoiceA->refresh()->payment_status)->toBe(Invoice::PAYMENT_UNPAID)
        ->and($invoiceA->paidAmount())->toBe(0.0)
        ->and($invoiceB->refresh()->payment_status)->toBe(Invoice::PAYMENT_PARTIAL)
        ->and($invoiceB->paidAmount())->toBe(800000.0);
});

test('laporan pembayaran dapat difilter berdasarkan bank, status, invoice, dan tanggal', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $invoice1 = paymentTestInvoice(['invoice_no' => 'INV-001', 'customer_name' => 'PT Satu']);
    $invoice2 = paymentTestInvoice(['invoice_no' => 'INV-002', 'customer_name' => 'PT Dua']);
    $invoice3 = paymentTestInvoice(['invoice_no' => 'INV-003', 'customer_name' => 'PT Tiga']);

    $this->post(route('payments.store'), paymentTestPayload([
        'payment_date' => '2026-12-10',
        'customer_name' => 'PT Satu',
        'bank_code' => 'bni',
        'reference_no' => 'MUT-BNI-1',
        'amount' => '1.110.000',
        'allocations' => [
            ['target' => 'invoice:'.$invoice1->id, 'amount' => '1.110.000'],
        ],
    ]))->assertRedirect();

    $this->post(route('payments.store'), paymentTestPayload([
        'payment_date' => '2026-12-15',
        'customer_name' => 'PT Dua',
        'bank_code' => 'bni',
        'reference_no' => 'MUT-BNI-2',
        'amount' => '1.800.000',
        'allocations' => [
            ['target' => 'invoice:'.$invoice2->id, 'amount' => '700.000'],
            ['target' => 'invoice:'.$invoice3->id, 'amount' => '800.000'],
        ],
    ]))->assertRedirect();

    $this->post(route('payments.store'), paymentTestPayload([
        'payment_date' => '2026-12-20',
        'customer_name' => 'PT Tiga',
        'bank_code' => 'bca',
        'reference_no' => 'MUT-BCA-1',
        'amount' => '500.000',
        'allocations' => [],
    ]))->assertRedirect();

    $payments = Payment::query()->orderBy('id')->get();
    expect($payments)->toHaveCount(3);

    $this->flushSession();

    // Filter bank BNI.
    $this->get(route('payments.index', ['bank' => 'bni']))
        ->assertOk()
        ->assertSee($payments[0]->payment_no)
        ->assertSee($payments[1]->payment_no)
        ->assertDontSee($payments[2]->payment_no)
        ->assertSee('MUT-BNI-1')
        ->assertSee('MUT-BNI-2')
        ->assertSee('INV-001')
        ->assertSee('INV-002')
        ->assertSee('INV-003')
        ->assertSee('2.910.000')
        ->assertSee('2.610.000')
        ->assertDontSee('MUT-BCA-1');

    // Filter status belum dialokasikan.
    $this->get(route('payments.index', ['status' => 'unallocated']))
        ->assertOk()
        ->assertSee($payments[2]->payment_no)
        ->assertDontSee($payments[0]->payment_no)
        ->assertDontSee($payments[1]->payment_no);

    // Filter status teralokasi sebagian.
    $this->get(route('payments.index', ['status' => 'partial']))
        ->assertOk()
        ->assertSee($payments[1]->payment_no)
        ->assertDontSee($payments[0]->payment_no)
        ->assertDontSee($payments[2]->payment_no);

    // Filter pencarian nomor invoice.
    $this->get(route('payments.index', ['q' => 'INV-002']))
        ->assertOk()
        ->assertSee($payments[1]->payment_no)
        ->assertDontSee($payments[0]->payment_no)
        ->assertDontSee($payments[2]->payment_no);

    // Filter rentang tanggal.
    $this->get(route('payments.index', ['date_from' => '2026-12-15', 'date_to' => '2026-12-15']))
        ->assertOk()
        ->assertSee($payments[1]->payment_no)
        ->assertDontSee($payments[0]->payment_no)
        ->assertDontSee($payments[2]->payment_no);

    // Tanpa filter: total 3.410.000, teralokasi 2.610.000, belum dialokasikan 800.000.
    $this->get(route('payments.index'))
        ->assertOk()
        ->assertSee('3.410.000')
        ->assertSee('2.610.000')
        ->assertSee('800.000')
        ->assertSee('3 transaksi pembayaran');
});

test('invoice berstatus Lunas lama tetap membuat catatan pembayaran dan alokasi', function () {
    $invoice = app(InvoiceService::class)->create([
        'invoice_date' => '2026-12-20',
        'customer_name' => 'PT Legacy Lunas',
        'ppn_rate' => '12',
        'signer_name' => 'CHEN DAXI',
        'payment_status' => Invoice::PAYMENT_PAID,
        'paid_at' => '2026-12-18',
        'items' => [[
            'description' => 'Geotextile Non Woven 150g',
            'quantity' => '10',
            'unit' => 'm2',
            'unit_price' => '100000',
        ]],
    ]);

    $payment = Payment::query()->with('allocations')->firstOrFail();

    expect($invoice->payment_status)->toBe(Invoice::PAYMENT_PAID)
        ->and($invoice->paid_at?->format('Y-m-d'))->toBe('2026-12-18')
        ->and($invoice->paidAmount())->toBe(1110000.0)
        ->and($payment->payment_date->format('Y-m-d'))->toBe('2026-12-18')
        ->and((float) $payment->amount)->toBe(1110000.0)
        ->and($payment->allocations)->toHaveCount(1)
        ->and($payment->allocations->first()->invoice_id)->toBe($invoice->id);
});

test('form pembayaran dapat diprefill dari invoice yang belum lunas', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $invoice = paymentTestInvoice();

    $this->get(route('payments.create', ['invoice' => $invoice->id]))
        ->assertOk()
        ->assertSee($invoice->invoice_no)
        ->assertSee($invoice->customer_name)
        ->assertSee('1.110.000')
        ->assertSee('invoice:'.$invoice->id);
});

test('hak akses fitur pembayaran membatasi admin sesuai checklist', function () {
    $invoice = paymentTestInvoice();
    $payment = app(PaymentService::class)->create([
        'payment_date' => '2026-12-21',
        'customer_name' => 'PT Uji Pembayaran',
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => '500.000',
        'allocations' => [],
    ]);

    $admin = User::factory()->create();

    $this->actingAs($admin);

    $this->get(route('payments.index'))->assertForbidden();
    $this->get(route('payments.show', $payment))->assertForbidden();
    $this->get(route('payments.create'))->assertForbidden();
    $this->post(route('payments.store'), paymentTestPayload())->assertForbidden();

    app(FeatureAccess::class)->syncForUser($admin, ['payments.view']);
    $admin->refresh();

    $this->get(route('payments.index'))->assertOk();
    $this->get(route('payments.show', $payment))->assertOk();
    $this->get(route('payments.create'))->assertForbidden();
    $this->post(route('payments.store'), paymentTestPayload())->assertForbidden();
    $this->post(route('payments.allocations.store', $payment), [
        'target' => 'invoice:'.$invoice->id,
        'amount' => '500.000',
    ])->assertForbidden();
    $this->delete(route('payments.destroy', $payment))->assertForbidden();

    app(FeatureAccess::class)->syncForUser($admin, ['payments.view', 'payments.manage']);
    $admin->refresh();

    $this->get(route('payments.create'))->assertOk();
    $this->post(route('payments.store'), paymentTestPayload([
        'payment_date' => '2026-12-22',
        'amount' => '300.000',
    ]))->assertRedirect();
});

test('pencatatan, perubahan, dan penghapusan pembayaran tidak mengubah stok barang', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $item = Item::query()->create([
        'sku' => 'PAY-STOCK-01',
        'name' => 'Geotextile Uji Stok',
        'unit' => 'm2',
        'current_stock' => 250,
        'min_stock' => 10,
    ]);

    $invoice = paymentTestInvoice();

    $this->post(route('payments.store'), paymentTestPayload([
        'amount' => '1.110.000',
        'allocations' => [
            ['target' => 'invoice:'.$invoice->id, 'amount' => '1.110.000'],
        ],
    ]))->assertRedirect();

    $payment = Payment::query()->firstOrFail();

    expect($invoice->refresh()->payment_status)->toBe(Invoice::PAYMENT_PAID);

    $this->put(route('payments.update', $payment), paymentTestPayload([
        'payment_no' => $payment->payment_no,
        'amount' => '600.000',
        'allocations' => [
            ['target' => 'invoice:'.$invoice->id, 'amount' => '600.000'],
        ],
    ]))->assertRedirect();

    expect($invoice->refresh()->payment_status)->toBe(Invoice::PAYMENT_PARTIAL);

    $this->delete(route('payments.destroy', $payment))
        ->assertRedirect(route('payments.index'));

    expect($invoice->refresh()->payment_status)->toBe(Invoice::PAYMENT_UNPAID)
        ->and($item->refresh()->current_stock)->toBe(250)
        ->and(StockMovement::query()->count())->toBe(0);
});

test('alokasi pembayaran hanya dapat dilepas dari pembayaran pemiliknya', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $invoice = paymentTestInvoice();

    $paymentA = app(PaymentService::class)->create([
        'payment_date' => '2026-12-21',
        'customer_name' => 'PT Uji Pembayaran',
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => '500.000',
        'allocations' => [
            ['target' => 'invoice:'.$invoice->id, 'amount' => '500.000'],
        ],
    ]);

    $paymentB = app(PaymentService::class)->create([
        'payment_date' => '2026-12-21',
        'customer_name' => 'PT Uji Pembayaran',
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => '100.000',
        'allocations' => [],
    ]);

    $allocation = $paymentA->allocations()->firstOrFail();

    $this->delete(route('payments.allocations.destroy', [$paymentB, $allocation]))
        ->assertNotFound();

    expect(PaymentAllocation::query()->whereKey($allocation->id)->exists())->toBeTrue()
        ->and($invoice->refresh()->paidAmount())->toBe(500000.0);
});

test('pembayaran untuk PI yang sudah memiliki invoice diarahkan ke invoice dan tidak menawarkan target ganda', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = paymentTestPi();
    $dpTotal = round((float) $pi->dp_amount, 2);
    $settlementTotal = round((float) $pi->settlement_amount, 2);

    $dpInvoice = app(InvoiceService::class)->create([
        'proforma_invoice_id' => $pi->id,
        'invoice_type' => Invoice::TYPE_DP,
        'invoice_date' => '2026-12-22',
    ])->refresh();

    $targets = app(PaymentService::class)->allocationTargets();
    $targetKeys = collect($targets['invoices'])->pluck('key')
        ->merge(collect($targets['proforma_invoices'])->pluck('key'))
        ->all();

    expect($targetKeys)->toContain('invoice:'.$dpInvoice->id)
        ->and($targetKeys)->not->toContain('pi:'.$pi->id);

    $this->get(route('payments.create', ['pi' => $pi->id]))
        ->assertOk()
        ->assertSee('invoice:'.$dpInvoice->id)
        ->assertDontSee('pi:'.$pi->id);

    app(PaymentService::class)->create([
        'payment_date' => '2026-12-23',
        'customer_name' => $pi->customer_name,
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => $dpTotal,
        'allocations' => [
            ['target' => 'pi:'.$pi->id, 'amount' => $dpTotal],
        ],
    ]);

    $dpInvoice->refresh();
    $pi->refresh();

    expect($dpInvoice->payment_status)->toBe(Invoice::PAYMENT_PAID)
        ->and($dpInvoice->paidAmount())->toBe($dpTotal)
        ->and($pi->directPaidAmount())->toBe(0.0)
        ->and(PaymentAllocation::query()->where('proforma_invoice_id', $pi->id)->count())->toBe(0);

    $child = app(ProformaInvoiceService::class)->createPelunasan($pi)->refresh();
    $settlementInvoice = app(InvoiceService::class)->create([
        'proforma_invoice_id' => $pi->id,
        'invoice_type' => Invoice::TYPE_SETTLEMENT,
        'invoice_date' => '2026-12-24',
    ])->refresh();

    $targets = app(PaymentService::class)->allocationTargets();
    $childOnlyKeys = collect($targets['invoices'])->pluck('key')
        ->merge(collect($targets['proforma_invoices'])->pluck('key'))
        ->all();

    expect($childOnlyKeys)->toContain('invoice:'.$settlementInvoice->id)
        ->and($childOnlyKeys)->not->toContain('pi:'.$child->id);

    $this->get(route('payments.create', ['pi' => $child->id]))
        ->assertOk()
        ->assertSee('invoice:'.$settlementInvoice->id);

    app(PaymentService::class)->create([
        'payment_date' => '2026-12-25',
        'customer_name' => $pi->customer_name,
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => $settlementTotal,
        'allocations' => [
            ['target' => 'pi:'.$child->id, 'amount' => $settlementTotal],
        ],
    ]);

    $settlementInvoice->refresh();
    $pi->refresh();
    $child->refresh();

    expect($settlementInvoice->payment_status)->toBe(Invoice::PAYMENT_PAID)
        ->and($settlementInvoice->paidAmount())->toBe($settlementTotal)
        ->and($child->directPaidAmount())->toBe(0.0)
        ->and($pi->paidAmount())->toBe(round((float) $pi->total_amount, 2))
        ->and($pi->paymentStatusLabel())->toBe('Lunas');
});

test('pembayaran penuh langsung ke PI tetap terbagi ke invoice DP dan invoice pelunasan', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = paymentTestPi();
    $total = round((float) $pi->total_amount, 2);
    $dpTotal = round((float) $pi->dp_amount, 2);
    $settlementTotal = round((float) $pi->settlement_amount, 2);

    app(PaymentService::class)->create([
        'payment_date' => '2026-12-21',
        'customer_name' => $pi->customer_name,
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => $total,
        'allocations' => [
            ['target' => 'pi:'.$pi->id, 'amount' => $total],
        ],
    ]);

    $child = app(ProformaInvoiceService::class)->createPelunasan($pi)->refresh();

    $dpInvoice = app(InvoiceService::class)->create([
        'proforma_invoice_id' => $pi->id,
        'invoice_type' => Invoice::TYPE_DP,
        'invoice_date' => '2026-12-22',
    ])->refresh();

    expect($dpInvoice->payment_status)->toBe(Invoice::PAYMENT_PAID)
        ->and($dpInvoice->paidAmount())->toBe($dpTotal);

    $settlementInvoice = app(InvoiceService::class)->create([
        'proforma_invoice_id' => $pi->id,
        'invoice_type' => Invoice::TYPE_SETTLEMENT,
        'invoice_date' => '2026-12-23',
    ])->refresh();

    $pi->refresh();
    $child->refresh();

    expect($settlementInvoice->payment_status)->toBe(Invoice::PAYMENT_PAID)
        ->and($settlementInvoice->paidAmount())->toBe($settlementTotal)
        ->and($pi->directPaidAmount())->toBe(0.0)
        ->and($child->directPaidAmount())->toBe(0.0)
        ->and($pi->paidAmount())->toBe($total)
        ->and($pi->paymentStatusLabel())->toBe('Lunas');
});
