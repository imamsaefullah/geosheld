<?php

use App\Models\CashEntry;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\CashEntryService;
use App\Services\FeatureAccess;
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
function cashEntryPayload(array $overrides = []): array
{
    return array_merge([
        'entry_no' => '',
        'entry_date' => '2026-12-20',
        'type' => CashEntry::TYPE_IN,
        'category' => 'Penjualan Tunai',
        'description' => 'Penjualan tunai geotextile',
        'amount' => '1.000.000',
        'method' => 'tunai',
        'bank_code' => '',
        'reference_no' => 'KW-001',
        'note' => 'Catatan kas',
    ], $overrides);
}

test('kas masuk dan kas keluar dapat dicatat, diubah, dan dihapus tanpa mengubah stok', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $item = Item::query()->create([
        'sku' => 'KAS-STOCK-01',
        'name' => 'Geotextile Uji Kas',
        'unit' => 'm2',
        'current_stock' => 100,
        'min_stock' => 5,
    ]);

    $this->get(route('cash-entries.index'))
        ->assertOk()
        ->assertSee('Kas In/Out')
        ->assertSee('Saldo Kas Saat Ini');

    $this->get(route('cash-entries.create', ['type' => 'out']))
        ->assertOk()
        ->assertSee('Catat Entri Kas');

    $this->post(route('cash-entries.store'), cashEntryPayload([
        'amount' => '1.250.000,50',
        'bank_code' => 'bni',
        'method' => 'transfer',
    ]))->assertRedirect(route('cash-entries.index'))
        ->assertSessionHas('success');

    $income = CashEntry::query()->firstOrFail();

    expect($income->entry_no)->toBe('001/KAS/SCPD/XII/2026')
        ->and($income->type)->toBe(CashEntry::TYPE_IN)
        ->and((float) $income->amount)->toBe(1250000.5)
        ->and($income->method)->toBe('transfer')
        ->and($income->bank_code)->toBe('bni')
        ->and($income->entry_date->format('Y-m-d'))->toBe('2026-12-20');

    $this->post(route('cash-entries.store'), cashEntryPayload([
        'entry_date' => '2026-12-21',
        'type' => CashEntry::TYPE_OUT,
        'category' => 'Pembelian Bahan',
        'description' => 'Beli bahan baku',
        'amount' => '500.000',
        'reference_no' => 'NOTA-002',
    ]))->assertRedirect(route('cash-entries.index'));

    $expense = CashEntry::query()->where('type', CashEntry::TYPE_OUT)->firstOrFail();

    expect($expense->entry_no)->toBe('002/KAS/SCPD/XII/2026');

    $this->get(route('cash-entries.index'))
        ->assertOk()
        ->assertSee('Penjualan tunai geotextile')
        ->assertSee('Beli bahan baku')
        ->assertSee('1.250.000')
        ->assertSee('500.000');

    $this->get(route('cash-entries.edit', $expense))
        ->assertOk()
        ->assertSee($expense->entry_no);

    $this->put(route('cash-entries.update', $expense), cashEntryPayload([
        'entry_no' => $expense->entry_no,
        'entry_date' => '2026-12-21',
        'type' => CashEntry::TYPE_OUT,
        'category' => 'Operasional Kantor',
        'description' => 'Biaya operasional kantor',
        'amount' => '250.000',
        'reference_no' => 'NOTA-002',
        'note' => '',
    ]))->assertRedirect(route('cash-entries.index'))
        ->assertSessionHas('success');

    $expense->refresh();

    expect($expense->description)->toBe('Biaya operasional kantor')
        ->and($expense->category)->toBe('Operasional Kantor')
        ->and((float) $expense->amount)->toBe(250000.0)
        ->and($expense->note)->toBeNull();

    $this->delete(route('cash-entries.destroy', $expense))
        ->assertRedirect(route('cash-entries.index'))
        ->assertSessionHas('success');

    expect(CashEntry::query()->count())->toBe(1)
        ->and(CashEntry::query()->firstOrFail()->entry_no)->toBe('001/KAS/SCPD/XII/2026')
        ->and($item->refresh()->current_stock)->toBe(100)
        ->and(StockMovement::query()->count())->toBe(0);
});

