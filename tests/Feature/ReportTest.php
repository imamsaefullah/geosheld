<?php

use App\Models\CashEntry;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Payment;
use App\Models\ProformaInvoice;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\CashEntryService;
use App\Services\FeatureAccess;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\ProformaInvoiceService;
use Database\Seeders\FeatureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(FeatureSeeder::class);
});

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * @param  array<string, mixed>  $overrides
 */
function reportTestItem(array $overrides = []): Item
{
    return Item::query()->create(array_merge([
        'sku' => 'RPT-'.Str::upper(Str::random(6)),
        'name' => 'Barang Laporan',
        'unit' => 'pcs',
        'current_stock' => 20,
        'min_stock' => 10,
    ], $overrides));
}

function reportTestCustomer(array $overrides = []): Customer
{
    return Customer::query()->create(array_merge([
        'name' => 'PT Customer Laporan',
        'npwp' => 'NPWP-'.Str::upper(Str::random(12)),
        'address' => 'Jl. Laporan No. 1, Jakarta',
    ], $overrides));
}

/**
 * @param  array<string, mixed>  $overrides
 */
function reportTestMovement(Item $item, array $overrides = []): StockMovement
{
    return StockMovement::query()->create(array_merge([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_IN,
        'source' => StockMovement::SOURCE_MANUAL,
        'quantity' => 10,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ], $overrides));
}

/**
 * @param  array<string, mixed>  $overrides
 */
function reportTestInvoice(array $overrides = []): Invoice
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
        'customer_name' => 'PT Customer Laporan',
        'ppn_rate' => '12',
        'bank_code' => 'bni',
        'signer_name' => 'CHEN DAXI',
        'items' => $items,
    ], $overrides));
}

/**
 * @param  array<string, mixed>  $overrides
 */
function reportTestPi(array $overrides = []): ProformaInvoice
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
        'customer_name' => 'PT Customer Laporan',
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
 */
function reportTestPayment(array $overrides = []): Payment
{
    return app(PaymentService::class)->create(array_merge([
        'payment_date' => now()->toDateString(),
        'customer_name' => 'PT Customer Laporan',
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'amount' => 500000,
    ], $overrides));
}

