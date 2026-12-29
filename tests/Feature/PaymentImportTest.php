<?php

use App\Models\Invoice;
use App\Models\Item;
use App\Models\Payment;
use App\Models\ProformaInvoice;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\FeatureAccess;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\ProformaInvoiceService;
use Database\Seeders\FeatureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(FeatureSeeder::class);
});

/**
 * @param  array<string, mixed>  $overrides
 */
function importTestInvoice(array $overrides = []): Invoice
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
        'customer_name' => 'PT Uji Import',
        'ppn_rate' => '12',
        'bank_code' => 'bni',
        'signer_name' => 'CHEN DAXI',
        'items' => $items,
    ], $overrides));
}

/**
 * @param  array<string, mixed>  $overrides
 */
function importTestPi(array $overrides = []): ProformaInvoice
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
        'customer_name' => 'PT Uji Import',
        'ppn_rate' => '12',
        'dp_percent' => '30',
        'tax_invoice_mode' => ProformaInvoice::TAX_MODE_SPLIT,
        'bank_code' => 'bni',
        'signer_name' => 'CHEN DAXI',
        'items' => $items,
    ], $overrides));
}

function importTestCsv(array $rows, bool $withHeader = true): UploadedFile
{
    $lines = [];

    if ($withHeader) {
        $lines[] = 'tanggal,nama_customer,jumlah,bank,metode,referensi,no_pembayaran,catatan,no_invoice,no_pi';
    }

    foreach ($rows as $row) {
        $lines[] = implode(',', array_map(function ($cell): string {
            $cell = (string) $cell;

            return str_contains($cell, ',') || str_contains($cell, ';')
                ? '"'.str_replace('"', '""', $cell).'"'
                : $cell;
        }, $row));
    }

    return UploadedFile::fake()->createWithContent('mutasi-bank.csv', implode("\r\n", $lines)."\r\n");
}

test('template CSV dapat diunduh dengan header lengkap', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $response = $this->get(route('payments.import.template'))->assertOk();

    $content = $response->getContent();

    expect($content)->toContain('tanggal,nama_customer,jumlah,bank,metode,referensi,no_pembayaran,catatan,no_invoice,no_pi')
        ->and($response->headers->get('content-disposition'))->toContain('template-import-mutasi-pembayaran.csv');

    $this->get(route('payments.import'))
        ->assertOk()
        ->assertSee('Import Mutasi Bank CSV')
        ->assertSee('no_invoice')
        ->assertSee('Unduh Template CSV');
});

test('import CSV mutasi menyambungkan pembayaran ke invoice dan tidak mengubah stok', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $item = Item::query()->create([
        'sku' => 'IMPORT-STOCK-01',
        'name' => 'Geotextile Uji Import',
        'unit' => 'm2',
        'current_stock' => 250,
        'min_stock' => 10,
    ]);

    $invoice = importTestInvoice();
    $total = round((float) $invoice->total_amount, 2);

    $csv = importTestCsv([[
        '2026-12-28',
        '',
        number_format($total, 2, ',', '.'),
        'BNI',
        'transfer',
        'BNI-INV-001',
        '',
        'Pelunasan via mutasi',
        $invoice->invoice_no,
        '',
    ]]);

    $response = $this->post(route('payments.import.store'), ['file' => $csv]);

    $response->assertRedirect(route('payments.import'))
        ->assertSessionHas('success')
        ->assertSessionHas('import_result');

    $result = session('import_result');

    expect($result['imported'])->toBe(1)
        ->and($result['failed'])->toBe(0)
        ->and($result['skipped'])->toBe(0);

    $payment = Payment::query()->with('allocations')->firstOrFail();
    $invoice->refresh();

    expect((float) $payment->amount)->toBe($total)
        ->and($payment->customer_name)->toBe('PT Uji Import')
        ->and($payment->bank_code)->toBe('bni')
        ->and($payment->method)->toBe(Payment::METHOD_TRANSFER)
        ->and($payment->reference_no)->toBe('BNI-INV-001')
        ->and($payment->payment_date->format('Y-m-d'))->toBe('2026-12-28')
        ->and($payment->allocations)->toHaveCount(1)
        ->and($payment->allocations->first()->invoice_id)->toBe($invoice->id)
        ->and($payment->allocatedAmount())->toBe($total)
        ->and($invoice->payment_status)->toBe(Invoice::PAYMENT_PAID)
        ->and($invoice->paid_at?->format('Y-m-d'))->toBe('2026-12-28')
        ->and($item->refresh()->current_stock)->toBe(250)
        ->and(StockMovement::query()->count())->toBe(0);

    $this->get(route('payments.import'))
        ->assertOk()
        ->assertSee('Hasil Import CSV')
        ->assertSee($payment->payment_no);

    $this->get(route('payments.show', $payment))
        ->assertOk()
        ->assertSee('Invoice '.$invoice->invoice_no);
});

