<?php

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

function productionTestItem(array $overrides = []): Item
{
    return Item::query()->create(array_merge([
        'sku' => 'PRD-'.Str::upper(Str::random(6)),
        'name' => 'Geotextile Uji',
        'unit' => 'ROLL',
        'current_stock' => 10,
        'min_stock' => 2,
    ], $overrides));
}

test('tamu diarahkan ke login untuk halaman produksi', function () {
    $this->get(route('productions.index'))->assertRedirect(route('login'));
    $this->post(route('productions.store'), [])->assertRedirect(route('login'));
});

test('produksi hari ini dapat dicatat dan menambah stok serta riwayat mutasi', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $item = productionTestItem(['name' => 'Geotextile Woven 250g', 'current_stock' => 10]);

    $this->post(route('productions.store'), [
        'item_id' => $item->id,
        'quantity' => 25,
        'production_date' => now()->toDateString(),
        'note' => 'shift pagi',
        'idempotency_key' => (string) Str::uuid(),
    ])
        ->assertRedirect(route('productions.index', ['date' => now()->toDateString()]))
        ->assertSessionHas('success');

    $movement = StockMovement::query()->where('source', StockMovement::SOURCE_PRODUCTION)->firstOrFail();

    expect($item->fresh()->current_stock)->toBe(35)
        ->and($movement->type)->toBe('in')
        ->and($movement->quantity)->toBe(25)
        ->and($movement->customer_id)->toBeNull()
        ->and($movement->reference_no)->toStartWith('PRD-'.now()->format('Ymd').'-')
        ->and($movement->note)->toBe('Produksi: shift pagi')
        ->and($movement->isProduction())->toBeTrue();

    $this->get(route('productions.index'))
        ->assertOk()
        ->assertSee('Produksi Harian')
        ->assertSee('Produksi Hari Ini')
        ->assertSee('25')
        ->assertSee('Geotextile Woven 250g')
        ->assertSee($movement->reference_no)
        ->assertViewHas('todayTotal', 25)
        ->assertViewHas('todayUnit', 'roll')
        ->assertViewHas('todayTransactionCount', 1);

    $this->get(route('movements.index'))
        ->assertOk()
        ->assertSee('Geotextile Woven 250g')
        ->assertSee($movement->reference_no)
        ->assertSee('Produksi')
        ->assertSee('Produksi: shift pagi');
});