test('hub laporan dapat diakses sesuai hak akses dan hanya menampilkan kartu yang diizinkan', function () {
    $this->get(route('reports.index'))->assertRedirect(route('login'));

    $superadmin = User::factory()->superadmin()->create();
    $this->actingAs($superadmin);

    $this->get(route('reports.index'))
        ->assertOk()
        ->assertSee('Laporan & Tarik Data')
        ->assertSee('Laporan Stok Barang')
        ->assertSee('Laporan Mutasi Stok')
        ->assertSee('Laporan Invoice & PI')
        ->assertSee('Laporan Piutang & Outstanding')
        ->assertSee('Laporan Pembayaran Customer')
        ->assertSee('Laporan Buku Kas')
        ->assertSee(route('reports.stock'), false)
        ->assertSee(route('reports.cash'), false);

    $admin = User::factory()->create();
    $this->actingAs($admin);

    $this->get(route('reports.index'))->assertForbidden();
    $this->get(route('reports.stock'))->assertForbidden();
    $this->get(route('reports.stock.export'))->assertForbidden();
    $this->get(route('reports.movements'))->assertForbidden();
    $this->get(route('reports.movements.export'))->assertForbidden();
    $this->get(route('reports.invoices'))->assertForbidden();
    $this->get(route('reports.invoices.export'))->assertForbidden();
    $this->get(route('reports.receivables'))->assertForbidden();
    $this->get(route('reports.receivables.export'))->assertForbidden();
    $this->get(route('reports.payments'))->assertForbidden();
    $this->get(route('reports.payments.export'))->assertForbidden();
    $this->get(route('reports.cash'))->assertForbidden();
    $this->get(route('reports.cash.export'))->assertForbidden();

    // Hanya akses barang: kartu stok saja yang muncul.
    app(FeatureAccess::class)->syncForUser($admin, ['items.view']);
    $admin->refresh();

    $this->get(route('reports.index'))
        ->assertOk()
        ->assertSee('Laporan Stok Barang')
        ->assertDontSee('Laporan Mutasi Stok')
        ->assertDontSee('Laporan Invoice & PI')
        ->assertDontSee('Laporan Piutang & Outstanding')
        ->assertDontSee('Laporan Pembayaran Customer')
        ->assertDontSee('Laporan Buku Kas');
    $this->get(route('reports.stock'))->assertOk();
    $this->get(route('reports.stock.export'))->assertOk();
    $this->get(route('reports.movements'))->assertForbidden();
    $this->get(route('reports.invoices'))->assertForbidden();
    $this->get(route('reports.receivables'))->assertForbidden();
    $this->get(route('reports.payments'))->assertForbidden();
    $this->get(route('reports.cash'))->assertForbidden();

    // Hanya akses riwayat mutasi.
    app(FeatureAccess::class)->syncForUser($admin, ['movements.view']);
    $admin->refresh();

    $this->get(route('reports.index'))
        ->assertOk()
        ->assertSee('Laporan Mutasi Stok')
        ->assertDontSee('Laporan Stok Barang')
        ->assertDontSee('Laporan Buku Kas');
    $this->get(route('reports.movements'))->assertOk();
    $this->get(route('reports.movements.export'))->assertOk();
    $this->get(route('reports.stock'))->assertForbidden();

    // Hanya akses invoice.
    app(FeatureAccess::class)->syncForUser($admin, ['invoices.view']);
    $admin->refresh();

    $this->get(route('reports.index'))
        ->assertOk()
        ->assertSee('Laporan Invoice & PI')
        ->assertDontSee('Laporan Stok Barang')
        ->assertDontSee('Laporan Piutang & Outstanding');
    $this->get(route('reports.invoices'))->assertOk();
    $this->get(route('reports.invoices.export'))->assertOk();
    $this->get(route('reports.receivables'))->assertForbidden();

    // Hanya akses pembayaran: laporan piutang, pembayaran, dan kas.
    app(FeatureAccess::class)->syncForUser($admin, ['payments.view']);
    $admin->refresh();

    $this->get(route('reports.index'))
        ->assertOk()
        ->assertSee('Laporan Piutang & Outstanding')
        ->assertSee('Laporan Pembayaran Customer')
        ->assertSee('Laporan Buku Kas')
        ->assertDontSee('Laporan Stok Barang')
        ->assertDontSee('Laporan Mutasi Stok')
        ->assertDontSee('Laporan Invoice & PI');
    $this->get(route('reports.receivables'))->assertOk();
    $this->get(route('reports.payments'))->assertOk();
    $this->get(route('reports.cash'))->assertOk();
    $this->get(route('reports.invoices'))->assertForbidden();
    $this->get(route('reports.stock'))->assertForbidden();
    $this->get(route('reports.movements'))->assertForbidden();
});

