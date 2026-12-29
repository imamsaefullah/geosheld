<?php

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ProformaInvoice;
use App\Models\User;
use App\Services\FeatureAccess;
use App\Services\InvoiceService;
use App\Services\OutstandingService;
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
function outstandingTestInvoice(array $overrides = []): Invoice
{
    $items = $overrides['items'] ?? [[
        'description' => 'Geotextile Non Woven 150g',
        'quantity' => '10',
        'unit' => 'm2',
        'unit_price' => '100000',
    ]];

    unset($overrides['items']);

    return app(InvoiceService::class)->create(array_merge([
        'invoice_date' => now()->subDays(10)->toDateString(),
        'customer_name' => 'PT Uji Outstanding',
        'ppn_rate' => '12',
        'bank_code' => 'bni',
        'signer_name' => 'CHEN DAXI',
        'items' => $items,
    ], $overrides));
}

/**
 * @param  array<string, mixed>  $overrides
 */
function outstandingTestPi(array $overrides = []): ProformaInvoice
{
    $items = $overrides['items'] ?? [[
        'description' => 'Geotextile Non Woven 150g',
        'quantity' => '3200',
        'unit' => 'm2',
        'unit_price' => '4200',
    ]];

    unset($overrides['items']);

    return app(ProformaInvoiceService::class)->create(array_merge([
        'pi_date' => now()->subDays(10)->toDateString(),
        'customer_name' => 'PT Uji Outstanding',
        'ppn_rate' => '12',
        'dp_percent' => '30',
        'tax_invoice_mode' => ProformaInvoice::TAX_MODE_SPLIT,
        'bank_code' => 'bni',
        'signer_name' => 'CHEN DAXI',
        'items' => $items,
    ], $overrides));
}

test('laporan outstanding menampilkan invoice belum lunas, umur piutang, dan mengecualikan yang sudah lunas', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $unpaidInvoice = outstandingTestInvoice([
        'invoice_date' => now()->subDays(10)->toDateString(),
        'customer_name' => 'PT Alpha Outstanding',
    ]);
    $partialInvoice = outstandingTestInvoice([
        'invoice_date' => now()->subDays(40)->toDateString(),
        'customer_name' => 'PT Beta Outstanding',
        'invoice_no' => 'INV-OUT-PARTIAL',
    ]);
    $paidInvoice = outstandingTestInvoice([
        'invoice_date' => now()->subDays(75)->toDateString(),
        'customer_name' => 'PT Gamma Lunas',
    ]);

    $partialTotal = round((float) $partialInvoice->total_amount, 2);
    $unpaidTotal = round((float) $unpaidInvoice->total_amount, 2);

    app(PaymentService::class)->create([
        'payment_date' => now()->subDays(5)->toDateString(),
        'customer_name' => 'PT Beta Outstanding',
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => 300000,
        'allocations' => [
            ['target' => 'invoice:'.$partialInvoice->id, 'amount' => 300000],
        ],
    ]);

    $paidTotal = round((float) $paidInvoice->total_amount, 2);

    app(PaymentService::class)->create([
        'payment_date' => now()->subDays(2)->toDateString(),
        'customer_name' => 'PT Gamma Lunas',
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => $paidTotal,
        'allocations' => [
            ['target' => 'invoice:'.$paidInvoice->id, 'amount' => $paidTotal],
        ],
    ]);

    $service = app(OutstandingService::class);
    $report = $service->report([]);

    expect($report['invoices'])->toHaveCount(2)
        ->and($report['proforma_invoices'])->toBeEmpty()
        ->and($report['summary']['invoice_outstanding'])->toBe(round($unpaidTotal + $partialTotal - 300000, 2))
        ->and($report['summary']['pi_outstanding'])->toBe(0.0)
        ->and($report['summary']['total_outstanding'])->toBe(round($unpaidTotal + $partialTotal - 300000, 2))
        ->and($report['summary']['customer_count'])->toBe(2)
        ->and($report['aging']['0_30'])->toBe($unpaidTotal)
        ->and($report['aging']['31_60'])->toBe(round($partialTotal - 300000, 2))
        ->and($report['aging']['over_90'])->toBe(0.0);

    $statuses = collect($report['invoices'])->mapWithKeys(fn (array $row) => [$row['invoice']->invoice_no => $row['status_label']]);

    expect($statuses[$unpaidInvoice->invoice_no])->toBe('Belum Bayar')
        ->and($statuses[$partialInvoice->invoice_no])->toBe('Dibayar Sebagian');

    $this->get(route('payments.outstanding'))
        ->assertOk()
        ->assertSee('Outstanding &amp; Piutang', false)
        ->assertSee($unpaidInvoice->invoice_no)
        ->assertSee($partialInvoice->invoice_no)
        ->assertSee('PT Alpha Outstanding')
        ->assertDontSee($paidInvoice->invoice_no)
        ->assertSee('Catat Pembayaran');
});

