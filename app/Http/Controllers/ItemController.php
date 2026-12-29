<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Models\Customer;
use App\Models\Item;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ItemController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    /**
     * Dashboard: ringkasan stok, daftar stok menipis, dan tabel stok barang.
     */
    public function dashboard(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $items = Item::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total_items' => Item::query()->count(),
            'total_stock' => (int) Item::query()->sum('current_stock'),
            'low_stock' => Item::query()->whereColumn('current_stock', '<=', 'min_stock')->count(),
            'movements_today' => StockMovement::query()->active()->whereDate('moved_at', today())->count(),
        ];

        $lowStockItems = Item::query()
            ->whereColumn('current_stock', '<=', 'min_stock')
            ->orderBy('current_stock')
            ->orderBy('name')
            ->limit(6)
            ->get();

        $allItems = Item::query()->orderBy('name')->get(['id', 'sku', 'name', 'unit', 'current_stock']);

        $customers = Customer::query()->orderBy('name')->get(['id', 'name', 'npwp']);

        $recentMovements = StockMovement::query()
            ->active()
            ->with(['item', 'customer'])
            ->latest('moved_at')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('dashboard', compact('items', 'stats', 'lowStockItems', 'allItems', 'customers', 'recentMovements', 'search'));
    }

    /**
     * Daftar master barang.
     */
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('q', ''));

        $items = $this->itemQuery($search)
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('items._results', compact('items', 'search'))->render(),
                'count_text' => 'Total '.$items->total().' barang ditemukan.',
            ]);
        }

        return view('items.index', compact('items', 'search'));
    }

    /**
     * Export master barang ke CSV yang dapat dibuka langsung di Excel.
     */
    public function export(Request $request): StreamedResponse
    {
        $search = trim((string) $request->query('q', ''));

        $items = $this->itemQuery($search)
            ->orderBy('name')
            ->get();

        $filename = 'master-barang-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($items): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            // BOM UTF-8 agar huruf dan simbol terbaca benar saat dibuka di Excel.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['SKU', 'Nama Barang', 'Satuan', 'Stok Saat Ini', 'Stok Minimum', 'Status'], ';', '"', '');

            foreach ($items as $item) {
                fputcsv($handle, [
                    $this->csvText($item->sku),
                    $this->csvText($item->name),
                    $this->csvText($item->unit),
                    $item->current_stock,
                    $item->min_stock,
                    $item->isLowStock() ? 'Menipis' : 'Aman',
                ], ';', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Form tambah barang.
     */
    public function create(): View
    {
        return view('items.create');
    }

    /**
     * Simpan barang baru.
     */
    public function store(StoreItemRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $openingStock = (int) ($validated['opening_stock'] ?? 0);

        $item = DB::transaction(function () use ($validated, $openingStock): Item {
            $item = Item::query()->create([
                'sku' => $validated['sku'],
                'name' => $validated['name'],
                'unit' => $validated['unit'],
                'secondary_unit' => $validated['secondary_unit'] ?? null,
                'conversion_factor' => $validated['conversion_factor'] ?? null,
                'min_stock' => $validated['min_stock'],
                'current_stock' => 0,
            ]);

            if ($openingStock > 0) {
                $this->stockService->recordMovement([
                    'item_id' => $item->id,
                    'type' => StockMovement::TYPE_IN,
                    'quantity' => $openingStock,
                    'reference_no' => null,
                    'note' => 'Stok awal saat barang dibuat',
                    'idempotency_key' => (string) Str::uuid(),
                    'moved_at' => now(),
                ]);
            }

            return $item;
        });

        return redirect()
            ->route('items.index')
            ->with('success', "Barang {$item->name} berhasil ditambahkan.");
    }

    /**
     * Form edit barang.
     */
    public function edit(Item $item): View
    {
        return view('items.edit', compact('item'));
    }

    /**
     * Perbarui data master barang (stok hanya berubah lewat mutasi).
     */
    public function update(UpdateItemRequest $request, Item $item): RedirectResponse
    {
        $item->update($request->validated());

        return redirect()
            ->route('items.index')
            ->with('success', "Barang {$item->name} berhasil diperbarui.");
    }

    /**
     * Soft delete barang sehingga riwayat mutasi tetap utuh.
     */
    public function destroy(Item $item): RedirectResponse
    {
        $name = $item->name;
        $item->delete();

        return redirect()
            ->route('items.index')
            ->with('success', "Barang {$name} berhasil dihapus. Riwayat mutasinya tetap tersimpan.");
    }

    /**
     * @return Builder<Item>
     */
    private function itemQuery(string $search): Builder
    {
        return Item::query()
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            });
    }

    /**
     * Cegah teks yang diawali karakter formula dibaca sebagai rumus oleh Excel.
     */
    private function csvText(?string $value): string
    {
        $text = (string) $value;

        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }
}