test('laporan stok menampilkan status, ringkasan mutasi periode, filter, dan export tanpa mengubah stok', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $safe = reportTestItem(['sku' => 'STK-SAFE', 'name' => 'Barang Aman', 'current_stock' => 50, 'min_stock' => 10]);
    $low = reportTestItem(['sku' => 'STK-LOW', 'name' => 'Barang Menipis', 'current_stock' => 5, 'min_stock' => 10]);
    $out = reportTestItem(['sku' => 'STK-OUT', 'name' => 'Barang Habis', 'current_stock' => 0, 'min_stock' => 10]);

    $deleted = reportTestItem(['sku' => 'STK-DEL', 'name' => 'Barang Terhapus', 'current_stock' => 99, 'min_stock' => 10]);
    $deleted->delete();

    reportTestMovement($safe, ['type' => StockMovement::TYPE_IN, 'quantity' => 20, 'moved_at' => '2026-12-10 08:00:00']);
    reportTestMovement($safe, ['type' => StockMovement::TYPE_OUT, 'quantity' => 5, 'moved_at' => '2026-12-15 09:00:00', 'reference_no' => 'OUT-SAFE']);
    reportTestMovement($low, ['type' => StockMovement::TYPE_IN, 'quantity' => 4, 'moved_at' => '2026-12-20 10:00:00', 'reference_no' => 'IN-LOW']);

    $cancelled = reportTestMovement($safe, ['type' => StockMovement::TYPE_IN, 'quantity' => 99, 'moved_at' => '2026-12-12 10:00:00', 'reference_no' => 'CANCELLED-STK']);
    StockMovement::query()->whereKey($cancelled->id)->update(['cancelled_at' => now()]);

    $movementCountBefore = StockMovement::query()->count();

    $response = $this->get(route('reports.stock'))
        ->assertOk()
        ->assertSee('Laporan Stok Barang')
        ->assertSee('STK-SAFE')
        ->assertSee('STK-LOW')
        ->assertSee('STK-OUT')
        ->assertDontSee('STK-DEL')
        ->assertSee('Aman')
        ->assertSee('Menipis')
        ->assertSee('Habis');

    $response->assertViewHas('report', function (array $report) {
        return $report['summary']['total_items'] === 3
            && $report['summary']['total_stock'] === 55
            && $report['summary']['low_stock'] === 1
            && $report['summary']['out_of_stock'] === 1
            && $report['summary']['in_qty'] === 24
            && $report['summary']['out_qty'] === 5
            && $report['summary']['net_qty'] === 19;
    });

    // Filter status.
    $this->get(route('reports.stock', ['status' => 'low']))
        ->assertOk()
        ->assertSee('Barang Menipis')
        ->assertDontSee('Barang Aman')
        ->assertDontSee('Barang Habis');

    $this->get(route('reports.stock', ['status' => 'out']))
        ->assertOk()
        ->assertSee('Barang Habis')
        ->assertDontSee('Barang Menipis');

    // Filter pencarian.
    $this->get(route('reports.stock', ['q' => 'STK-LOW']))
        ->assertOk()
        ->assertSee('Barang Menipis')
        ->assertDontSee('Barang Aman');

    // Urutan stok terbesar.
    $this->get(route('reports.stock', ['sort' => 'stock_desc']))
        ->assertOk()
        ->assertSeeInOrder(['Barang Aman', 'Barang Menipis', 'Barang Habis']);

    // Filter periode hanya memengaruhi total mutasi.
    $this->get(route('reports.stock', ['date_from' => '2026-12-16', 'date_to' => '2026-12-31']))
        ->assertOk()
        ->assertViewHas('report', function (array $report) {
            return $report['summary']['in_qty'] === 4
                && $report['summary']['out_qty'] === 0
                && $report['summary']['total_stock'] === 55;
        });

    // Export CSV mengikuti filter.
    $export = $this->get(route('reports.stock.export'))->assertOk();
    $csv = $export->getContent();

    expect($csv)->toContain('SKU,"Nama Barang",Satuan,"Stok Saat Ini","Stok Minimum",Status,"Masuk Periode","Keluar Periode","Selisih Periode"')
        ->and($csv)->toContain('STK-SAFE')
        ->and($csv)->toContain('STK-LOW')
        ->and($csv)->toContain('STK-OUT')
        ->and($csv)->not->toContain('STK-DEL')
        ->and($csv)->not->toContain('CANCELLED-STK')
        ->and($export->headers->get('content-disposition'))->toContain('laporan-stok-');

    $filteredCsv = $this->get(route('reports.stock.export', ['status' => 'out']))->assertOk()->getContent();

    expect($filteredCsv)->toContain('STK-OUT')
        ->and($filteredCsv)->not->toContain('STK-SAFE');

    // Pengguna tanpa akses mutasi tidak melihat kolom mutasi.
    $admin = User::factory()->create();
    app(FeatureAccess::class)->syncForUser($admin, ['items.view']);
    $this->actingAs($admin->refresh());

    $this->get(route('reports.stock'))
        ->assertOk()
        ->assertViewHas('includeMovements', false)
        ->assertDontSee('Masuk Periode')
        ->assertSee('tidak memiliki akses fitur Riwayat Mutasi');

    $limitedCsv = $this->get(route('reports.stock.export'))->assertOk()->getContent();

    expect($limitedCsv)->toContain('SKU,"Nama Barang",Satuan,"Stok Saat Ini","Stok Minimum",Status')
        ->and($limitedCsv)->not->toContain('Masuk Periode');

    // Laporan tidak mengubah stok maupun mutasi.
    expect($safe->refresh()->current_stock)->toBe(50)
        ->and($low->refresh()->current_stock)->toBe(5)
        ->and($out->refresh()->current_stock)->toBe(0)
        ->and(StockMovement::query()->count())->toBe($movementCountBefore);
});