test('saldo berjalan dihitung dari urutan tanggal dan entri, serta berubah saat entri diubah atau dihapus', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    // Sengaja input tidak berurutan tanggal untuk menguji urutan saldo berjalan.
    $this->post(route('cash-entries.store'), cashEntryPayload([
        'entry_date' => '2026-12-20',
        'amount' => '1.000.000',
        'description' => 'Penerimaan utama',
    ]))->assertRedirect();

    $this->post(route('cash-entries.store'), cashEntryPayload([
        'entry_date' => '2026-12-18',
        'type' => CashEntry::TYPE_OUT,
        'amount' => '200.000',
        'description' => 'Pengeluaran awal',
        'reference_no' => 'OUT-001',
    ]))->assertRedirect();

    $this->post(route('cash-entries.store'), cashEntryPayload([
        'entry_date' => '2026-12-25',
        'type' => CashEntry::TYPE_OUT,
        'amount' => '300.000',
        'description' => 'Pengeluaran akhir',
        'reference_no' => 'OUT-002',
    ]))->assertRedirect();

    $entries = CashEntry::query()->get()->keyBy('description');
    $service = app(CashEntryService::class);
    $report = $service->report([]);

    expect($report['summary']['income'])->toBe(1000000.0)
        ->and($report['summary']['expense'])->toBe(500000.0)
        ->and($report['summary']['net'])->toBe(500000.0)
        ->and($report['summary']['current_balance'])->toBe(500000.0)
        ->and($report['runningBalances'][$entries['Pengeluaran awal']->id])->toBe(-200000.0)
        ->and($report['runningBalances'][$entries['Penerimaan utama']->id])->toBe(800000.0)
        ->and($report['runningBalances'][$entries['Pengeluaran akhir']->id])->toBe(500000.0);

    // Urutan tampilan terbaru lebih dulu.
    expect($report['entries']->pluck('description')->all())->toBe([
        'Pengeluaran akhir',
        'Penerimaan utama',
        'Pengeluaran awal',
    ]);

    $this->get(route('cash-entries.index'))
        ->assertOk()
        ->assertSeeInOrder(['Pengeluaran akhir', 'Penerimaan utama', 'Pengeluaran awal']);

    // Ubah pengeluaran awal menjadi kas masuk 300.000.
    $this->put(route('cash-entries.update', $entries['Pengeluaran awal']), cashEntryPayload([
        'entry_no' => $entries['Pengeluaran awal']->entry_no,
        'entry_date' => '2026-12-18',
        'type' => CashEntry::TYPE_IN,
        'description' => 'Pengeluaran awal',
        'amount' => '300.000',
        'reference_no' => 'OUT-001',
    ]))->assertRedirect();

    $report = $service->report([]);

    expect($report['summary']['income'])->toBe(1300000.0)
        ->and($report['summary']['expense'])->toBe(300000.0)
        ->and($report['summary']['current_balance'])->toBe(1000000.0)
        ->and($report['runningBalances'][$entries['Pengeluaran awal']->id])->toBe(300000.0)
        ->and($report['runningBalances'][$entries['Penerimaan utama']->id])->toBe(1300000.0)
        ->and($report['runningBalances'][$entries['Pengeluaran akhir']->id])->toBe(1000000.0);

    $this->delete(route('cash-entries.destroy', $entries['Pengeluaran akhir']))
        ->assertRedirect(route('cash-entries.index'));

    $report = $service->report([]);

    expect($report['summary']['expense'])->toBe(0.0)
        ->and($report['summary']['current_balance'])->toBe(1300000.0);
});

test('filter periode menampilkan saldo awal periode dan ringkasan sesuai filter', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->post(route('cash-entries.store'), cashEntryPayload([
        'entry_date' => '2026-12-18',
        'type' => CashEntry::TYPE_OUT,
        'amount' => '200.000',
        'description' => 'Sebelum periode',
        'method' => 'tunai',
    ]))->assertRedirect();

    $this->post(route('cash-entries.store'), cashEntryPayload([
        'entry_date' => '2026-12-20',
        'type' => CashEntry::TYPE_IN,
        'amount' => '1.000.000',
        'description' => 'Dalam periode masuk',
        'method' => 'transfer',
    ]))->assertRedirect();

    $this->post(route('cash-entries.store'), cashEntryPayload([
        'entry_date' => '2026-12-25',
        'type' => CashEntry::TYPE_OUT,
        'amount' => '300.000',
        'description' => 'Dalam periode keluar',
        'method' => 'transfer',
    ]))->assertRedirect();

    $report = app(CashEntryService::class)->report([
        'date_from' => '2026-12-20',
        'date_to' => '2026-12-31',
        'type' => 'in',
    ]);

    expect($report['filters']['date_from'])->toBe('2026-12-20')
        ->and($report['entries']->total())->toBe(1)
        ->and($report['entries']->first()->description)->toBe('Dalam periode masuk')
        ->and($report['summary']['opening_balance'])->toBe(-200000.0)
        ->and($report['summary']['income'])->toBe(1000000.0)
        ->and($report['summary']['expense'])->toBe(0.0)
        ->and($report['summary']['net'])->toBe(1000000.0)
        ->and($report['summary']['closing_balance'])->toBe(800000.0)
        ->and($report['summary']['current_balance'])->toBe(500000.0);

    $this->get(route('cash-entries.index', [
        'date_from' => '2026-12-20',
        'date_to' => '2026-12-31',
    ]))
        ->assertOk()
        ->assertSee('Dalam periode masuk')
        ->assertSee('Dalam periode keluar')
        ->assertDontSee('Sebelum periode')
        ->assertSee('Saldo sebelum 20/12/2026');

    $this->get(route('cash-entries.index', ['q' => 'periode keluar']))
        ->assertOk()
        ->assertSee('Dalam periode keluar')
        ->assertDontSee('Dalam periode masuk');

    $this->get(route('cash-entries.index', ['method' => 'tunai']))
        ->assertOk()
        ->assertSee('Sebelum periode')
        ->assertDontSee('Dalam periode keluar');
});

