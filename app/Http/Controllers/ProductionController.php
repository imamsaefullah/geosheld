<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductionRequest;
use App\Models\Item;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductionController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    /**
     * Halaman produksi: ringkasan produksi hari ini, form input, dan daftar produksi.
     */
    public function index(Request $request): View
    {
        $today = today();
        $requestedDate = (string) $request->query('date', '');
        $selectedDate = $today->copy()->startOfDay();

        if ($requestedDate !== '') {
            try {
                $selectedDate = Carbon::parse($requestedDate)->startOfDay();
            } catch (\Throwable) {
                $selectedDate = $today->copy()->startOfDay();
            }
        }

        $todayQuery = StockMovement::query()
            ->active()
            ->where('source', StockMovement::SOURCE_PRODUCTION)
            ->whereDate('moved_at', $today->toDateString());

        $todayMovements = (clone $todayQuery)->with('item')->get();
        $todayTotal = (int) $todayMovements->sum('quantity');
        $todayTransactionCount = $todayMovements->count();
        $todayItemCount = $todayMovements->pluck('item_id')->unique()->count();
        $todayUnits = $todayMovements
            ->map(fn (StockMovement $movement) => $movement->item?->unit)
            ->filter()
            ->map(fn (string $unit) => Str::lower($unit))
            ->unique()
            ->values();

        $todayUnit = $todayUnits->count() === 1
            ? $todayUnits->first()
            : ($todayUnits->isEmpty() ? 'roll' : 'unit');

        $selectedQuery = StockMovement::query()
            ->active()
            ->where('source', StockMovement::SOURCE_PRODUCTION)
            ->whereDate('moved_at', $selectedDate->toDateString());

        $selectedTotal = (int) (clone $selectedQuery)->sum('quantity');

        $productions = (clone $selectedQuery)
            ->with('item')
            ->latest('moved_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $items = Item::query()
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'unit', 'current_stock']);

        $todayDate = $today->toDateString();

        return view('productions.index', compact(
            'productions',
            'items',
            'todayTotal',
            'todayUnit',
            'todayTransactionCount',
            'todayItemCount',
            'selectedDate',
            'selectedTotal',
            'todayDate',
        ));
    }

    /**
     * Catat produksi hari ini sebagai barang masuk ke riwayat stok.
     */
    public function store(StoreProductionRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $item = Item::query()->findOrFail($validated['item_id']);

        $movedAt = Carbon::parse($validated['production_date'])->setTimeFrom(now());

        do {
            $referenceNo = 'PRD-'.$movedAt->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (StockMovement::query()->where('reference_no', $referenceNo)->exists());

        $note = filled($validated['note'] ?? null)
            ? 'Produksi: '.$validated['note']
            : 'Produksi harian';

        $movement = $this->stockService->recordMovement([
            'item_id' => $item->id,
            'customer_id' => null,
            'source' => StockMovement::SOURCE_PRODUCTION,
            'type' => StockMovement::TYPE_IN,
            'quantity' => $validated['quantity'],
            'reference_no' => $referenceNo,
            'note' => $note,
            'idempotency_key' => $validated['idempotency_key'],
            'moved_at' => $movedAt,
        ]);

        return redirect()
            ->route('productions.index', ['date' => $movedAt->toDateString()])
            ->with('success', "Produksi berhasil dicatat: {$movement->quantity} {$item->unit} {$item->name}. Stok dan riwayat mutasi sudah diperbarui.");
    }
}