test('laporan mutasi stok memfilter mutasi aktif dan mengekspor CSV sesuai filter', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $itemA = reportTestItem(['sku' => 'MUT-A', 'name' => 'Barang Mutasi A']);
    $itemB = reportTestItem(['sku' => 'MUT-B', 'name' => 'Barang Mutasi B']);
    $customer = reportTestCustomer(['name' => 'PT Mutasi Jaya']);

    reportTestMovement($itemA, [
        'type' => StockMovement::TYPE_IN,
        'source' => StockMovement::SOURCE_MANUAL,
        'quantity' => 10,
        'reference_no' => 'REF-MANUAL-1',
        'moved_at' => '2026-12-10 08:00:00',
    ]);
    reportTestMovement($itemB, [
        'type' => StockMovement::TYPE_OUT,
        'source' => StockMovement::SOURCE_PRODUCTION,
        'quantity' => 4,
        'customer_id' => $customer->id,
        'reference_no' => 'REF-PROD',
        'note' => 'Pemakaian produksi',
        'moved_at' => '2026-12-12 09:30:00',
    ]);
    reportTestMovement($itemA, [
        'type' => StockMovement::TYPE_IN,
        'source' => StockMovement::SOURCE_MANUAL,
        'quantity' => 7,
        'reference_no' => 'REF-MANUAL-2',
        'moved_at' => '2026-12-20 11:00:00',
    ]);

    $cancelled = reportTestMovement($itemA, [
        'type' => StockMovement::TYPE_OUT,
        'quantity' => 99,
        'reference_no' => 'REF-CANCELLED',
        'moved_at' => '2026-12-13 10:00:00',
    ]);
    StockMovement::query()->whereKey($cancelled->id)->update(['cancelled_at' => now()]);

    $response = $this->get(route('reports.movements'))
        ->assertOk()
        ->assertSee('Laporan Mutasi Stok')
        ->assertSee('REF-MANUAL-1')
        ->assertSee('REF-PROD')
        ->assertSee('REF-MANUAL-2')
        ->assertSee('PT Mutasi Jaya')
        ->assertDontSee('REF-CANCELLED');

    $response->assertViewHas('report', function (array $report) {
        return $report['summary']['count'] === 3
            && $report['summary']['in_count'] === 2
            && $report['summary']['out_count'] === 1
            && $report['summary']['in_qty'] === 17
            && $report['summary']['out_qty'] === 4
            && $report['summary']['net_qty'] === 13;
    });

    $this->get(route('reports.movements', ['type' => 'out']))
        ->assertOk()
        ->assertSee('REF-PROD')
        ->assertDontSee('REF-MANUAL-1');

    $this->get(route('reports.movements', ['source' => 'production']))
        ->assertOk()
        ->assertSee('REF-PROD')
        ->assertDontSee('REF-MANUAL-2');

    $this->get(route('reports.movements', ['item_id' => $itemA->id]))
        ->assertOk()
        ->assertSee('REF-MANUAL-1')
        ->assertDontSee('REF-PROD');

    $this->get(route('reports.movements', ['date_from' => '2026-12-11', 'date_to' => '2026-12-15']))
        ->assertOk()
        ->assertSee('REF-PROD')
        ->assertDontSee('REF-MANUAL-1')
        ->assertDontSee('REF-MANUAL-2');

    $this->get(route('reports.movements', ['q' => 'REF-PROD']))
        ->assertOk()
        ->assertSee('REF-PROD')
        ->assertDontSee('REF-MANUAL-2');

    $export = $this->get(route('reports.movements.export', ['type' => 'in']))->assertOk();
    $csv = $export->getContent();

    expect($csv)->toContain('Tanggal,SKU,"Nama Barang",Satuan,Jenis,Sumber,Jumlah,Customer,"No. Referensi",Catatan')
        ->and($csv)->toContain('REF-MANUAL-1')
        ->and($csv)->toContain('REF-MANUAL-2')
        ->and($csv)->not->toContain('REF-PROD')
        ->and($csv)->not->toContain('REF-CANCELLED')
        ->and($export->headers->get('content-disposition'))->toContain('laporan-mutasi-stok-');
});