test('PI yang belum ditagihkan masuk outstanding dan tidak dihitung ganda setelah dibuat invoice', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = outstandingTestPi(['pi_date' => now()->subDays(5)->toDateString()]);
    $piTotal = round((float) $pi->total_amount, 2);

    $service = app(OutstandingService::class);

    $report = $service->report([]);

    expect($report['invoices'])->toBeEmpty()
        ->and($report['proforma_invoices'])->toHaveCount(1)
        ->and($report['proforma_invoices'][0]['unbilled'])->toBe($piTotal)
        ->and($report['summary']['pi_outstanding'])->toBe($piTotal)
        ->and($report['summary']['total_outstanding'])->toBe($piTotal);

    // Invoice penuh dari PI: tagihan berpindah ke Invoice, PI tidak lagi dihitung sebagai belum ditagihkan.
    $invoice = app(InvoiceService::class)->create([
        'proforma_invoice_id' => $pi->id,
        'invoice_type' => Invoice::TYPE_FULL,
        'invoice_date' => now()->subDays(3)->toDateString(),
    ]);

    $report = $service->report([]);

    expect($invoice->refresh()->payment_status)->toBe(Invoice::PAYMENT_UNPAID)
        ->and($report['invoices'])->toHaveCount(1)
        ->and($report['invoices'][0]['remaining'])->toBe($piTotal)
        ->and($report['proforma_invoices'])->toBeEmpty()
        ->and($report['summary']['invoice_outstanding'])->toBe($piTotal)
        ->and($report['summary']['pi_outstanding'])->toBe(0.0)
        ->and($report['summary']['total_outstanding'])->toBe($piTotal);

    // Pembayaran sebagian invoice: outstanding berkurang dan tidak dobel di PI.
    app(PaymentService::class)->create([
        'payment_date' => now()->toDateString(),
        'customer_name' => $pi->customer_name,
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => 400000,
        'allocations' => [
            ['target' => 'invoice:'.$invoice->id, 'amount' => 400000],
        ],
    ]);

    $report = $service->report([]);

    expect($report['summary']['invoice_outstanding'])->toBe(round($piTotal - 400000, 2))
        ->and($report['summary']['pi_outstanding'])->toBe(0.0)
        ->and($report['summary']['total_outstanding'])->toBe(round($piTotal - 400000, 2));

    $this->get(route('payments.outstanding'))
        ->assertOk()
        ->assertSee($invoice->invoice_no)
        ->assertSee('PI Belum Ditagihkan');
});

test('alur DP PI dengan pembayaran langsung tidak menggandakan outstanding', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = outstandingTestPi();
    $piTotal = round((float) $pi->total_amount, 2);

    app(PaymentService::class)->create([
        'payment_date' => now()->subDays(4)->toDateString(),
        'customer_name' => $pi->customer_name,
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => 2000000,
        'allocations' => [
            ['target' => 'pi:'.$pi->id, 'amount' => 2000000],
        ],
    ]);

    $service = app(OutstandingService::class);
    $report = $service->report([]);

    expect($report['summary']['pi_outstanding'])->toBe(round($piTotal - 2000000, 2))
        ->and($report['summary']['total_outstanding'])->toBe(round($piTotal - 2000000, 2));

    $dpInvoice = app(InvoiceService::class)->create([
        'proforma_invoice_id' => $pi->id,
        'invoice_type' => Invoice::TYPE_DP,
        'invoice_date' => now()->subDays(2)->toDateString(),
    ]);

    $dpTotal = round((float) $dpInvoice->total_amount, 2);
    $report = $service->report([]);

    expect($report['invoices'])->toHaveCount(1)
        ->and($report['invoices'][0]['remaining'])->toBe(round($dpTotal - 2000000, 2))
        ->and($report['proforma_invoices'])->toHaveCount(1)
        ->and($report['proforma_invoices'][0]['unbilled'])->toBe(round($piTotal - $dpTotal, 2))
        ->and($report['summary']['invoice_outstanding'])->toBe(round($dpTotal - 2000000, 2))
        ->and($report['summary']['pi_outstanding'])->toBe(round($piTotal - $dpTotal, 2))
        ->and($report['summary']['total_outstanding'])->toBe(round($piTotal - 2000000, 2));
});

test('filter, export CSV, dan hak akses laporan outstanding berjalan sesuai fitur', function () {
    $superadmin = User::factory()->superadmin()->create();
    $this->actingAs($superadmin);

    $olderInvoice = outstandingTestInvoice([
        'invoice_date' => now()->subDays(95)->toDateString(),
        'customer_name' => 'PT Filter Lama',
    ]);
    $pi = outstandingTestPi([
        'pi_date' => now()->subDays(5)->toDateString(),
        'customer_name' => 'PT Filter PI',
    ]);

    $this->get(route('payments.outstanding', ['q' => 'Filter PI']))
        ->assertOk()
        ->assertSee($pi->pi_no)
        ->assertDontSee($olderInvoice->invoice_no);

    $this->get(route('payments.outstanding', ['type' => 'pi']))
        ->assertOk()
        ->assertSee($pi->pi_no)
        ->assertDontSee($olderInvoice->invoice_no);

    $this->get(route('payments.outstanding', ['aging' => 'over_90']))
        ->assertOk()
        ->assertSee($olderInvoice->invoice_no)
        ->assertDontSee($pi->pi_no);

    $export = $this->get(route('payments.outstanding.export', ['type' => 'invoice']))->assertOk();
    $csv = $export->getContent();

    expect($csv)->toContain('Tipe Dokumen')
        ->and($csv)->toContain('"Umur (hari)"')
        ->and($csv)->toContain('Customer,Total,Dibayar,Outstanding,Keterangan')
        ->and($csv)->toContain($olderInvoice->invoice_no)
        ->and($csv)->not->toContain($pi->pi_no)
        ->and($export->headers->get('content-disposition'))->toContain('laporan-outstanding-piutang-');

    $admin = User::factory()->create();
    $this->actingAs($admin);

    $this->get(route('payments.outstanding'))->assertForbidden();
    $this->get(route('payments.outstanding.export'))->assertForbidden();

    app(FeatureAccess::class)->syncForUser($admin, ['payments.view']);
    $admin->refresh();

    $this->get(route('payments.outstanding'))->assertOk();
    $this->get(route('payments.outstanding.export'))->assertOk();
});
