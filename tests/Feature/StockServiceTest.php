<?php

use App\Models\Customer;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function serviceTestItem(array $overrides = []): Item
{
    return Item::query()->create(array_merge([
        'sku' => 'TST-'.Str::upper(Str::random(6)),
        'name' => 'Barang Uji',
        'unit' => 'pcs',
        'current_stock' => 100,
        'min_stock' => 10,
    ], $overrides));
}

test('mutasi masuk menambah stok dan mencatat pergerakan', function () {
    $item = serviceTestItem(['current_stock' => 50]);

    $movement = app(StockService::class)->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_IN,
        'quantity' => 25,
        'reference_no' => 'PO-001',
        'note' => 'Pembelian bahan',
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    expect($item->fresh()->current_stock)->toBe(75)
        ->and($movement->fresh()->type)->toBe('in')
        ->and($movement->fresh()->quantity)->toBe(25)
        ->and(StockMovement::query()->count())->toBe(1);
});

test('mutasi keluar mengurangi stok dan mencatat pergerakan', function () {
    $item = serviceTestItem(['current_stock' => 50]);

    $movement = app(StockService::class)->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_OUT,
        'quantity' => 12,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    expect($item->fresh()->current_stock)->toBe(38)
        ->and($movement->fresh()->type)->toBe('out')
        ->and($movement->fresh()->quantity)->toBe(12);
});

test('mutasi keluar ditolak saat stok tidak mencukupi', function () {
    $item = serviceTestItem(['current_stock' => 10]);

    expect(fn () => app(StockService::class)->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_OUT,
        'quantity' => 11,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]))->toThrow(ValidationException::class);

    expect($item->fresh()->current_stock)->toBe(10)
        ->and(StockMovement::query()->count())->toBe(0);
});

test('mutasi dapat dicatat untuk customer tertentu', function () {
    $item = serviceTestItem(['current_stock' => 10]);

    $customer = Customer::query()->create([
        'name' => 'PT Service Test',
        'npwp' => 'NPWP-SVC-001',
        'address' => 'Jl. Service No. 1',
    ]);

    $movement = app(StockService::class)->recordMovement([
        'item_id' => $item->id,
        'customer_id' => $customer->id,
        'type' => StockMovement::TYPE_OUT,
        'quantity' => 4,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    expect($movement->fresh()->customer_id)->toBe($customer->id)
        ->and($movement->customer?->name)->toBe('PT Service Test')
        ->and($item->fresh()->current_stock)->toBe(6);
});

test('mutasi produksi menambah stok dan menyimpan sumber production', function () {
    $item = serviceTestItem(['current_stock' => 10, 'unit' => 'roll']);

    $movement = app(StockService::class)->recordMovement([
        'item_id' => $item->id,
        'source' => StockMovement::SOURCE_PRODUCTION,
        'type' => StockMovement::TYPE_IN,
        'quantity' => 15,
        'reference_no' => 'PRD-TEST-001',
        'note' => 'Produksi harian',
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    expect($item->fresh()->current_stock)->toBe(25)
        ->and($movement->fresh()->source)->toBe(StockMovement::SOURCE_PRODUCTION)
        ->and($movement->fresh()->isProduction())->toBeTrue()
        ->and($movement->fresh()->customer_id)->toBeNull();
});

test('mutasi manual default bersumber manual', function () {
    $item = serviceTestItem(['current_stock' => 10]);

    $movement = app(StockService::class)->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_IN,
        'quantity' => 5,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    expect($movement->fresh()->source)->toBe(StockMovement::SOURCE_MANUAL)
        ->and($movement->fresh()->isProduction())->toBeFalse();
});

test('mutasi dengan idempotency_key yang sama tidak diproses dua kali', function () {
    $item = serviceTestItem(['current_stock' => 10]);
    $service = app(StockService::class);
    $key = (string) Str::uuid();

    $service->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_IN,
        'quantity' => 5,
        'idempotency_key' => $key,
        'moved_at' => now(),
    ]);

    expect(fn () => $service->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_IN,
        'quantity' => 5,
        'idempotency_key' => $key,
        'moved_at' => now(),
    ]))->toThrow(ValidationException::class);

    expect($item->fresh()->current_stock)->toBe(15)
        ->and(StockMovement::query()->count())->toBe(1);
});

test('service menolak tipe mutasi tidak dikenal dan jumlah tidak positif', function () {
    $item = serviceTestItem(['current_stock' => 10]);
    $service = app(StockService::class);

    expect(fn () => $service->recordMovement([
        'item_id' => $item->id,
        'type' => 'transfer',
        'quantity' => 5,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]))->toThrow(ValidationException::class);

    expect(fn () => $service->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_IN,
        'quantity' => 0,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]))->toThrow(ValidationException::class);

    expect($item->fresh()->current_stock)->toBe(10)
        ->and(StockMovement::query()->count())->toBe(0);
});