test('laporan invoice dan PI menampilkan ringkasan status pembayaran serta filter dan export', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $unpaid = reportTestInvoice([
        'invoice_date' => '2026-12-10',
        'customer_name' => 'PT Alpha Invoice',
    ]);
    $partial = reportTestInvoice([
        'invoice_date' => '2026-11-05',
        'customer_name' => 'PT Beta Invoice',
    ]);
    $pi = reportTestPi([
        'pi_date' => '2026-12-15',
        'customer_name' => 'PT Gamma PI',
    ]);

    Carbon::setTestNow('2026-12-28 10:00:00');
    $pelunasan = app(ProformaInvoiceService::class)->createPelunasan($pi);
    $pelunasan->forceFill(['pi_date' => '2026-12-16'])->save();

    $partialTotal = round((float) $partial->total_amount, 2);
    $unpaidTotal = round((float) $unpaid->total_amount, 2);
    $piTotal = round((float) $pi->total_amount, 2);

    reportTestPayment([
        'payment_date' => '2026-12-18',
        'customer_name' => 'PT Beta Invoice',
        'amount' => 300000,
        'allocations' => [
            ['target' => 'invoice:'.$partial->id, 'amount' => 300000],
        ],
    ]);

    $response = $this->get(route('reports.invoices'))
        ->assertOk()
        ->assertSee('Laporan Invoice & PI')
        ->assertSee($unpaid->invoice_no)
        ->assertSee($partial->invoice_no)
        ->assertSee($pi->pi_no)
        ->assertSee($pelunasan->pi_no)
        ->assertSee('PT Alpha Invoice')
        ->assertSee('PT Beta Invoice')
        ->assertSee('PT Gamma PI')
        ->assertSee('PI DP 30%')
        ->assertSee('PI Pelunasan 70%')
        ->assertSee('Belum Bayar')
        ->assertSee('Dibayar Sebagian');

    $response->assertViewHas('report', function (array $report) use ($partialTotal, $unpaidTotal, $piTotal) {
        $summary = $report['summary'];

        return $summary['invoice_count'] === 2
            && $summary['pi_count'] === 2
            && abs($summary['invoice_total'] - ($partialTotal + $unpaidTotal)) < 0.01
            && abs($summary['pi_total'] - $piTotal) < 0.01
            && abs($summary['invoice_paid'] - 300000.0) < 0.01
            && abs($summary['invoice_outstanding'] - ($partialTotal + $unpaidTotal - 300000)) < 0.01
            && abs($summary['pi_outstanding'] - $piTotal) < 0.01
            && $summary['invoice_unpaid_count'] === 2
            && $summary['pi_unpaid_count'] === 2;
    });

    $this->get(route('reports.invoices', ['type' => 'invoice']))
        ->assertOk()
        ->assertSee($unpaid->invoice_no)
        ->assertSee($partial->invoice_no)
        ->assertDontSee($pi->pi_no)
        ->assertDontSee($pelunasan->pi_no);

    $this->get(route('reports.invoices', ['type' => 'pi']))
        ->assertOk()
        ->assertSee($pi->pi_no)
        ->assertSee($pelunasan->pi_no)
        ->assertSee('PI DP 30%')
        ->assertSee('PI Pelunasan 70%')
        ->assertDontSee($unpaid->invoice_no)
        ->assertDontSee($partial->invoice_no);

    $piCsv = $this->get(route('reports.invoices.export', ['type' => 'pi']))->assertOk()->getContent();
    expect($piCsv)->toContain('PI DP 30%')
        ->and($piCsv)->toContain('PI Pelunasan 70%')
        ->and($piCsv)->toContain($pi->pi_no)
        ->and($piCsv)->toContain($pelunasan->pi_no);

    $this->get(route('reports.invoices', ['status' => 'partial']))
        ->assertOk()
        ->assertSee($partial->invoice_no)
        ->assertDontSee($unpaid->invoice_no)
        ->assertDontSee($pi->pi_no)
        ->assertDontSee($pelunasan->pi_no);

    $this->get(route('reports.invoices', ['q' => 'Gamma PI']))
        ->assertOk()
        ->assertSee($pi->pi_no)
        ->assertSee($pelunasan->pi_no)
        ->assertDontSee($unpaid->invoice_no);

    $this->get(route('reports.invoices', ['date_from' => '2026-12-01', 'date_to' => '2026-12-31']))
        ->assertOk()
        ->assertSee($unpaid->invoice_no)
        ->assertSee($pi->pi_no)
        ->assertSee($pelunasan->pi_no)
        ->assertDontSee($partial->invoice_no);

    $export = $this->get(route('reports.invoices.export', ['type' => 'invoice']))->assertOk();
    $csv = $export->getContent();

    expect($csv)->toContain('"Tipe Dokumen",Nomor,Tanggal,Customer,"No. PO",Total,Dibayar,Sisa,Status')
        ->and($csv)->toContain($unpaid->invoice_no)
        ->and($csv)->toContain($partial->invoice_no)
        ->and($csv)->not->toContain($pi->pi_no)
        ->and($csv)->toContain('300000.00')
        ->and($export->headers->get('content-disposition'))->toContain('laporan-invoice-pi-');
});

