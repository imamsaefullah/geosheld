<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelStockMovementRequest;
use App\Http\Requests\StoreStockMovementRequest;
use App\Models\Customer;
use App\Models\Item;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    /**
     * Riwayat mutasi / kartu stok dengan filter.
     */
    public function index(Request $request): View
    {
        $filters = [
            'item_id' => $request->query('item_id'),
            'customer_id' => $request->query('customer_id'),
            'type' => $request->query('type'),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
        ];

        $baseQuery = StockMovement::query()
            ->when($filters['item_id'], fn ($query, $itemId) => $query->where('item_id', $itemId))
            ->when($filters['customer_id'], fn ($query, $customerId) => $query->where('customer_id', $customerId))
            ->when(in_array($filters['type'], ['in', 'out'], true), fn ($query) => $query->where('type', $filters['type']))
            ->when($filters['date_from'], fn ($query, $date) => $query->whereDate('moved_at', '>=', $date))
            ->when($filters['date_to'], fn ($query, $date) => $query->whereDate('moved_at', '<=', $date));

        $summary = [
            'in' => (int) (clone $baseQuery)->active()->where('type', 'in')->sum('quantity'),
            'out' => (int) (clone $baseQuery)->active()->where('type', 'out')->sum('quantity'),
        ];

        $movements = (clone $baseQuery)
            ->with(['item', 'customer', 'cancelledBy', 'invoiceItem.invoice'])
            ->latest('moved_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $items = Item::withTrashed()->orderBy('name')->get(['id', 'sku', 'name', 'unit', 'current_stock']);
        $formItems = Item::query()->orderBy('name')->get(['id', 'sku', 'name', 'unit', 'current_stock']);

        $customers = Customer::withTrashed()->orderBy('name')->get(['id', 'name', 'npwp']);
        $formCustomers = Customer::query()->orderBy('name')->get(['id', 'name', 'npwp']);

        return view('movements.index', compact('movements', 'items', 'formItems', 'customers', 'formCustomers', 'filters', 'summary'));
    }

    /**
     * Simpan mutasi stok baru melalui service layer.
     */
    public function store(StoreStockMovementRequest $request): RedirectResponse
    {
        $movement = $this->stockService->recordMovement($request->validated());

        $label = $movement->isIn() ? 'Barang masuk' : 'Barang keluar';
        $customer = $movement->customer?->name;
        $suffix = $customer ? " untuk {$customer}" : '';

        return redirect()
            ->route('movements.index')
            ->with('success', "{$label} berhasil dicatat: {$movement->quantity} {$movement->item->unit} {$movement->item->name}{$suffix}.");
    }

    /**
     * Batalkan mutasi stok yang salah tanpa menghapus jejak riwayatnya (khusus superadmin).
     */
    public function cancel(CancelStockMovementRequest $request, StockMovement $movement): RedirectResponse
    {
        $cancelled = $this->stockService->cancelMovement(
            $movement,
            (int) $request->user()->id,
            $request->validated('reason'),
        );

        $label = $cancelled->isProduction() ? 'Produksi' : ($cancelled->isIn() ? 'Barang masuk' : 'Barang keluar');
        $item = $cancelled->item;

        return redirect()
            ->route('movements.index')
            ->with('success', "{$label} berhasil dibatalkan: {$cancelled->quantity} {$item?->unit} {$item?->name}. Stok barang sudah disesuaikan dan riwayat tetap tersimpan.");
    }

    /**
     * Hapus permanen mutasi stok beserta koreksi stoknya (khusus superadmin).
     */
    public function destroy(Request $request, StockMovement $movement): RedirectResponse
    {
        $movement->loadMissing('item');

        $id = $movement->id;
        $wasCancelled = $movement->isCancelled();
        $label = $movement->isProduction() ? 'Produksi' : ($movement->isIn() ? 'Barang masuk' : 'Barang keluar');
        $quantity = $movement->quantity;
        $unit = $movement->item?->unit;
        $itemName = $movement->item?->name ?? 'Barang dihapus';

        $this->stockService->deleteMovement($movement);

        Log::info('Riwayat mutasi dihapus permanen oleh superadmin', [
            'movement_id' => $id,
            'item_id' => $movement->item_id,
            'type' => $movement->type,
            'quantity' => $quantity,
            'source' => $movement->source,
            'reference_no' => $movement->reference_no,
            'was_cancelled' => $wasCancelled,
            'deleted_by' => $request->user()?->id,
            'deleted_by_email' => $request->user()?->email,
        ]);

        $message = "{$label} berhasil dihapus permanen: {$quantity} {$unit} {$itemName}.";
        if (! $wasCancelled) {
            $message .= ' Stok barang sudah disesuaikan.';
        }

        return redirect()
            ->route('movements.index')
            ->with('success', $message);
    }
}
