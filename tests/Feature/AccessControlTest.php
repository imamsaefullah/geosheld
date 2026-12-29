<?php

use App\Models\Feature;
use App\Models\Item;
use App\Models\User;
use App\Services\FeatureAccess;
use Database\Seeders\FeatureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(FeatureSeeder::class);
});

test('tamu diarahkan ke login untuk halaman management user dan checklist fitur', function () {
    $this->get(route('users.index'))->assertRedirect(route('login'));
    $this->get(route('users.create'))->assertRedirect(route('login'));
    $this->get(route('features.index'))->assertRedirect(route('login'));
    $this->put(route('features.update'), ['user_id' => 1, 'features' => ['items.view']])->assertRedirect(route('login'));
});

test('admin tidak dapat mengakses management user dan checklist fitur', function () {
    $admin = User::factory()->create(['name' => 'Admin Biasa']);

    $this->actingAs($admin);

    $this->get(route('users.index'))->assertForbidden();
    $this->get(route('users.create'))->assertForbidden();
    $this->post(route('users.store'), [
        'name' => 'Penyusup',
        'email' => 'penyusup@example.test',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => User::ROLE_SUPERADMIN,
    ])->assertForbidden();
    $this->get(route('features.index'))->assertForbidden();
    $this->put(route('features.update'), ['user_id' => $admin->id, 'features' => []])->assertForbidden();

    expect(User::query()->where('email', 'penyusup@example.test')->exists())->toBeFalse()
        ->and(Feature::query()->count())->toBe(12)
        ->and($admin->features()->count())->toBe(0);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Management User')
        ->assertDontSee('Checklist Fitur');
});

test('superadmin dapat melihat management user dan menambah pengguna admin maupun superadmin', function () {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)
        ->get(route('users.index'))
        ->assertOk()
        ->assertSee('Management User')
        ->assertSee($superadmin->name)
        ->assertSee('Checklist Fitur');

    $this->post(route('users.store'), [
        'name' => 'Admin Gudang',
        'email' => 'gudang@sanchuan.co.id',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
        'role' => User::ROLE_ADMIN,
    ])
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('success');

    $this->post(route('users.store'), [
        'name' => 'Superadmin Kedua',
        'email' => 'super2@sanchuan.co.id',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
        'role' => User::ROLE_SUPERADMIN,
    ])
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('success');

    $admin = User::query()->where('email', 'gudang@sanchuan.co.id')->firstOrFail();
    $superadminKedua = User::query()->where('email', 'super2@sanchuan.co.id')->firstOrFail();

    expect($admin->isAdmin())->toBeTrue()
        ->and(Hash::check('rahasia123', $admin->password))->toBeTrue()
        ->and($superadminKedua->isSuperAdmin())->toBeTrue();
});

test('email dan password pengguna divalidasi oleh form request', function () {
    $superadmin = User::factory()->superadmin()->create();
    User::factory()->create(['email' => 'terpakai@sanchuan.co.id']);

    $this->actingAs($superadmin)
        ->from(route('users.create'))
        ->post(route('users.store'), [
            'name' => 'Pengguna Baru',
            'email' => 'terpakai@sanchuan.co.id',
            'password' => 'pendek',
            'password_confirmation' => 'beda',
            'role' => 'owner',
        ])
        ->assertRedirect(route('users.create'))
        ->assertSessionHasErrors(['email', 'password', 'role']);
});

test('superadmin dapat memperbarui pengguna dan kata sandi kosong tidak mengubah password lama', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create([
        'name' => 'Admin Lama',
        'email' => 'lama@sanchuan.co.id',
        'password' => 'passwordlama',
    ]);

    $oldPasswordHash = $admin->password;

    $this->actingAs($superadmin)
        ->put(route('users.update', $admin), [
            'name' => 'Admin Baru',
            'email' => 'baru@sanchuan.co.id',
            'password' => '',
            'password_confirmation' => '',
            'role' => User::ROLE_SUPERADMIN,
        ])
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('success');

    $admin->refresh();

    expect($admin->name)->toBe('Admin Baru')
        ->and($admin->email)->toBe('baru@sanchuan.co.id')
        ->and($admin->isSuperAdmin())->toBeTrue()
        ->and($admin->password)->toBe($oldPasswordHash);

    $this->actingAs($superadmin)
        ->put(route('users.update', $admin), [
            'name' => 'Admin Baru',
            'email' => 'baru@sanchuan.co.id',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
            'role' => User::ROLE_ADMIN,
        ])
        ->assertRedirect(route('users.index'));

    $admin->refresh();

    expect($admin->isAdmin())->toBeTrue()
        ->and(Hash::check('passwordbaru123', $admin->password))->toBeTrue();
});