test('laporan piutang memakai ulang perhitungan outstanding dan mengekspor CSV', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $oldInvoice = reportTestInvoice([
        'invoice_date' => now()->subDays(95)->toDateString(),
        'customer_name' => 'PT Piutang Lama',
    ]);
    $pi = reportTestPi([
        'pi_date' => now()->subDays(5)->toDateString(),
        'customer_name' => 'PT Piutang PI',
    ]);

    $oldTotal = round((float) $oldInvoice->total_amount, 2);
    $piTotal = round((float) $pi->total_amount, 2);

    $response = $this->get(route('reports.receivables'))
        ->assertOk()
        ->assertSee('Laporan Piutang & Outstanding')
        ->assertSee($oldInvoice->invoice_no)
        ->assertSee($pi->pi_no)
        ->assertSee('PT Piutang Lama')
        ->assertSee('PT Piutang PI')
        ->assertSee('PI Belum Ditagihkan');

    $response->assertViewHas('report', function (array $report) use ($oldTotal, $piTotal) {
        return count($report['documents']) === 2
            && abs($report['summary']['invoice_outstanding'] - $oldTotal) < 0.01
            && abs($report['summary']['pi_outstanding'] - $piTotal) < 0.01
            && abs($report['summary']['total_outstanding'] - ($oldTotal + $piTotal)) < 0.01
            && $report['summary']['customer_count'] === 2
            && abs($report['aging']['over_90'] - $oldTotal) < 0.01;
    });

    $this->get(route('reports.receivables', ['type' => 'pi']))
        ->assertOk()
        ->assertSee($pi->pi_no)
        ->assertDontSee($oldInvoice->invoice_no);

    $this->get(route('reports.receivables', ['aging' => 'over_90']))
        ->assertOk()
        ->assertSee($oldInvoice->invoice_no)
        ->assertDontSee($pi->pi_no);

    $this->get(route('reports.receivables', ['q' => 'Piutang PI']))
        ->assertOk()
        ->assertSee($pi->pi_no)
        ->assertDontSee($oldInvoice->invoice_no);

    $export = $this->get(route('reports.receivables.export', ['type' => 'invoice']))->assertOk();
    $csv = $export->getContent();

    expect($csv)->toContain('Customer,Total,Dibayar,Outstanding,Keterangan')
        ->and($csv)->toContain($oldInvoice->invoice_no)
        ->and($csv)->not->toContain($pi->pi_no)
        ->and($export->headers->get('content-disposition'))->toContain('laporan-piutang-');
});

