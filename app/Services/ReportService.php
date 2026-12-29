<?php

namespace App\Services;

use App\Models\CashEntry;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Payment;
use App\Models\ProformaInvoice;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class ReportService
{
    public function __construct(
        private readonly OutstandingService $outstandingService,
        private readonly CashEntryService $cashEntryService,
    ) {}

    /**
     * Ringkasan cepat untuk halaman hub laporan sesuai hak akses pengguna.
     *
     * @return array<string, mixed>
     */
    public function overview(User $user): array
    {
        $access = [
            'stock' => $user->canAccessFeature('items.view'),
            'movements' => $user->canAccessFeature('movements.view'),
            'invoices' => $user->canAccessFeature('invoices.view'),
            'finance' => $user->canAccessFeature('payments.view'),
        ];

        $overview = ['access' => $access];
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        if ($access['stock']) {
            $items = Item::query()->get(['id', 'current_stock', 'min_stock']);

            $overview['stock'] = [
                'total_items' => $items->count(),
                'total_stock' => (int) $items->sum('current_stock'),
                'low_stock' => $items->filter(fn (Item $item) => $this->stockStatusKey($item) === 'low')->count(),
                'out_of_stock' => $items->filter(fn (Item $item) => $this->stockStatusKey($item) === 'out')->count(),
                'movement_in' => 0,
                'movement_out' => 0,
            ];

            if ($access['movements']) {
                $movements = StockMovement::query()
                    ->active()
                    ->whereDate('moved_at', '>=', $monthStart)
                    ->whereDate('moved_at', '<=', $monthEnd)
                    ->get(['type', 'quantity']);

                $overview['stock']['movement_in'] = (int) $movements
                    ->where('type', StockMovement::TYPE_IN)
                    ->sum('quantity');
                $overview['stock']['movement_out'] = (int) $movements
                    ->where('type', StockMovement::TYPE_OUT)
                    ->sum('quantity');
            }
        }

        if ($access['movements']) {
            $movements = StockMovement::query()
                ->active()
                ->whereDate('moved_at', '>=', $monthStart)
                ->whereDate('moved_at', '<=', $monthEnd)
                ->get(['type', 'quantity']);

            $overview['movements'] = [
                'month_count' => $movements->count(),
                'month_in' => (int) $movements->where('type', StockMovement::TYPE_IN)->sum('quantity'),
                'month_out' => (int) $movements->where('type', StockMovement::TYPE_OUT)->sum('quantity'),
            ];
        }

        if ($access['invoices']) {
            $overview['invoices'] = $this->invoiceData([])['summary'];
        }

        if ($access['finance']) {
            $receivables = $this->outstandingService->report([])['summary'];

            $monthPayments = Payment::query()
                ->with('allocations')
                ->whereDate('payment_date', '>=', $monthStart)
                ->whereDate('payment_date', '<=', $monthEnd)
                ->get();

            $monthPaymentTotal = round((float) $monthPayments->sum(fn (Payment $payment) => (float) $payment->amount), 2);
            $monthPaymentAllocated = round((float) $monthPayments->sum(fn (Payment $payment) => $payment->allocatedAmount()), 2);

            $cashSummary = $this->cashEntryService->report([], 1)['summary'];

            $overview['finance'] = [
                'receivables' => $receivables,
                'payments' => [
                    'month_count' => $monthPayments->count(),
                    'month_total' => $monthPaymentTotal,
                    'month_allocated' => $monthPaymentAllocated,
                    'month_unallocated' => round(max(0, $monthPaymentTotal - $monthPaymentAllocated), 2),
                ],
                'cash' => [
                    'current_balance' => $cashSummary['current_balance'],
                    'opening_balance' => $cashSummary['opening_balance'],
                    'closing_balance' => $cashSummary['closing_balance'],
                ],
            ];
        }

        return $overview;
    }

    /**
     * Laporan stok barang: stok saat ini, status, dan total mutasi pada periode terpilih.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function stockReport(array $filters = [], bool $includeMovements = true, int $perPage = 15): array
    {
        $data = $this->stockData($filters, $includeMovements);
        $page = max(1, (int) request()->integer('page', 1));
        $rows = array_slice($data['rows'], ($page - 1) * $perPage, $perPage);

        $items = new LengthAwarePaginator(
            $rows,
            count($data['rows']),
            $perPage,
            $page,
            [
                'path' => route('reports.stock'),
                'query' => array_filter($data['filters'], fn ($value) => $value !== ''),
            ],
        );

        return [
            'items' => $items,
            'summary' => $data['summary'],
            'filters' => $data['filters'],
            'include_movements' => $includeMovements,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function stockCsv(array $filters = [], bool $includeMovements = true): string
    {
        $data = $this->stockData($filters, $includeMovements);
        $headers = ['SKU', 'Nama Barang', 'Satuan', 'Stok Saat Ini', 'Stok Minimum', 'Status'];

        if ($includeMovements) {
            $headers = array_merge($headers, ['Masuk Periode', 'Keluar Periode', 'Selisih Periode']);
        }

        $rows = [];

        foreach ($data['rows'] as $row) {
            $item = $row['item'];
            $line = [
                $this->csvText($item->sku),
                $this->csvText($item->name),
                $this->csvText($item->unit),
                $item->current_stock,
                $item->min_stock,
                $row['status_label'],
            ];

            if ($includeMovements) {
                $line = array_merge($line, [$row['in_qty'], $row['out_qty'], $row['net_qty']]);
            }

            $rows[] = $line;
        }

        return $this->csv($headers, $rows);
    }

    /**
     * Laporan mutasi stok aktif (belum dibatalkan).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function movementReport(array $filters = [], int $perPage = 15): array
    {
        $normalized = $this->normalizeMovementFilters($filters);
        $query = $this->movementQuery($normalized);

        $inQty = (int) (clone $query)->where('type', StockMovement::TYPE_IN)->sum('quantity');
        $outQty = (int) (clone $query)->where('type', StockMovement::TYPE_OUT)->sum('quantity');

        $summary = [
            'count' => (clone $query)->count(),
            'in_count' => (clone $query)->where('type', StockMovement::TYPE_IN)->count(),
            'out_count' => (clone $query)->where('type', StockMovement::TYPE_OUT)->count(),
            'in_qty' => $inQty,
            'out_qty' => $outQty,
            'net_qty' => $inQty - $outQty,
        ];

        $movements = (clone $query)
            ->with(['item', 'customer'])
            ->orderByDesc('moved_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'movements' => $movements,
            'summary' => $summary,
            'filters' => $normalized,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function movementCsv(array $filters = []): string
    {
        $normalized = $this->normalizeMovementFilters($filters);

        $movements = $this->movementQuery($normalized)
            ->with(['item', 'customer'])
            ->orderBy('moved_at')
            ->orderBy('id')
            ->get();

        $rows = [];

        foreach ($movements as $movement) {
            $rows[] = [
                $movement->moved_at?->format('Y-m-d H:i') ?? '',
                $this->csvText($movement->item?->sku),
                $this->csvText($movement->item?->name),
                $this->csvText($movement->item?->unit),
                $movement->isIn() ? 'Masuk' : 'Keluar',
                $movement->isProduction() ? 'Produksi' : 'Manual',
                $movement->quantity,
                $this->csvText($movement->customer?->name),
                $this->csvText($movement->reference_no),
                $this->csvText($movement->note),
            ];
        }

        return $this->csv([
            'Tanggal',
            'SKU',
            'Nama Barang',
            'Satuan',
            'Jenis',
            'Sumber',
            'Jumlah',
            'Customer',
            'No. Referensi',
            'Catatan',
        ], $rows);
    }

    /**
     * Laporan seluruh dokumen Invoice dan PI dengan filter jenis, status, dan tanggal.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function invoiceReport(array $filters = [], int $perPage = 15): array
    {
        $data = $this->invoiceData($filters);
        $page = max(1, (int) request()->integer('page', 1));
        $rows = array_slice($data['rows'], ($page - 1) * $perPage, $perPage);

        $documents = new LengthAwarePaginator(
            $rows,
            count($data['rows']),
            $perPage,
            $page,
            [
                'path' => route('reports.invoices'),
                'query' => array_filter($data['filters'], fn ($value) => $value !== ''),
            ],
        );

        return [
            'documents' => $documents,
            'summary' => $data['summary'],
            'filters' => $data['filters'],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function invoiceCsv(array $filters = []): string
    {
        $data = $this->invoiceData($filters);
        $rows = [];

        foreach ($data['rows'] as $row) {
            $rows[] = [
                $row['type_label'],
                $row['number'],
                $row['date_string'],
                $this->csvText($row['customer_name']),
                $this->csvText($row['po_no']),
                $this->csvMoney($row['total']),
                $this->csvMoney($row['paid']),
                $this->csvMoney($row['remaining']),
                $row['status_label'],
            ];
        }

        return $this->csv([
            'Tipe Dokumen',
            'Nomor',
            'Tanggal',
            'Customer',
            'No. PO',
            'Total',
            'Dibayar',
            'Sisa',
            'Status',
        ], $rows);
    }

    /**
     * Laporan piutang / outstanding yang memakai ulang perhitungan OutstandingService.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function receivablesReport(array $filters = []): array
    {
        $outstanding = $this->outstandingService->report($filters);
        $documents = [];

        foreach ($outstanding['invoices'] as $row) {
            $invoice = $row['invoice'];

            $documents[] = [
                'type' => 'Invoice',
                'number' => $invoice->invoice_no,
                'date' => $invoice->invoice_date,
                'date_string' => $invoice->invoice_date?->format('Y-m-d') ?? '',
                'customer_name' => $invoice->customer_name,
                'total' => $row['total'],
                'paid' => $row['paid'],
                'outstanding' => $row['remaining'],
                'age_days' => $row['age_days'],
                'age_label' => $row['age_label'],
                'status_label' => $row['status_label'],
                'status_class' => $row['status_class'],
                'url' => route('invoices.show', $invoice),
                'note' => null,
            ];
        }

        foreach ($outstanding['proforma_invoices'] as $row) {
            $pi = $row['pi'];

            $documents[] = [
                'type' => 'PI',
                'number' => $pi->pi_no,
                'date' => $pi->pi_date,
                'date_string' => $pi->pi_date?->format('Y-m-d') ?? '',
                'customer_name' => $pi->customer_name,
                'total' => $row['total'],
                'paid' => $row['paid'],
                'outstanding' => $row['unbilled'],
                'age_days' => $row['age_days'],
                'age_label' => $row['age_label'],
                'status_label' => 'Belum Ditagihkan',
                'status_class' => 'bg-violet-50 text-violet-700',
                'url' => route('proforma-invoices.show', $pi),
                'note' => 'Sisa PI Rp '.number_format($row['remaining'], 0, ',', '.')
                    .'; sudah ditagihkan lewat invoice Rp '.number_format($row['invoiced_outstanding'], 0, ',', '.'),
            ];
        }

        usort($documents, function (array $a, array $b): int {
            return [$b['age_days'], $b['outstanding']] <=> [$a['age_days'], $a['outstanding']];
        });

        return [
            'invoices' => $outstanding['invoices'],
            'proforma_invoices' => $outstanding['proforma_invoices'],
            'customers' => $outstanding['customers'],
            'summary' => $outstanding['summary'],
            'aging' => $outstanding['aging'],
            'filters' => $outstanding['filters'],
            'documents' => $documents,
            'aging_buckets' => OutstandingService::AGING_BUCKETS,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function receivablesCsv(array $filters = []): string
    {
        return $this->outstandingService->exportCsv($filters);
    }

    /**
     * Laporan pembayaran customer dengan rekap bank dan metode pembayaran.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function paymentReport(array $filters = [], int $perPage = 15): array
    {
        $data = $this->paymentData($filters);
        $page = max(1, (int) request()->integer('page', 1));
        $rows = $data['payments']->slice(($page - 1) * $perPage, $perPage)->values();

        $payments = new LengthAwarePaginator(
            $rows,
            $data['payments']->count(),
            $perPage,
            $page,
            [
                'path' => route('reports.payments'),
                'query' => array_filter($data['filters'], fn ($value) => $value !== ''),
            ],
        );

        return [
            'payments' => $payments,
            'summary' => $data['summary'],
            'by_bank' => $data['by_bank'],
            'by_method' => $data['by_method'],
            'filters' => $data['filters'],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paymentCsv(array $filters = []): string
    {
        $data = $this->paymentData($filters);

        $payments = $data['payments']
            ->sortBy(fn (Payment $payment) => sprintf(
                '%s-%010d',
                $payment->payment_date?->format('Y-m-d') ?? '',
                (int) $payment->id,
            ))
            ->values();

        $rows = [];

        foreach ($payments as $payment) {
            $allocated = $payment->allocatedAmount();

            $rows[] = [
                $payment->payment_date?->format('Y-m-d') ?? '',
                $payment->payment_no,
                $this->csvText($payment->customer_name),
                $payment->bank_code ? $payment->bankLabel() : '',
                $payment->methodLabel(),
                $this->csvText($payment->reference_no),
                $this->csvMoney($payment->amount),
                $this->csvMoney($allocated),
                $this->csvMoney($payment->remainingAmount()),
                $payment->allocationStatusLabel(),
                $payment->summaryLine(),
                $this->csvText($payment->note),
            ];
        }

        return $this->csv([
            'Tanggal',
            'No. Pembayaran',
            'Customer',
            'Bank',
            'Metode',
            'Referensi',
            'Jumlah',
            'Teralokasi',
            'Belum Teralokasi',
            'Status Alokasi',
            'Alokasi',
            'Catatan',
        ], $rows);
    }

    /**
     * Laporan buku kas dengan ringkasan per kategori dan metode.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function cashReport(array $filters = [], int $perPage = 15): array
    {
        $report = $this->cashEntryService->report($filters, $perPage);

        $entriesQuery = $this->cashFilteredQuery($report['filters']);
        $allEntries = $entriesQuery
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get(['id', 'entry_date', 'type', 'category', 'method', 'amount']);

        $categories = [];
        $methods = [];

        foreach ($allEntries as $entry) {
            $categoryLabel = trim((string) ($entry->category ?? '')) !== ''
                ? trim((string) $entry->category)
                : 'Tanpa Kategori';

            $categories[$categoryLabel] ??= [
                'label' => $categoryLabel,
                'income' => 0.0,
                'expense' => 0.0,
                'net' => 0.0,
                'count' => 0,
            ];
            $categories[$categoryLabel]['count']++;
            $categories[$categoryLabel][$entry->isIn() ? 'income' : 'expense'] += (float) $entry->amount;

            $methodKey = (string) $entry->method;
            $methods[$methodKey] ??= [
                'label' => $entry->methodLabel(),
                'income' => 0.0,
                'expense' => 0.0,
                'net' => 0.0,
                'count' => 0,
            ];
            $methods[$methodKey]['count']++;
            $methods[$methodKey][$entry->isIn() ? 'income' : 'expense'] += (float) $entry->amount;
        }

        $finalize = function (array $groups): array {
            $groups = array_map(function (array $group): array {
                $group['income'] = round($group['income'], 2);
                $group['expense'] = round($group['expense'], 2);
                $group['net'] = round($group['income'] - $group['expense'], 2);

                return $group;
            }, array_values($groups));

            usort($groups, function (array $a, array $b): int {
                $volumeA = $a['income'] + $a['expense'];
                $volumeB = $b['income'] + $b['expense'];

                return [$volumeB, $a['label']] <=> [$volumeA, $b['label']];
            });

            return $groups;
        };

        return array_merge($report, [
            'categories' => $finalize($categories),
            'methods' => $finalize($methods),
            'types' => CashEntry::TYPES,
            'cash_methods' => CashEntry::METHODS,
            'banks' => CashEntry::BANKS,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function cashCsv(array $filters = []): string
    {
        return $this->cashEntryService->exportCsv($filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function stockData(array $filters, bool $includeMovements): array
    {
        $normalized = $this->normalizeStockFilters($filters);
        $query = Item::query();

        if ($normalized['q'] !== '') {
            $search = $normalized['q'];
            $query->where(function (Builder $subQuery) use ($search): void {
                $subQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        $items = $query->get();

        if ($normalized['status'] !== '') {
            $items = $items
                ->filter(fn (Item $item) => $this->stockStatusKey($item) === $normalized['status'])
                ->values();
        }

        $itemIds = $items->pluck('id')->map(fn ($id) => (int) $id)->all();
        $inMap = [];
        $outMap = [];

        if ($includeMovements && $itemIds !== []) {
            $movementTotals = StockMovement::query()
                ->active()
                ->whereIn('item_id', $itemIds)
                ->when($normalized['date_from'] !== '', fn (Builder $q) => $q->whereDate('moved_at', '>=', $normalized['date_from']))
                ->when($normalized['date_to'] !== '', fn (Builder $q) => $q->whereDate('moved_at', '<=', $normalized['date_to']))
                ->selectRaw('item_id, type, SUM(quantity) as total_qty')
                ->groupBy('item_id', 'type')
                ->get();

            foreach ($movementTotals as $total) {
                $itemId = (int) $total->item_id;

                if ($total->type === StockMovement::TYPE_IN) {
                    $inMap[$itemId] = (int) $total->total_qty;
                } elseif ($total->type === StockMovement::TYPE_OUT) {
                    $outMap[$itemId] = (int) $total->total_qty;
                }
            }
        }

        $rows = [];
        $summary = [
            'total_items' => 0,
            'total_stock' => 0,
            'low_stock' => 0,
            'out_of_stock' => 0,
            'in_qty' => 0,
            'out_qty' => 0,
            'net_qty' => 0,
        ];

        foreach ($items as $item) {
            $statusKey = $this->stockStatusKey($item);
            $inQty = $inMap[(int) $item->id] ?? 0;
            $outQty = $outMap[(int) $item->id] ?? 0;

            $rows[] = [
                'item' => $item,
                'status' => $statusKey,
                'status_label' => $this->stockStatusLabel($statusKey),
                'status_class' => $this->stockStatusClass($statusKey),
                'in_qty' => $inQty,
                'out_qty' => $outQty,
                'net_qty' => $inQty - $outQty,
            ];

            $summary['total_items']++;
            $summary['total_stock'] += (int) $item->current_stock;

            if ($statusKey === 'low') {
                $summary['low_stock']++;
            } elseif ($statusKey === 'out') {
                $summary['out_of_stock']++;
            }

            $summary['in_qty'] += $inQty;
            $summary['out_qty'] += $outQty;
        }

        $summary['net_qty'] = $summary['in_qty'] - $summary['out_qty'];

        $sort = $normalized['sort'];

        usort($rows, function (array $a, array $b) use ($sort): int {
            /** @var Item $itemA */
            $itemA = $a['item'];
            /** @var Item $itemB */
            $itemB = $b['item'];

            if ($sort === 'stock_asc' && $itemA->current_stock !== $itemB->current_stock) {
                return $itemA->current_stock <=> $itemB->current_stock;
            }

            if ($sort === 'stock_desc' && $itemA->current_stock !== $itemB->current_stock) {
                return $itemB->current_stock <=> $itemA->current_stock;
            }

            return strnatcasecmp($itemA->name, $itemB->name);
        });

        return [
            'rows' => $rows,
            'summary' => $summary,
            'filters' => $normalized,
        ];
    }

    /**
     * @return array{q: string, status: string, sort: string, date_from: string, date_to: string}
     */
    private function normalizeStockFilters(array $filters): array
    {
        $status = (string) ($filters['status'] ?? '');
        $sort = (string) ($filters['sort'] ?? 'name');
        [$dateFrom, $dateTo] = $this->normalizeDateRange($filters['date_from'] ?? null, $filters['date_to'] ?? null);

        return [
            'q' => trim((string) ($filters['q'] ?? '')),
            'status' => in_array($status, ['low', 'out', 'safe'], true) ? $status : '',
            'sort' => in_array($sort, ['name', 'stock_asc', 'stock_desc'], true) ? $sort : 'name',
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{q: string, item_id: string, type: string, source: string, date_from: string, date_to: string}
     */
    private function normalizeMovementFilters(array $filters): array
    {
        $itemId = (int) ($filters['item_id'] ?? 0);
        $type = (string) ($filters['type'] ?? '');
        $source = (string) ($filters['source'] ?? '');
        [$dateFrom, $dateTo] = $this->normalizeDateRange($filters['date_from'] ?? null, $filters['date_to'] ?? null);

        return [
            'q' => trim((string) ($filters['q'] ?? '')),
            'item_id' => $itemId > 0 ? (string) $itemId : '',
            'type' => in_array($type, [StockMovement::TYPE_IN, StockMovement::TYPE_OUT], true) ? $type : '',
            'source' => in_array($source, [StockMovement::SOURCE_MANUAL, StockMovement::SOURCE_PRODUCTION], true) ? $source : '',
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
    }

    /**
     * @param  array{q: string, item_id: string, type: string, source: string, date_from: string, date_to: string}  $filters
     * @return Builder<StockMovement>
     */
    private function movementQuery(array $filters): Builder
    {
        return StockMovement::query()
            ->active()
            ->when($filters['item_id'] !== '', fn (Builder $query) => $query->where('item_id', (int) $filters['item_id']))
            ->when($filters['type'] !== '', fn (Builder $query) => $query->where('type', $filters['type']))
            ->when($filters['source'] !== '', fn (Builder $query) => $query->where('source', $filters['source']))
            ->when($filters['date_from'] !== '', fn (Builder $query) => $query->whereDate('moved_at', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn (Builder $query) => $query->whereDate('moved_at', '<=', $filters['date_to']))
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $search = $filters['q'];

                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('reference_no', 'like', "%{$search}%")
                        ->orWhere('note', 'like', "%{$search}%")
                        ->orWhereHas('item', fn (Builder $itemQuery) => $itemQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%"))
                        ->orWhereHas('customer', fn (Builder $customerQuery) => $customerQuery
                            ->where('name', 'like', "%{$search}%"));
                });
            });
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function invoiceData(array $filters): array
    {
        $normalized = $this->normalizeInvoiceFilters($filters);
        $search = mb_strtolower($normalized['q']);
        $rows = [];

        $invoices = Invoice::query()
            ->with(['paymentAllocations', 'proformaInvoice:id,pi_no'])
            ->get();

        foreach ($invoices as $invoice) {
            if ($normalized['type'] === 'pi') {
                continue;
            }

            $total = round((float) $invoice->total_amount, 2);
            $paid = round(min($total, $invoice->paidAmount()), 2);
            $remaining = round(max(0, $total - $paid), 2);
            $status = $this->paymentStatusKey($total, $paid);

            if ($normalized['status'] !== '' && $normalized['status'] !== $status) {
                continue;
            }

            $dateString = $invoice->invoice_date?->format('Y-m-d') ?? '';

            if (! $this->matchesDateRange($dateString, $normalized['date_from'], $normalized['date_to'])) {
                continue;
            }

            if (! $this->matchesSearch($search, [
                $invoice->invoice_no,
                $invoice->customer_name,
                $invoice->po_no,
                $invoice->pi_no,
                $invoice->proformaInvoice?->pi_no,
            ])) {
                continue;
            }

            $rows[] = [
                'doc_type' => 'invoice',
                'type_label' => 'Invoice',
                'number' => $invoice->invoice_no,
                'date' => $invoice->invoice_date,
                'date_string' => $dateString,
                'customer_name' => $invoice->customer_name,
                'po_no' => $invoice->po_no,
                'total' => $total,
                'paid' => $paid,
                'remaining' => $remaining,
                'status' => $status,
                'status_label' => $this->paymentStatusLabel($status, false),
                'status_class' => $this->paymentStatusClass($status),
                'subtitle' => $invoice->typeLabel(),
                'url' => route('invoices.show', $invoice),
            ];
        }

        $proformaInvoices = ProformaInvoice::query()
            ->with([
                'paymentAllocations',
                'invoices.paymentAllocations',
                'pelunasanDocument.paymentAllocations',
                'pelunasanDocument.invoices.paymentAllocations',
                'parentPi.paymentAllocations',
                'parentPi.invoices.paymentAllocations',
            ])
            ->get();

        foreach ($proformaInvoices as $pi) {
            if ($normalized['type'] === 'invoice') {
                continue;
            }

            $dateString = $pi->pi_date?->format('Y-m-d') ?? '';

            if (! $this->matchesDateRange($dateString, $normalized['date_from'], $normalized['date_to'])) {
                continue;
            }

            $summary = $pi->documentSummary();

            if (! $this->matchesSearch($search, [
                $pi->pi_no,
                $pi->parentPi?->pi_no,
                $pi->customer_name,
                $pi->po_no,
                $summary['label'],
                $summary['badge'],
            ])) {
                continue;
            }

            $total = round((float) $summary['total'], 2);
            $paid = round(min($total, (float) $summary['paid']), 2);
            $remaining = round(max(0, $total - $paid), 2);
            $status = $summary['status_key'];

            if ($normalized['status'] !== '' && $normalized['status'] !== $status) {
                continue;
            }

            $rows[] = [
                'doc_type' => 'pi',
                'type_label' => $summary['label'],
                'number' => $pi->pi_no,
                'date' => $pi->pi_date,
                'date_string' => $dateString,
                'customer_name' => $pi->customer_name,
                'po_no' => $pi->po_no,
                'total' => $total,
                'paid' => $paid,
                'remaining' => $remaining,
                'status' => $status,
                'status_label' => $summary['status_label'],
                'status_class' => $summary['status_badge_class'],
                'subtitle' => $pi->isPelunasanDocument() ? 'Proforma Invoice Pelunasan' : 'Proforma Invoice',
                'url' => $summary['url'],
            ];
        }

        usort($rows, function (array $a, array $b): int {
            return [$b['date_string'], $a['doc_type'], $a['number']] <=> [$a['date_string'], $b['doc_type'], $b['number']];
        });

        $invoiceRows = array_values(array_filter($rows, fn (array $row) => $row['doc_type'] === 'invoice'));
        $piRows = array_values(array_filter($rows, fn (array $row) => $row['doc_type'] === 'pi'));

        $summary = [
            'total_documents' => count($rows),
            'invoice_count' => count($invoiceRows),
            'pi_count' => count($piRows),
            'invoice_total' => round((float) array_sum(array_column($invoiceRows, 'total')), 2),
            'pi_total' => round((float) array_sum(array_column($piRows, 'total')), 2),
            'invoice_paid' => round((float) array_sum(array_column($invoiceRows, 'paid')), 2),
            'pi_paid' => round((float) array_sum(array_column($piRows, 'paid')), 2),
            'invoice_outstanding' => round((float) array_sum(array_column($invoiceRows, 'remaining')), 2),
            'pi_outstanding' => round((float) array_sum(array_column($piRows, 'remaining')), 2),
            'invoice_unpaid_count' => count(array_filter($invoiceRows, fn (array $row) => $row['remaining'] > 0.004)),
            'pi_unpaid_count' => count(array_filter($piRows, fn (array $row) => $row['remaining'] > 0.004)),
        ];

        return [
            'rows' => $rows,
            'summary' => $summary,
            'filters' => $normalized,
        ];
    }

    /**
     * @return array{q: string, type: string, status: string, date_from: string, date_to: string}
     */
    private function normalizeInvoiceFilters(array $filters): array
    {
        $type = (string) ($filters['type'] ?? '');
        $status = (string) ($filters['status'] ?? '');
        [$dateFrom, $dateTo] = $this->normalizeDateRange($filters['date_from'] ?? null, $filters['date_to'] ?? null);

        return [
            'q' => trim((string) ($filters['q'] ?? '')),
            'type' => in_array($type, ['invoice', 'pi'], true) ? $type : '',
            'status' => in_array($status, ['unpaid', 'partial', 'paid'], true) ? $status : '',
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function paymentData(array $filters): array
    {
        $normalized = $this->normalizePaymentFilters($filters);
        $query = Payment::query()->with(['allocations.invoice', 'allocations.proformaInvoice']);

        if ($normalized['q'] !== '') {
            $search = $normalized['q'];

            $query->where(function (Builder $subQuery) use ($search): void {
                $subQuery->where('payment_no', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%")
                    ->orWhereHas('allocations.invoice', fn (Builder $invoiceQuery) => $invoiceQuery->where('invoice_no', 'like', "%{$search}%"))
                    ->orWhereHas('allocations.proformaInvoice', fn (Builder $piQuery) => $piQuery->where('pi_no', 'like', "%{$search}%"));
            });
        }

        if ($normalized['bank'] !== '') {
            $query->where('bank_code', $normalized['bank']);
        }

        if ($normalized['method'] !== '') {
            $query->where('method', $normalized['method']);
        }

        if ($normalized['date_from'] !== '') {
            $query->whereDate('payment_date', '>=', $normalized['date_from']);
        }

        if ($normalized['date_to'] !== '') {
            $query->whereDate('payment_date', '<=', $normalized['date_to']);
        }

        $payments = $query
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        if ($normalized['status'] !== '') {
            $payments = $payments
                ->filter(function (Payment $payment) use ($normalized): bool {
                    $allocated = $payment->allocatedAmount();
                    $remaining = $payment->remainingAmount();

                    return match ($normalized['status']) {
                        'allocated' => $remaining <= 0.004,
                        'partial' => $allocated > 0.004 && $remaining > 0.004,
                        'unallocated' => $allocated <= 0.004,
                        default => true,
                    };
                })
                ->values();
        }

        $total = round((float) $payments->sum(fn (Payment $payment) => (float) $payment->amount), 2);
        $allocated = round((float) $payments->sum(fn (Payment $payment) => $payment->allocatedAmount()), 2);

        $byBank = [];
        $byMethod = [];

        foreach ($payments as $payment) {
            $bankKey = $payment->bank_code ? (string) $payment->bank_code : 'none';
            $bankLabel = $payment->bank_code ? $payment->bankLabel() : 'Tanpa Bank';
            $byBank[$bankKey] ??= ['key' => $bankKey, 'label' => $bankLabel, 'count' => 0, 'total' => 0.0];
            $byBank[$bankKey]['count']++;
            $byBank[$bankKey]['total'] += (float) $payment->amount;

            $methodKey = (string) $payment->method;
            $byMethod[$methodKey] ??= ['key' => $methodKey, 'label' => $payment->methodLabel(), 'count' => 0, 'total' => 0.0];
            $byMethod[$methodKey]['count']++;
            $byMethod[$methodKey]['total'] += (float) $payment->amount;
        }

        $sortGroups = function (array $groups): array {
            $groups = array_map(function (array $group): array {
                $group['total'] = round($group['total'], 2);

                return $group;
            }, array_values($groups));

            usort($groups, function (array $a, array $b): int {
                return [$b['total'], $a['label']] <=> [$a['total'], $b['label']];
            });

            return $groups;
        };

        return [
            'payments' => $payments,
            'summary' => [
                'count' => $payments->count(),
                'total' => $total,
                'allocated' => $allocated,
                'unallocated' => round(max(0, $total - $allocated), 2),
            ],
            'by_bank' => $sortGroups($byBank),
            'by_method' => $sortGroups($byMethod),
            'filters' => $normalized,
        ];
    }

    /**
     * @return array{q: string, bank: string, method: string, status: string, date_from: string, date_to: string}
     */
    private function normalizePaymentFilters(array $filters): array
    {
        $bank = (string) ($filters['bank'] ?? '');
        $method = (string) ($filters['method'] ?? '');
        $status = (string) ($filters['status'] ?? '');
        [$dateFrom, $dateTo] = $this->normalizeDateRange($filters['date_from'] ?? null, $filters['date_to'] ?? null);

        return [
            'q' => trim((string) ($filters['q'] ?? '')),
            'bank' => array_key_exists($bank, Payment::BANKS) ? $bank : '',
            'method' => array_key_exists($method, Payment::METHODS) ? $method : '',
            'status' => in_array($status, ['allocated', 'partial', 'unallocated'], true) ? $status : '',
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
    }

    /**
     * @param  array{q: string, type: string, method: string, date_from: string, date_to: string}  $filters
     * @return Builder<CashEntry>
     */
    private function cashFilteredQuery(array $filters): Builder
    {
        $query = CashEntry::query();

        if ($filters['q'] !== '') {
            $search = $filters['q'];

            $query->where(function (Builder $subQuery) use ($search): void {
                $subQuery->where('entry_no', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%");
            });
        }

        if ($filters['type'] !== '') {
            $query->where('type', $filters['type']);
        }

        if ($filters['method'] !== '') {
            $query->where('method', $filters['method']);
        }

        if ($filters['date_from'] !== '') {
            $query->whereDate('entry_date', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== '') {
            $query->whereDate('entry_date', '<=', $filters['date_to']);
        }

        return $query;
    }

    private function stockStatusKey(Item $item): string
    {
        if ((int) $item->current_stock <= 0) {
            return 'out';
        }

        if ((int) $item->current_stock <= (int) $item->min_stock) {
            return 'low';
        }

        return 'safe';
    }

    private function stockStatusLabel(string $status): string
    {
        return match ($status) {
            'out' => 'Habis',
            'low' => 'Menipis',
            default => 'Aman',
        };
    }

    private function stockStatusClass(string $status): string
    {
        return match ($status) {
            'out' => 'bg-rose-50 text-rose-700',
            'low' => 'bg-amber-50 text-amber-700',
            default => 'bg-emerald-50 text-emerald-700',
        };
    }

    private function paymentStatusKey(float $total, float $paid): string
    {
        if ($paid <= 0.004) {
            return Invoice::PAYMENT_UNPAID;
        }

        if ($paid + 0.004 >= $total) {
            return Invoice::PAYMENT_PAID;
        }

        return Invoice::PAYMENT_PARTIAL;
    }

    private function paymentStatusLabel(string $status, bool $forPi = false): string
    {
        return match ($status) {
            Invoice::PAYMENT_PAID => 'Lunas',
            Invoice::PAYMENT_PARTIAL => 'Dibayar Sebagian',
            default => $forPi ? 'Belum Dibayar' : 'Belum Bayar',
        };
    }

    private function paymentStatusClass(string $status): string
    {
        return match ($status) {
            Invoice::PAYMENT_PAID => 'bg-emerald-50 text-emerald-700',
            Invoice::PAYMENT_PARTIAL => 'bg-sky-50 text-sky-700',
            default => 'bg-amber-50 text-amber-700',
        };
    }

    /**
     * @param  array<int, string|null>  $haystacks
     */
    private function matchesSearch(string $search, array $haystacks): bool
    {
        if ($search === '') {
            return true;
        }

        foreach ($haystacks as $haystack) {
            if ($haystack !== null && $haystack !== '' && str_contains(mb_strtolower((string) $haystack), $search)) {
                return true;
            }
        }

        return false;
    }

    private function matchesDateRange(string $dateString, string $dateFrom, string $dateTo): bool
    {
        if ($dateFrom === '' && $dateTo === '') {
            return true;
        }

        if ($dateString === '') {
            return false;
        }

        if ($dateFrom !== '' && $dateString < $dateFrom) {
            return false;
        }

        if ($dateTo !== '' && $dateString > $dateTo) {
            return false;
        }

        return true;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function normalizeDateRange(mixed $from, mixed $to): array
    {
        $dateFrom = $this->normalizeDate($from);
        $dateTo = $this->normalizeDate($to);

        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        return [$dateFrom, $dateTo];
    }

    private function normalizeDate(mixed $value): string
    {
        $text = trim((string) ($value ?? ''));

        if ($text === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $text) !== 1) {
            return '';
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $text);

            return $date !== false && $date->format('Y-m-d') === $text ? $text : '';
        } catch (\Throwable) {
            return '';
        }
    }

    private function csvMoney(float|int|string|null $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function csv(array $headers, array $rows): string
    {
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            return '';
        }

        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, $headers, ',', '"', '');

        foreach ($rows as $row) {
            fputcsv($stream, $row, ',', '"', '');
        }

        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        return (string) $content;
    }

    private function csvText(?string $value): string
    {
        $text = (string) $value;

        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }
}