test('superadmin tidak dapat menghapus akun sendiri atau menurunkan role sendiri', function () {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)
        ->put(route('users.update', $superadmin), [
            'name' => $superadmin->name,
            'email' => $superadmin->email,
            'role' => User::ROLE_ADMIN,
        ])
        ->assertSessionHasErrors('role');

    $this->actingAs($superadmin)
        ->delete(route('users.destroy', $superadmin))
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('error');

    expect($superadmin->fresh()->isSuperAdmin())->toBeTrue();
});

test('superadmin dapat menghapus pengguna lain', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create(['name' => 'Akan Dihapus']);

    $this->actingAs($superadmin)
        ->delete(route('users.destroy', $admin))
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('success');

    expect(User::query()->find($admin->id))->toBeNull();
});

test('checklist fitur hanya dapat diperbarui superadmin dan membatasi akses admin', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create();

    $this->actingAs($superadmin)
        ->put(route('features.update'), ['user_id' => $admin->id, 'features' => ['items.view']])
        ->assertRedirect(route('features.index', ['user' => $admin->id]))
        ->assertSessionHas('success');

    $this->actingAs($admin);

    $this->get(route('items.index'))->assertOk();
    $this->get(route('customers.index'))->assertForbidden();
    $this->get(route('movements.index'))->assertForbidden();
    $this->get(route('items.create'))->assertForbidden();

    $this->post(route('movements.store'), [
        'item_id' => 1,
        'customer_id' => 1,
        'type' => 'in',
        'quantity' => 1,
        'idempotency_key' => (string) Str::uuid(),
        'moved_at' => now()->format('Y-m-d\TH:i'),
    ])->assertForbidden();

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Catat Mutasi Baru')
        ->assertDontSee('Master Customer')
        ->assertDontSee('Riwayat Mutasi');

    // Superadmin tetap dapat mengakses seluruh fitur.
    $this->actingAs($superadmin);

    $this->get(route('customers.index'))->assertOk();
    $this->get(route('movements.index'))->assertOk();
    $this->get(route('items.create'))->assertOk();
});

test('mengaktifkan fitur kelola otomatis mengaktifkan fitur lihat sebagai prasyarat', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create();

    $this->actingAs($superadmin)
        ->put(route('features.update'), [
            'user_id' => $admin->id,
            'features' => ['customers.manage', 'productions.create', 'movements.create'],
        ])
        ->assertRedirect(route('features.index', ['user' => $admin->id]));

    $codes = $admin->features()->pluck('features.code')->sort()->values()->all();

    expect($codes)->toBe([
        'customers.manage',
        'customers.view',
        'movements.create',
        'movements.view',
        'productions.create',
        'productions.view',
    ]);

    $this->actingAs($admin);

    $this->get(route('customers.index'))->assertOk();
    $this->get(route('customers.create'))->assertOk();
    $this->get(route('productions.index'))->assertOk();
    $this->get(route('movements.index'))->assertOk();
    $this->get(route('items.index'))->assertForbidden();
});

test('admin dengan fitur kelola hanya melihat aksi yang diizinkan', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create();
    $item = Item::query()->create([
        'sku' => 'VIEW-001',
        'name' => 'Barang Lihat Saja',
        'unit' => 'pcs',
        'current_stock' => 10,
        'min_stock' => 2,
    ]);

    $this->actingAs($superadmin)
        ->put(route('features.update'), ['user_id' => $admin->id, 'features' => ['items.view']])
        ->assertRedirect(route('features.index', ['user' => $admin->id]));

    $this->actingAs($admin)
        ->get(route('items.index'))
        ->assertOk()
        ->assertSee('VIEW-001')
        ->assertDontSee('Tambah Barang')
        ->assertDontSee(route('items.edit', $item), false)
        ->assertDontSee(route('items.destroy', $item), false);
});

test('perubahan checklist langsung berlaku untuk request berikutnya', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create();

    $this->actingAs($superadmin)
        ->put(route('features.update'), ['user_id' => $admin->id, 'features' => []])
        ->assertRedirect(route('features.index', ['user' => $admin->id]));

    app(FeatureAccess::class)->flush();

    $this->actingAs($admin)->get(route('items.index'))->assertForbidden();

    $this->actingAs($superadmin)
        ->put(route('features.update'), ['user_id' => $admin->id, 'features' => ['items.view']])
        ->assertRedirect(route('features.index', ['user' => $admin->id]));

    app(FeatureAccess::class)->flush();

    $this->actingAs($admin)->get(route('items.index'))->assertOk();
});