test('laporan pembayaran customer merekap total, bank, metode, status, dan export CSV', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $invoice = reportTestInvoice([
        'invoice_date' => '2026-12-01',
        'customer_name' => 'PT Bayar Satu',
    ]);

    $partialPayment = reportTestPayment([
        'payment_date' => '2026-12-20',
        'customer_name' => 'PT Bayar Satu',
        'bank_code' => 'bni',
        'method' => Payment::METHOD_TRANSFER,
        'reference_no' => 'TRX-BNI-1',
        'amount' => 1200000,
        'allocations' => [
            ['target' => 'invoice:'.$invoice->id, 'amount' => 1000000],
        ],
    ]);
    $cashPayment = reportTestPayment([
        'payment_date' => '2026-12-21',
        'customer_name' => 'PT Bayar Dua',
        'bank_code' => null,
        'method' => Payment::METHOD_CASH,
        'reference_no' => 'TRX-TUNAI',
        'amount' => 500000,
    ]);
    $oldPayment = reportTestPayment([
        'payment_date' => '2026-11-15',
        'customer_name' => 'PT Bayar Tiga',
        'bank_code' => 'mandiri',
        'method' => Payment::METHOD_TRANSFER,
        'reference_no' => 'TRX-MANDIRI',
        'amount' => 2000000,
    ]);

    $response = $this->get(route('reports.payments'))
        ->assertOk()
        ->assertSee('Laporan Pembayaran Customer')
        ->assertSee($partialPayment->payment_no)
        ->assertSee($cashPayment->payment_no)
        ->assertSee($oldPayment->payment_no)
        ->assertSee('PT Bayar Satu')
        ->assertSee('PT Bayar Dua')
        ->assertSee('PT Bayar Tiga')
        ->assertSee('Rekap per Bank Sumber Mutasi')
        ->assertSee('Rekap per Metode Pembayaran');

    $response->assertViewHas('report', function (array $report) {
        $summary = $report['summary'];
        $banks = collect($report['by_bank'])->keyBy('key');
        $methods = collect($report['by_method'])->keyBy('key');

        return $summary['count'] === 3
            && abs($summary['total'] - 3700000.0) < 0.01
            && abs($summary['allocated'] - 1000000.0) < 0.01
            && abs($summary['unallocated'] - 2700000.0) < 0.01
            && $banks['bni']['count'] === 1
            && abs($banks['bni']['total'] - 1200000.0) < 0.01
            && abs($banks['none']['total'] - 500000.0) < 0.01
            && abs($banks['mandiri']['total'] - 2000000.0) < 0.01
            && $methods['transfer']['count'] === 2
            && abs($methods['transfer']['total'] - 3200000.0) < 0.01
            && $methods['tunai']['count'] === 1
            && abs($methods['tunai']['total'] - 500000.0) < 0.01;
    });

    $this->get(route('reports.payments', ['bank' => 'bni']))
        ->assertOk()
        ->assertSee($partialPayment->payment_no)
        ->assertDontSee($cashPayment->payment_no)
        ->assertDontSee($oldPayment->payment_no);

    $this->get(route('reports.payments', ['method' => 'tunai']))
        ->assertOk()
        ->assertSee($cashPayment->payment_no)
        ->assertDontSee($partialPayment->payment_no);

    $this->get(route('reports.payments', ['status' => 'unallocated']))
        ->assertOk()
        ->assertSee($cashPayment->payment_no)
        ->assertSee($oldPayment->payment_no)
        ->assertDontSee($partialPayment->payment_no);

    $this->get(route('reports.payments', ['status' => 'partial']))
        ->assertOk()
        ->assertSee($partialPayment->payment_no)
        ->assertDontSee($cashPayment->payment_no);

    $this->get(route('reports.payments', ['date_from' => '2026-12-01', 'date_to' => '2026-12-31']))
        ->assertOk()
        ->assertSee($partialPayment->payment_no)
        ->assertSee($cashPayment->payment_no)
        ->assertDontSee($oldPayment->payment_no);

    $this->get(route('reports.payments', ['q' => 'Bayar Tiga']))
        ->assertOk()
        ->assertSee($oldPayment->payment_no)
        ->assertDontSee($partialPayment->payment_no);

    $export = $this->get(route('reports.payments.export', ['method' => 'transfer']))->assertOk();
    $csv = $export->getContent();

    expect($csv)->toContain('Tanggal,"No. Pembayaran",Customer,Bank,Metode,Referensi,Jumlah,Teralokasi,"Belum Teralokasi","Status Alokasi",Alokasi,Catatan')
        ->and($csv)->toContain($partialPayment->payment_no)
        ->and($csv)->toContain($oldPayment->payment_no)
        ->and($csv)->not->toContain($cashPayment->payment_no)
        ->and($csv)->toContain('1200000.00')
        ->and($csv)->toContain('1000000.00')
        ->and($csv)->toContain('200000.00')
        ->and($csv)->toContain('2000000.00')
        ->and($export->headers->get('content-disposition'))->toContain('laporan-pembayaran-');
});

