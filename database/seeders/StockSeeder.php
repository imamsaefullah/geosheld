<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Item;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class StockSeeder extends Seeder
{
    /**
     * Seed master barang dan contoh mutasi stok.
     */
    public function run(): void
    {
        $stockService = app(StockService::class);

        $customers = Customer::query()->orderBy('id')->get();

        $items = [
            ['sku' => 'KRT-001', 'name' => 'Karton Box 30x20x15', 'unit' => 'pcs', 'min_stock' => 100, 'in' => 500, 'out' => 420],
            ['sku' => 'PCH-002', 'name' => 'Standing Pouch 250ml', 'unit' => 'pcs', 'min_stock' => 500, 'in' => 3000, 'out' => 2600],
            ['sku' => 'LBL-003', 'name' => 'Label Stiker Glossy A4', 'unit' => 'lembar', 'min_stock' => 80, 'in' => 400, 'out' => 250],
            ['sku' => 'PLG-004', 'name' => 'Plastik PE Roll 40cm', 'unit' => 'roll', 'min_stock' => 20, 'in' => 120, 'out' => 105],
            ['sku' => 'FDG-005', 'name' => 'Paper Cup 8 oz', 'unit' => 'pcs', 'min_stock' => 1000, 'in' => 8000, 'out' => 7200],
            ['sku' => 'KSM-006', 'name' => 'Rigid Box Skincare', 'unit' => 'pcs', 'min_stock' => 150, 'in' => 900, 'out' => 520],
            ['sku' => 'LEM-007', 'name' => 'Lem Hot Melt 1kg', 'unit' => 'kg', 'min_stock' => 25, 'in' => 150, 'out' => 134],
            ['sku' => 'TIN-008', 'name' => 'Tinta Cetak Cyan', 'unit' => 'kg', 'min_stock' => 10, 'in' => 60, 'out' => 39],
        ];

        foreach ($items as $index => $data) {
            $item = Item::withTrashed()->firstOrCreate(
                ['sku' => $data['sku']],
                [
                    'name' => $data['name'],
                    'unit' => $data['unit'],
                    'min_stock' => $data['min_stock'],
                    'current_stock' => 0,
                ],
            );

            $inKey = 'seed-in-'.$data['sku'];
            if (! StockMovement::query()->where('idempotency_key', $inKey)->exists()) {
                $stockService->recordMovement([
                    'item_id' => $item->id,
                    'type' => StockMovement::TYPE_IN,
                    'quantity' => $data['in'],
                    'reference_no' => 'PO-SEED-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                    'note' => 'Pembelian rutin bahan kemasan',
                    'idempotency_key' => $inKey,
                    'moved_at' => now()->subDays(14 - $index),
                ]);
            }

            $outKey = 'seed-out-'.$data['sku'];
            if (! StockMovement::query()->where('idempotency_key', $outKey)->exists()) {
                $customer = $customers->isNotEmpty() ? $customers[$index % $customers->count()] : null;

                $stockService->recordMovement([
                    'item_id' => $item->id,
                    'customer_id' => $customer?->id,
                    'type' => StockMovement::TYPE_OUT,
                    'quantity' => $data['out'],
                    'reference_no' => 'SJ-SEED-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                    'note' => $customer ? 'Pengiriman pesanan ke '.$customer->name : 'Pengiriman ke lini produksi',
                    'idempotency_key' => $outKey,
                    'moved_at' => now()->subDays($index % 4),
                ]);
            }
        }
    }
}