test('checklist fitur berlaku terpisah untuk setiap pengguna admin', function () {
    $superadmin = User::factory()->superadmin()->create();
    $imam = User::factory()->create(['name' => 'Imam Saefullah', 'email' => 'imam@sanchuan.co.id']);
    $spv = User::factory()->create(['name' => 'SPV Produksi', 'email' => 'spv@sanchuan.co.id']);

    $this->actingAs($superadmin)
        ->put(route('features.update'), [
            'user_id' => $imam->id,
            'features' => ['items.view', 'items.manage', 'customers.view', 'customers.manage', 'movements.view', 'movements.create'],
        ])
        ->assertRedirect(route('features.index', ['user' => $imam->id]));

    $this->actingAs($superadmin)
        ->put(route('features.update'), [
            'user_id' => $spv->id,
            'features' => ['productions.view', 'productions.create'],
        ])
        ->assertRedirect(route('features.index', ['user' => $spv->id]));

    // Admin pertama mendapat akses gudang & customer, tetapi bukan produksi.
    $this->actingAs($imam);
    $this->get(route('items.index'))->assertOk();
    $this->get(route('items.create'))->assertOk();
    $this->get(route('customers.index'))->assertOk();
    $this->get(route('movements.index'))->assertOk();
    $this->get(route('productions.index'))->assertForbidden();

    // Admin kedua hanya mendapat akses produksi.
    $this->actingAs($spv);
    $this->get(route('productions.index'))->assertOk();
    $this->get(route('items.index'))->assertForbidden();
    $this->get(route('customers.index'))->assertForbidden();
    $this->get(route('movements.index'))->assertForbidden();

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('productions.index'), false)
        ->assertDontSee(route('items.index'), false)
        ->assertDontSee(route('customers.index'), false)
        ->assertDontSee(route('movements.index'), false);
});

test('checklist fitur tidak dapat diatur untuk superadmin', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->create();

    $this->actingAs($superadmin)
        ->put(route('features.update'), [
            'user_id' => $superadmin->id,
            'features' => ['items.view'],
        ])
        ->assertSessionHasErrors('user_id');

    $this->actingAs($superadmin)
        ->put(route('features.update'), [
            'user_id' => $admin->id,
            'features' => ['fitur.tidak.ada'],
        ])
        ->assertSessionHasErrors('features.0');

    expect($admin->features()->count())->toBe(0);
});

test('halaman checklist fitur menampilkan daftar admin dan checklist pengguna terpilih', function () {
    $superadmin = User::factory()->superadmin()->create();
    $imam = User::factory()->create(['name' => 'Imam Saefullah']);
    $spv = User::factory()->create(['name' => 'SPV Produksi']);

    $this->actingAs($superadmin)
        ->put(route('features.update'), ['user_id' => $spv->id, 'features' => ['productions.view']]);

    $this->actingAs($superadmin)
        ->get(route('features.index', ['user' => $spv->id]))
        ->assertOk()
        ->assertSee('Imam Saefullah')
        ->assertSee('SPV Produksi')
        ->assertSee('Checklist untuk')
        ->assertSee('name="user_id" value="'.$spv->id.'"', false)
        ->assertSee('value="productions.view"', false);
});

test('pengguna admin dapat diberi checklist fitur saat dibuat dan diubah', function () {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)
        ->post(route('users.store'), [
            'name' => 'Admin Produksi',
            'email' => 'produksi@sanchuan.co.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => User::ROLE_ADMIN,
            'features' => ['productions.view', 'productions.create'],
        ])
        ->assertRedirect(route('users.index'));

    $admin = User::query()->where('email', 'produksi@sanchuan.co.id')->firstOrFail();

    expect($admin->features()->pluck('features.code')->sort()->values()->all())
        ->toBe(['productions.create', 'productions.view']);

    $this->actingAs($admin);
    $this->get(route('productions.index'))->assertOk();
    $this->get(route('items.index'))->assertForbidden();

    // Superadmin mengubah checklist lewat form edit pengguna.
    $this->actingAs($superadmin)
        ->put(route('users.update', $admin), [
            'name' => 'Admin Produksi',
            'email' => 'produksi@sanchuan.co.id',
            'role' => User::ROLE_ADMIN,
            'features' => ['movements.view'],
        ])
        ->assertRedirect(route('users.index'));

    $this->actingAs($admin);
    $this->get(route('movements.index'))->assertOk();
    $this->get(route('productions.index'))->assertForbidden();

    // Superadmin baru selalu akses penuh dan checklist diabaikan.
    $this->actingAs($superadmin)
        ->post(route('users.store'), [
            'name' => 'Superadmin Lain',
            'email' => 'superlain@sanchuan.co.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => User::ROLE_SUPERADMIN,
            'features' => ['items.view'],
        ]);

    $superadminLain = User::query()->where('email', 'superlain@sanchuan.co.id')->firstOrFail();

    expect($superadminLain->features()->count())->toBe(0);
    $this->actingAs($superadminLain)->get(route('items.index'))->assertOk();
});