test('produksi hari ini hanya menghitung sumber production pada tanggal terpilih', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $item = productionTestItem(['unit' => 'ROLL', 'current_stock' => 100]);

    StockMovement::query()->create([
        'item_id' => $item->id,
        'source' => StockMovement::SOURCE_PRODUCTION,
        'type' => 'in',
        'quantity' => 30,
        'reference_no' => 'PRD-TODAY-1',
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    StockMovement::query()->create([
        'item_id' => $item->id,
        'source' => StockMovement::SOURCE_PRODUCTION,
        'type' => 'in',
        'quantity' => 50,
        'reference_no' => 'PRD-YESTERDAY-1',
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now()->subDay(),
    ]);

    StockMovement::query()->create([
        'item_id' => $item->id,
        'source' => StockMovement::SOURCE_MANUAL,
        'type' => 'in',
        'quantity' => 100,
        'reference_no' => 'MANUAL-TODAY-1',
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    StockMovement::query()->create([
        'item_id' => $item->id,
        'source' => StockMovement::SOURCE_MANUAL,
        'type' => 'out',
        'quantity' => 20,
        'reference_no' => 'MANUAL-OUT-TODAY-1',
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now(),
    ]);

    $this->get(route('productions.index'))
        ->assertOk()
        ->assertSee('PRD-TODAY-1')
        ->assertDontSee('PRD-YESTERDAY-1')
        ->assertDontSee('MANUAL-TODAY-1')
        ->assertViewHas('todayTotal', 30)
        ->assertViewHas('todayItemCount', 1)
        ->assertViewHas('todayTransactionCount', 1)
        ->assertViewHas('selectedTotal', 30);

    $this->get(route('productions.index', ['date' => now()->subDay()->toDateString()]))
        ->assertOk()
        ->assertSee('PRD-YESTERDAY-1')
        ->assertDontSee('PRD-TODAY-1')
        ->assertViewHas('selectedTotal', 50)
        ->assertViewHas('todayTotal', 30);

    $this->get(route('productions.index', ['date' => 'bukan-tanggal']))
        ->assertOk()
        ->assertViewHas('selectedTotal', 30);
});

test('validasi produksi menolak barang, jumlah, tanggal, dan idempotency yang tidak valid', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $item = productionTestItem();
    $key = (string) Str::uuid();

    $this->from(route('productions.index'))
        ->post(route('productions.store'), [
            'item_id' => 999999,
            'quantity' => 0,
            'production_date' => now()->addDay()->toDateString(),
            'idempotency_key' => '',
        ])
        ->assertRedirect(route('productions.index'))
        ->assertSessionHasErrors(['item_id', 'quantity', 'production_date', 'idempotency_key']);

    $this->post(route('productions.store'), [
        'item_id' => $item->id,
        'quantity' => 5,
        'production_date' => now()->toDateString(),
        'idempotency_key' => $key,
    ])->assertSessionHasNoErrors();

    $this->post(route('productions.store'), [
        'item_id' => $item->id,
        'quantity' => 5,
        'production_date' => now()->toDateString(),
        'idempotency_key' => $key,
    ])->assertSessionHasErrors('idempotency_key');

    expect($item->fresh()->current_stock)->toBe(15)
        ->and(StockMovement::query()->where('source', StockMovement::SOURCE_PRODUCTION)->count())->toBe(1);
});

test('produksi terikat pada checklist fitur admin', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create();
    $item = productionTestItem();

    $this->actingAs($superadmin)
        ->put(route('features.update'), ['user_id' => $admin->id, 'features' => ['productions.view']])
        ->assertRedirect(route('features.index', ['user' => $admin->id]));

    $this->actingAs($admin);

    $this->get(route('productions.index'))
        ->assertOk()
        ->assertSee('Produksi Harian')
        ->assertDontSee('Simpan Produksi');

    $this->post(route('productions.store'), [
        'item_id' => $item->id,
        'quantity' => 5,
        'production_date' => now()->toDateString(),
        'idempotency_key' => (string) Str::uuid(),
    ])->assertForbidden();

    expect($item->fresh()->current_stock)->toBe(10);

    $this->actingAs($superadmin)
        ->put(route('features.update'), ['user_id' => $admin->id, 'features' => []])
        ->assertRedirect(route('features.index', ['user' => $admin->id]));

    app(FeatureAccess::class)->flush();

    $this->actingAs($admin)->get(route('productions.index'))->assertForbidden();

    // Superadmin tetap dapat mengakses produksi meskipun checklist admin kosong.
    $this->actingAs($superadmin)->get(route('productions.index'))->assertOk();
});

test('produksi yang dibatalkan mengembalikan stok dan tidak dihitung di halaman produksi', function () {
    $superadmin = User::factory()->superadmin()->create();
    $item = productionTestItem(['current_stock' => 10]);
    $this->actingAs($superadmin);

    $this->post(route('productions.store'), [
        'item_id' => $item->id,
        'quantity' => 25,
        'production_date' => now()->toDateString(),
        'note' => 'salah input',
        'idempotency_key' => (string) Str::uuid(),
    ])->assertRedirect(route('productions.index', ['date' => now()->toDateString()]));

    $movement = StockMovement::query()->where('source', StockMovement::SOURCE_PRODUCTION)->firstOrFail();

    expect($item->fresh()->current_stock)->toBe(35);

    $this->post(route('movements.cancel', $movement), ['reason' => 'Salah input produksi'])
        ->assertRedirect(route('movements.index'))
        ->assertSessionHas('success');

    expect($item->fresh()->current_stock)->toBe(10);

    $this->get(route('productions.index'))
        ->assertOk()
        ->assertDontSee($movement->reference_no)
        ->assertViewHas('todayTotal', 0)
        ->assertViewHas('todayTransactionCount', 0)
        ->assertViewHas('todayItemCount', 0);

    $this->get(route('movements.index'))
        ->assertOk()
        ->assertSee($movement->reference_no)
        ->assertSee('Dibatalkan')
        ->assertSee('Salah input produksi');
});

test('feature checklist memuat fitur produksi dan mengaktifkan fitur lihat sebagai prasyarat', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create();

    $this->actingAs($superadmin)
        ->put(route('features.update'), [
            'user_id' => $admin->id,
            'features' => ['productions.create'],
        ])
        ->assertRedirect(route('features.index', ['user' => $admin->id]));

    expect($admin->features()->pluck('features.code')->sort()->values()->all())
        ->toBe(['productions.create', 'productions.view']);

    $this->actingAs($admin)->get(route('productions.index'))->assertOk();
});