test('import CSV mendukung pembayaran sebagian, melewati mutasi keluar, dan melaporkan baris gagal', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $invoice = importTestInvoice();

    $csv = UploadedFile::fake()->createWithContent('mutasi.csv', implode("\r\n", [
        'tanggal,nama_customer,debit,kredit,referensi,no_invoice',
        '2026-12-28,PT Uji Import,,500000,BNI-PARTIAL-001,'.$invoice->invoice_no,
        '2026-12-28,PT Uji Import,100000,,BNI-OUT-001,',
        '2026-12-29,PT Uji Import,-250000,,BNI-OUT-002,',
        '2026-13-45,PT Uji Import,,100000,BNI-BAD-DATE,',
        '2026-12-30,,abc,BNI-BAD-AMOUNT,',
    ])."\r\n");

    $this->post(route('payments.import.store'), ['file' => $csv])
        ->assertRedirect(route('payments.import'));

    $result = session('import_result');

    expect($result['total_rows'])->toBe(5)
        ->and($result['imported'])->toBe(1)
        ->and($result['skipped'])->toBe(2)
        ->and($result['failed'])->toBe(2)
        ->and($result['errors'])->toHaveCount(2)
        ->and($result['errors'][0]['line'])->toBe(5)
        ->and($result['errors'][0]['message'])->toContain('Tanggal')
        ->and($result['errors'][1]['line'])->toBe(6)
        ->and($result['errors'][1]['message'])->toContain('Jumlah');

    $payment = Payment::query()->firstOrFail();
    $invoice->refresh();

    expect((float) $payment->amount)->toBe(500000.0)
        ->and($invoice->payment_status)->toBe(Invoice::PAYMENT_PARTIAL)
        ->and($invoice->paidAmount())->toBe(500000.0);
});

test('import CSV menolak duplikat referensi baik di dalam file maupun terhadap data tersimpan', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $invoice = importTestInvoice();

    // Duplikat di dalam satu file: baris ketiga memakai referensi, tanggal, dan nominal yang sama dengan baris pertama.
    $csv = importTestCsv([
        ['2026-12-28', 'PT Uji Import', '200.000', 'bni', 'transfer', 'DUP-REF-001', '', '', $invoice->invoice_no, ''],
        ['2026-12-28', 'PT Uji Import', '200.000', 'bni', 'transfer', 'DUP-REF-001', '', '', $invoice->invoice_no, ''],
        ['2026-12-28', 'PT Uji Import', '200.000', 'bni', 'transfer', 'DUP-REF-002', '', '', $invoice->invoice_no, ''],
    ]);

    $this->post(route('payments.import.store'), ['file' => $csv])->assertRedirect(route('payments.import'));

    $result = session('import_result');

    expect($result['imported'])->toBe(2)
        ->and($result['failed'])->toBe(1)
        ->and($result['errors'][0]['line'])->toBe(3)
        ->and($result['errors'][0]['message'])->toContain('duplikat');
    expect(Payment::query()->count())->toBe(2);

    // Impor ulang file yang sama: baris yang sudah tersimpan harus ditolak karena referensi + tanggal + nominal sama.
    $this->post(route('payments.import.store'), ['file' => importTestCsv([
        ['2026-12-28', 'PT Uji Import', '200.000', 'bni', 'transfer', 'DUP-REF-001', '', '', $invoice->invoice_no, ''],
        ['2026-12-29', 'PT Uji Import', '300.000', 'bni', 'transfer', 'DUP-REF-003', '', '', $invoice->invoice_no, ''],
    ])])->assertRedirect(route('payments.import'));

    $secondResult = session('import_result');

    expect($secondResult['imported'])->toBe(1)
        ->and($secondResult['failed'])->toBe(1)
        ->and($secondResult['errors'][0]['message'])->toContain('sudah tercatat');
    expect(Payment::query()->count())->toBe(3);
});