test('pembatalan mutasi masuk mengurangi stok dan menandai riwayat sebagai dibatalkan', function () {
    $item = serviceTestItem(['current_stock' => 10]);
    $actor = User::factory()->create();
    $service = app(StockService::class);

    $movement = $service->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_IN,
        'quantity' => 15,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    expect($item->fresh()->current_stock)->toBe(25);

    $cancelled = $service->cancelMovement($movement, $actor->id, 'Salah input jumlah');

    expect($item->fresh()->current_stock)->toBe(10)
        ->and($cancelled->fresh()->isCancelled())->toBeTrue()
        ->and($cancelled->fresh()->cancelled_by)->toBe($actor->id)
        ->and($cancelled->fresh()->cancel_reason)->toBe('Salah input jumlah')
        ->and($cancelled->fresh()->cancelled_at)->not->toBeNull()
        ->and(StockMovement::query()->count())->toBe(1);
});

test('pembatalan mutasi keluar mengembalikan stok', function () {
    $item = serviceTestItem(['current_stock' => 30]);
    $actor = User::factory()->create();
    $service = app(StockService::class);

    $movement = $service->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_OUT,
        'quantity' => 12,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    expect($item->fresh()->current_stock)->toBe(18);

    $service->cancelMovement($movement, $actor->id, 'Salah pilih customer');

    expect($item->fresh()->current_stock)->toBe(30)
        ->and($movement->fresh()->isCancelled())->toBeTrue();
});

test('pembatalan mutasi masuk ditolak bila stok tidak mencukupi untuk dikurangi', function () {
    $item = serviceTestItem(['current_stock' => 10]);
    $actor = User::factory()->create();
    $service = app(StockService::class);

    $incoming = $service->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_IN,
        'quantity' => 50,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    $service->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_OUT,
        'quantity' => 55,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    expect($item->fresh()->current_stock)->toBe(5)
        ->and(fn () => $service->cancelMovement($incoming, $actor->id, 'Salah input'))
        ->toThrow(ValidationException::class);

    expect($item->fresh()->current_stock)->toBe(5)
        ->and($incoming->fresh()->isCancelled())->toBeFalse();
});

test('mutasi yang sudah dibatalkan tidak dapat dibatalkan dua kali', function () {
    $item = serviceTestItem(['current_stock' => 10]);
    $actor = User::factory()->create();
    $service = app(StockService::class);

    $movement = $service->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_IN,
        'quantity' => 5,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    $service->cancelMovement($movement, $actor->id, 'Salah input');

    expect(fn () => $service->cancelMovement($movement, $actor->id, 'Coba lagi'))
        ->toThrow(ValidationException::class);

    expect($item->fresh()->current_stock)->toBe(10)
        ->and($movement->fresh()->cancel_reason)->toBe('Salah input');
});

test('penghapusan permanen mutasi aktif membalik stok dan menghapus baris riwayat', function () {
    $item = serviceTestItem(['current_stock' => 20]);
    $service = app(StockService::class);

    $movement = $service->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_OUT,
        'quantity' => 7,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    expect($item->fresh()->current_stock)->toBe(13);

    $service->deleteMovement($movement);

    expect($item->fresh()->current_stock)->toBe(20)
        ->and(StockMovement::query()->find($movement->id))->toBeNull();
});

test('penghapusan permanen mutasi masuk aktif mengurangi stok', function () {
    $item = serviceTestItem(['current_stock' => 10]);
    $service = app(StockService::class);

    $movement = $service->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_IN,
        'quantity' => 10,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    $service->deleteMovement($movement);

    expect($item->fresh()->current_stock)->toBe(10)
        ->and(StockMovement::query()->find($movement->id))->toBeNull();
});

test('penghapusan permanen mutasi yang sudah dibatalkan tidak mengubah stok lagi', function () {
    $item = serviceTestItem(['current_stock' => 10]);
    $actor = User::factory()->create();
    $service = app(StockService::class);

    $movement = $service->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_IN,
        'quantity' => 10,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    $service->cancelMovement($movement, $actor->id, 'Salah input');

    expect($item->fresh()->current_stock)->toBe(10);

    $service->deleteMovement($movement);

    expect($item->fresh()->current_stock)->toBe(10)
        ->and(StockMovement::query()->find($movement->id))->toBeNull();
});

test('penghapusan permanen mutasi masuk ditolak bila stok tidak mencukupi', function () {
    $item = serviceTestItem(['current_stock' => 10]);
    $service = app(StockService::class);

    $incoming = $service->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_IN,
        'quantity' => 40,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    $service->recordMovement([
        'item_id' => $item->id,
        'type' => StockMovement::TYPE_OUT,
        'quantity' => 45,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    expect($item->fresh()->current_stock)->toBe(5)
        ->and(fn () => $service->deleteMovement($incoming))
        ->toThrow(ValidationException::class);

    expect($item->fresh()->current_stock)->toBe(5)
        ->and(StockMovement::query()->find($incoming->id))->not->toBeNull();
});