test('export CSV buku kas mengikuti filter dan memuat kolom masuk keluar saldo', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->post(route('cash-entries.store'), cashEntryPayload([
        'entry_date' => '2026-12-20',
        'amount' => '1.000.000',
        'description' => 'Kas masuk utama',
    ]))->assertRedirect();

    $this->post(route('cash-entries.store'), cashEntryPayload([
        'entry_date' => '2026-12-21',
        'type' => CashEntry::TYPE_OUT,
        'amount' => '250.000',
        'description' => 'Kas keluar operasional',
        'reference_no' => 'OUT-009',
    ]))->assertRedirect();

    $response = $this->get(route('cash-entries.export'))->assertOk();
    $csv = $response->getContent();

    expect($csv)->toContain('Tanggal')
        ->and($csv)->toContain('Masuk')
        ->and($csv)->toContain('Keluar')
        ->and($csv)->toContain('Saldo Berjalan')
        ->and($csv)->toContain('Kas masuk utama')
        ->and($csv)->toContain('Kas keluar operasional')
        ->and($csv)->toContain('1000000.00')
        ->and($csv)->toContain('250000.00')
        ->and($response->headers->get('content-disposition'))->toContain('buku-kas-');

    $filtered = $this->get(route('cash-entries.export', ['type' => 'out']))->assertOk()->getContent();

    expect($filtered)->toContain('Kas keluar operasional')
        ->and($filtered)->not->toContain('Kas masuk utama');
});

test('validasi entri kas dan hak akses fitur pembayaran diterapkan', function () {
    $superadmin = User::factory()->superadmin()->create();
    $this->actingAs($superadmin);

    $existing = app(CashEntryService::class)->create(cashEntryPayload([
        'amount' => '100.000',
        'description' => 'Entri awal',
    ]));

    $this->post(route('cash-entries.store'), cashEntryPayload([
        'entry_no' => $existing->entry_no,
        'entry_date' => '',
        'type' => 'transfer',
        'description' => '',
        'amount' => '0',
        'method' => 'salah',
        'bank_code' => 'tidak-ada',
    ]))->assertSessionHasErrors(['entry_no', 'entry_date', 'type', 'description', 'amount', 'method', 'bank_code']);

    $this->put(route('cash-entries.update', $existing), cashEntryPayload([
        'entry_no' => $existing->entry_no,
        'entry_date' => '2026-12-22',
        'description' => 'Entri awal diperbarui',
        'amount' => '150.000',
    ]))->assertRedirect(route('cash-entries.index'));

    expect($existing->refresh()->description)->toBe('Entri awal diperbarui')
        ->and((float) $existing->amount)->toBe(150000.0);

    $admin = User::factory()->create();
    $this->actingAs($admin);

    $this->get(route('cash-entries.index'))->assertForbidden();
    $this->get(route('cash-entries.export'))->assertForbidden();
    $this->get(route('cash-entries.create'))->assertForbidden();
    $this->post(route('cash-entries.store'), cashEntryPayload())->assertForbidden();
    $this->get(route('cash-entries.edit', $existing))->assertForbidden();
    $this->put(route('cash-entries.update', $existing), cashEntryPayload())->assertForbidden();
    $this->delete(route('cash-entries.destroy', $existing))->assertForbidden();

    app(FeatureAccess::class)->syncForUser($admin, ['payments.view']);
    $admin->refresh();

    $this->get(route('cash-entries.index'))
        ->assertOk()
        ->assertSee('Kas In/Out')
        ->assertDontSee('Kas Masuk</a>', false);
    $this->get(route('cash-entries.export'))->assertOk();
    $this->get(route('cash-entries.create'))->assertForbidden();
    $this->post(route('cash-entries.store'), cashEntryPayload())->assertForbidden();
    $this->put(route('cash-entries.update', $existing), cashEntryPayload())->assertForbidden();
    $this->delete(route('cash-entries.destroy', $existing))->assertForbidden();

    app(FeatureAccess::class)->syncForUser($admin, ['payments.view', 'payments.manage']);
    $admin->refresh();

    $this->get(route('cash-entries.create'))->assertOk();
    $this->post(route('cash-entries.store'), cashEntryPayload([
        'entry_date' => '2026-12-23',
        'description' => 'Entri oleh admin',
    ]))->assertRedirect(route('cash-entries.index'));
});