test('import CSV dapat dialokasikan ke PI dan memberi peringatan bila dokumen tidak ditemukan', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = importTestPi();
    $piTotal = round((float) $pi->total_amount, 2);

    $csv = importTestCsv([
        ['2026-12-28', '', '1.000.000', 'bni', '', 'BNI-PI-001', '', '', '', $pi->pi_no],
        ['2026-12-28', 'PT Tanpa Dokumen', '400.000', 'bca', 'transfer', 'BCA-UNKNOWN-001', '', '', 'INV-TIDAK-ADA', ''],
    ]);

    $this->post(route('payments.import.store'), ['file' => $csv])->assertRedirect(route('payments.import'));

    $result = session('import_result');

    expect($result['imported'])->toBe(2)
        ->and($result['failed'])->toBe(0)
        ->and($result['warning_count'])->toBeGreaterThanOrEqual(2);

    $piPayment = Payment::query()->where('reference_no', 'BNI-PI-001')->with('allocations')->firstOrFail();
    $unallocatedPayment = Payment::query()->where('reference_no', 'BCA-UNKNOWN-001')->with('allocations')->firstOrFail();

    expect($piPayment->customer_name)->toBe('PT Uji Import')
        ->and($piPayment->allocations)->toHaveCount(1)
        ->and($piPayment->allocations->first()->proforma_invoice_id)->toBe($pi->id)
        ->and($piPayment->allocatedAmount())->toBe(1000000.0)
        ->and($pi->refresh()->directPaidAmount())->toBe(1000000.0)
        ->and($pi->remainingAmount())->toBe(round($piTotal - 1000000, 2))
        ->and($unallocatedPayment->allocations)->toBeEmpty()
        ->and($unallocatedPayment->customer_id)->toBeNull();

    $warnings = implode(' | ', array_column($result['warnings'], 'message'));

    expect($warnings)->toContain('INV-TIDAK-ADA')
        ->and($warnings)->toContain('tidak ditemukan');
});

test('import CSV dengan nomor PI induk diarahkan ke PI Pelunasan saat DP sudah lunas', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $pi = importTestPi();
    $dpTotal = round((float) $pi->dp_amount, 2);
    $child = app(ProformaInvoiceService::class)->createPelunasan($pi);

    app(PaymentService::class)->create([
        'payment_date' => '2026-12-21',
        'customer_name' => $pi->customer_name,
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => $dpTotal,
        'allocations' => [
            ['target' => 'pi:'.$pi->id, 'amount' => $dpTotal],
        ],
    ]);

    $csv = importTestCsv([
        ['2026-12-28', '', '2.000.000', 'bni', '', 'BNI-PI-PEL-001', '', '', '', $pi->pi_no],
    ]);

    $this->post(route('payments.import.store'), ['file' => $csv])->assertRedirect(route('payments.import'));

    $result = session('import_result');
    $payment = Payment::query()->where('reference_no', 'BNI-PI-PEL-001')->with('allocations')->firstOrFail();

    expect($result['imported'])->toBe(1)
        ->and($result['failed'])->toBe(0)
        ->and($result['warning_count'])->toBe(1)
        ->and($payment->allocations)->toHaveCount(1)
        ->and($payment->allocations->first()->proforma_invoice_id)->toBe($child->id)
        ->and($payment->allocations->first()->amount)->toBe('2000000.00')
        ->and($child->refresh()->directPaidAmount())->toBe(2000000.0);
});

test('import CSV memvalidasi file dan hak akses fitur pembayaran', function () {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)
        ->get(route('payments.import'))
        ->assertOk();

    $this->post(route('payments.import.store'), [
        'file' => UploadedFile::fake()->createWithContent('mutasi.pdf', 'bukan csv'),
    ])->assertSessionHasErrors('file');

    $this->post(route('payments.import.store'), [
        'file' => UploadedFile::fake()->createWithContent('kosong.csv', ''),
    ])->assertSessionHasErrors('file');

    $this->post(route('payments.import.store'), [
        'file' => UploadedFile::fake()->createWithContent('salah-header.csv', "foo,bar\r\n1,2\r\n"),
    ])->assertSessionHasErrors('file');

    $admin = User::factory()->create();
    $this->actingAs($admin);

    $this->get(route('payments.import'))->assertForbidden();
    $this->get(route('payments.import.template'))->assertForbidden();
    $this->post(route('payments.import.store'), [
        'file' => importTestCsv([['2026-12-28', 'PT Uji', '1000', 'bni', 'transfer', 'X', '', '', '', '']]),
    ])->assertForbidden();

    app(FeatureAccess::class)->syncForUser($admin, ['payments.view']);
    $admin->refresh();

    $this->get(route('payments.outstanding'))->assertOk();
    $this->get(route('payments.import'))->assertForbidden();
    $this->post(route('payments.import.store'), [
        'file' => importTestCsv([['2026-12-28', 'PT Uji', '1000', 'bni', 'transfer', 'X', '', '', '', '']]),
    ])->assertForbidden();

    app(FeatureAccess::class)->syncForUser($admin, ['payments.view', 'payments.manage']);
    $admin->refresh();

    $this->get(route('payments.import'))->assertOk();
    $this->get(route('payments.import.template'))->assertOk();
});