test('laporan buku kas merekap kategori, metode, saldo berjalan, filter, dan export CSV tanpa mengubah stok', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $item = reportTestItem(['current_stock' => 75]);
    $service = app(CashEntryService::class);

    $outFirst = $service->create([
        'entry_date' => '2026-12-18',
        'type' => CashEntry::TYPE_OUT,
        'category' => 'Operasional Kantor',
        'description' => 'Biaya operasional awal',
        'amount' => '200.000',
        'method' => 'tunai',
    ]);
    $in = $service->create([
        'entry_date' => '2026-12-20',
        'type' => CashEntry::TYPE_IN,
        'category' => 'Penjualan Tunai',
        'description' => 'Penerimaan penjualan',
        'amount' => '1.000.000',
        'method' => 'transfer',
        'bank_code' => 'bni',
    ]);
    $outLast = $service->create([
        'entry_date' => '2026-12-25',
        'type' => CashEntry::TYPE_OUT,
        'category' => 'Operasional Kantor',
        'description' => 'Biaya operasional akhir',
        'amount' => '300.000',
        'method' => 'transfer',
        'bank_code' => 'bni',
    ]);

    $response = $this->get(route('reports.cash'))
        ->assertOk()
        ->assertSee('Laporan Buku Kas')
        ->assertSee($outFirst->entry_no)
        ->assertSee($in->entry_no)
        ->assertSee($outLast->entry_no)
        ->assertSee('Biaya operasional awal')
        ->assertSee('Penerimaan penjualan')
        ->assertSee('Rekap per Kategori')
        ->assertSee('Rekap per Metode');

    $response->assertViewHas('report', function (array $report) use ($outFirst, $in, $outLast) {
        $summary = $report['summary'];
        $categories = collect($report['categories'])->keyBy('label');
        $methods = collect($report['methods'])->keyBy('label');

        return $summary['income'] === 1000000.0
            && $summary['expense'] === 500000.0
            && $summary['net'] === 500000.0
            && $summary['count'] === 3
            && $summary['current_balance'] === 500000.0
            && $report['runningBalances'][$outFirst->id] === -200000.0
            && $report['runningBalances'][$in->id] === 800000.0
            && $report['runningBalances'][$outLast->id] === 500000.0
            && $categories['Operasional Kantor']['count'] === 2
            && $categories['Operasional Kantor']['expense'] === 500000.0
            && $categories['Penjualan Tunai']['income'] === 1000000.0
            && $methods['Tunai']['count'] === 1
            && $methods['Transfer Bank']['count'] === 2
            && $methods['Transfer Bank']['income'] === 1000000.0
            && $methods['Transfer Bank']['expense'] === 300000.0
            && $report['summary']['closing_balance'] === 500000.0;
    });

    $this->get(route('reports.cash', ['type' => 'in']))
        ->assertOk()
        ->assertSee('Penerimaan penjualan')
        ->assertDontSee('Biaya operasional awal');

    $this->get(route('reports.cash', ['method' => 'tunai']))
        ->assertOk()
        ->assertSee('Biaya operasional awal')
        ->assertDontSee('Penerimaan penjualan');

    $this->get(route('reports.cash', ['q' => 'operasional']))
        ->assertOk()
        ->assertSee('Biaya operasional awal')
        ->assertSee('Biaya operasional akhir')
        ->assertDontSee('Penerimaan penjualan');

    $this->get(route('reports.cash', ['date_from' => '2026-12-19', 'date_to' => '2026-12-31']))
        ->assertOk()
        ->assertSee('Penerimaan penjualan')
        ->assertSee('Biaya operasional akhir')
        ->assertDontSee('Biaya operasional awal')
        ->assertSee('Saldo sebelum 19/12/2026')
        ->assertViewHas('report', function (array $report) {
            return $report['summary']['opening_balance'] === -200000.0
                && $report['summary']['income'] === 1000000.0
                && $report['summary']['expense'] === 300000.0
                && $report['summary']['closing_balance'] === 500000.0
                && $report['summary']['current_balance'] === 500000.0;
        });

    $export = $this->get(route('reports.cash.export', ['type' => 'out']))->assertOk();
    $csv = $export->getContent();

    expect($csv)->toContain('Tanggal,"No. Entri",Jenis,Kategori,Keterangan,Metode,Bank,Referensi,Masuk,Keluar,"Saldo Berjalan",Catatan')
        ->and($csv)->toContain('Biaya operasional awal')
        ->and($csv)->toContain('Biaya operasional akhir')
        ->and($csv)->not->toContain('Penerimaan penjualan')
        ->and($csv)->toContain('300000.00')
        ->and($export->headers->get('content-disposition'))->toContain('laporan-buku-kas-');

    // Laporan kas tidak menyentuh stok.
    expect($item->refresh()->current_stock)->toBe(75)
        ->and(StockMovement::query()->count())->toBe(0);
});
