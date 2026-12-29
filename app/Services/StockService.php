<?php

namespace App\Services;

use App\Models\InvoiceItem;
use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Catat mutasi stok masuk/keluar dan perbarui stok barang secara atomik.
     *
     * @param  array{item_id: int|string, customer_id?: int|string|null, source?: string|null, type: string, quantity: int|string, reference_no?: string|null, note?: string|null, idempotency_key: string, moved_at?: string|\DateTimeInterface|null}  $data
     */
    public function recordMovement(array $data): StockMovement
    {
        return DB::transaction(function () use ($data): StockMovement {
            $item = Item::query()
                ->whereKey($data['item_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $type = $data['type'];
            $quantity = (int) $data['quantity'];
            $idempotencyKey = (string) ($data['idempotency_key'] ?? '');

            if (! in_array($type, [StockMovement::TYPE_IN, StockMovement::TYPE_OUT], true)) {
                throw ValidationException::withMessages([
                    'type' => 'Jenis mutasi harus masuk (in) atau keluar (out).',
                ]);
            }

            if ($quantity <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah harus lebih dari 0.',
                ]);
            }

            if ($idempotencyKey === '' || StockMovement::query()->where('idempotency_key', $idempotencyKey)->exists()) {
                throw ValidationException::withMessages([
                    'idempotency_key' => 'Transaksi ini sudah pernah diproses.',
                ]);
            }

            if ($type === StockMovement::TYPE_OUT && $item->current_stock < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok tidak mencukupi. Stok {$item->name} saat ini {$item->current_stock} {$item->unit}, diminta {$quantity} {$item->unit}.",
                ]);
            }

            $movedAt = $data['moved_at'] ?? now();

            $movement = StockMovement::query()->create([
                'item_id' => $item->id,
                'customer_id' => $data['customer_id'] ?? null,
                'source' => $data['source'] ?? StockMovement::SOURCE_MANUAL,
                'type' => $type,
                'quantity' => $quantity,
                'reference_no' => $data['reference_no'] ?? null,
                'note' => $data['note'] ?? null,
                'idempotency_key' => $idempotencyKey,
                'moved_at' => $movedAt instanceof \DateTimeInterface ? Carbon::instance($movedAt) : Carbon::parse($movedAt),
            ]);

            if ($type === StockMovement::TYPE_IN) {
                $item->increment('current_stock', $quantity);
            } else {
                $item->decrement('current_stock', $quantity);
            }

            return $movement;
        });
    }

    /**
     * Batalkan mutasi stok: efek stok dibalik dan riwayat tetap tersimpan sebagai dibatalkan.
     */
    public function cancelMovement(StockMovement $movement, int $userId, string $reason): StockMovement
    {
        return DB::transaction(function () use ($movement, $userId, $reason): StockMovement {
            $lockedMovement = StockMovement::query()
                ->whereKey($movement->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedMovement->isCancelled()) {
                throw ValidationException::withMessages([
                    'movement' => 'Transaksi ini sudah dibatalkan sebelumnya.',
                ]);
            }

            $this->ensureNotLinkedToInvoice($lockedMovement);

            $item = Item::withTrashed()
                ->whereKey($lockedMovement->item_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->reverseStockEffect($lockedMovement, $item, 'membatalkan');

            $lockedMovement->forceFill([
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
                'cancel_reason' => trim($reason),
            ])->save();

            return $lockedMovement;
        });
    }

    /**
     * Hapus permanen mutasi stok beserta koreksi stoknya.
     *
     * Mutasi yang sudah dibatalkan tidak dikoreksi stoknya lagi karena efeknya sudah dibalik saat pembatalan.
     */
    public function deleteMovement(StockMovement $movement): void
    {
        DB::transaction(function () use ($movement): void {
            $lockedMovement = StockMovement::query()
                ->whereKey($movement->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureNotLinkedToInvoice($lockedMovement);

            if (! $lockedMovement->isCancelled()) {
                $item = Item::withTrashed()
                    ->whereKey($lockedMovement->item_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->reverseStockEffect($lockedMovement, $item, 'menghapus');
            }

            $lockedMovement->delete();
        });
    }

    /**
     * Mutasi yang sudah dipakai pada invoice tidak boleh dibatalkan/dihapus
     * agar hubungan surat jalan dengan invoice tetap utuh.
     */
    private function ensureNotLinkedToInvoice(StockMovement $movement): void
    {
        $linked = InvoiceItem::query()
            ->where('stock_movement_id', $movement->id)
            ->with('invoice:id,invoice_no')
            ->first();

        if ($linked) {
            $invoiceNo = $linked->invoice?->invoice_no ?? 'terkait';

            throw ValidationException::withMessages([
                'movement' => "Transaksi referensi {$movement->reference_no} sudah dipakai pada invoice {$invoiceNo}. Hapus atau ubah invoice tersebut terlebih dahulu.",
            ]);
        }
    }

    /**
     * Balik efek mutasi terhadap stok barang.
     */
    private function reverseStockEffect(StockMovement $movement, Item $item, string $action): void
    {
        if ($movement->isIn()) {
            if ($item->current_stock < $movement->quantity) {
                throw ValidationException::withMessages([
                    'movement' => "Stok {$item->name} tidak mencukupi untuk {$action} transaksi masuk ini. Stok saat ini {$item->current_stock} {$item->unit}, sedangkan jumlah yang perlu dikurangi {$movement->quantity} {$movement->unit}.",
                ]);
            }

            $item->decrement('current_stock', $movement->quantity);

            return;
        }

        $item->increment('current_stock', $movement->quantity);
    }
}
