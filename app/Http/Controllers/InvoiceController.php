<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\ProformaInvoice;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceService $invoiceService) {}

    /**
     * Daftar invoice dengan pencarian nomor, customer, dan referensi.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $requestedTab = (string) $request->query('tab', 'invoice');
        $tab = in_array($requestedTab, ['pi', 'po'], true) ? $requestedTab : 'invoice';
        $invoiceCount = Invoice::query()->count();
        $piCount = ProformaInvoice::query()->count();
        $poCount = PurchaseOrder::query()->count();

        if ($tab === 'pi') {
            $piQuery = ProformaInvoice::query()
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($subQuery) use ($search) {
                        $subQuery->where('pi_no', 'like', "%{$search}%")
                            ->orWhere('customer_name', 'like', "%{$search}%")
                            ->orWhere('po_no', 'like', "%{$search}%");
                    });
                });

            $piDocumentCount = (clone $piQuery)->count();

            $proformaInvoices = $piQuery
                ->withCount(['items', 'invoices', 'taxInvoices'])
                ->with([
                    'paymentAllocations',
                    'invoices.paymentAllocations',
                    'pelunasanDocument.paymentAllocations',
                    'pelunasanDocument.invoices.paymentAllocations',
                    'parentPi.paymentAllocations',
                    'parentPi.invoices.paymentAllocations',
                ])
                ->orderByDesc('pi_date')
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString();

            return view('invoices.index', compact(
                'tab',
                'search',
                'proformaInvoices',
                'piDocumentCount',
                'invoiceCount',
                'piCount',
                'poCount',
            ));
        }

        if ($tab === 'po') {
            $purchaseOrders = PurchaseOrder::query()
                ->withCount(['items', 'proformaInvoices', 'invoices'])
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($subQuery) use ($search) {
                        $subQuery->where('po_no', 'like', "%{$search}%")
                            ->orWhere('customer_name', 'like', "%{$search}%")
                            ->orWhere('customer_npwp', 'like', "%{$search}%");
                    });
                })
                ->orderByDesc('po_date')
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString();

            return view('invoices.index', compact(
                'tab',
                'search',
                'purchaseOrders',
                'invoiceCount',
                'piCount',
                'poCount',
            ));
        }

        $invoices = Invoice::query()
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('invoice_no', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('po_no', 'like', "%{$search}%")
                        ->orWhere('pi_no', 'like', "%{$search}%")
                        ->orWhere('delivery_note_no', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $readyReferenceCount = StockMovement::query()
            ->active()
            ->where('type', StockMovement::TYPE_OUT)
            ->whereNotNull('reference_no')
            ->whereDoesntHave('invoiceItem')
            ->count();

        return view('invoices.index', compact(
            'tab',
            'invoices',
            'search',
            'readyReferenceCount',
            'invoiceCount',
            'piCount',
            'poCount',
        ));
    }

    /**
     * Form buat invoice, bisa diawali dari referensi surat jalan (mutasi keluar).
     */
    public function create(Request $request): View
    {
        $customers = Customer::query()
            ->orderBy('name')
            ->get(['id', 'name', 'npwp', 'address']);

        $nextInvoiceNo = $this->invoiceService->previewNextNumber(now());

        $availableMovements = StockMovement::query()
            ->active()
            ->where('type', StockMovement::TYPE_OUT)
            ->whereNotNull('reference_no')
            ->whereDoesntHave('invoiceItem')
            ->with(['item' => fn ($query) => $query->withTrashed(), 'customer' => fn ($query) => $query->withTrashed()])
            ->orderByDesc('moved_at')
            ->orderByDesc('id')
            ->get();

        $referenceNo = trim((string) $request->query('reference', ''));
        $sourceMovement = null;
        $referenceError = null;
        $prefill = null;
        $proformaInvoice = null;
        $piInvoiceType = null;
        $piError = null;

        $piId = (int) $request->query('pi');
        $poId = (int) $request->query('po');

        if ($piId > 0) {
            $pi = ProformaInvoice::query()->with(['items', 'invoices'])->find($piId);

            if (! $pi) {
                $piError = 'PI rujukan tidak ditemukan.';
            } else {
                $type = trim((string) $request->query('type', ''));

                if ($type === '') {
                    if ((float) $pi->dp_percent <= 0) {
                        $type = Invoice::TYPE_FULL;
                    } elseif (! $pi->invoices->contains('invoice_type', Invoice::TYPE_DP)) {
                        $type = Invoice::TYPE_DP;
                    } elseif (! $pi->invoices->contains('invoice_type', Invoice::TYPE_SETTLEMENT)) {
                        $type = Invoice::TYPE_SETTLEMENT;
                    } else {
                        $type = Invoice::TYPE_FULL;
                    }
                }

                $piError = $this->validatePiInvoiceType($pi, $type);

                if ($piError === null) {
                    $proformaInvoice = $pi;
                    $piInvoiceType = $type;
                    $allocation = $pi->allocationFor($type);
                    $isDerived = in_array($type, [Invoice::TYPE_DP, Invoice::TYPE_SETTLEMENT], true);

                    $items = $type === Invoice::TYPE_FULL
                        ? $pi->items->map(fn ($item) => [
                            'description' => $item->description,
                            'quantity' => (float) $item->quantity,
                            'unit' => $item->unit,
                            'unit_price' => (float) $item->unit_price,
                        ])->all()
                        : [[
                            'description' => $pi->invoiceSummaryDescription($type),
                            'quantity' => 1.0,
                            'unit' => 'paket',
                            'unit_price' => (float) $allocation['subtotal'],
                        ]];

                    $prefill = [
                        'proforma_invoice_id' => $pi->id,
                        'invoice_type' => $type,
                        'customer_id' => $pi->customer_id,
                        'customer_name' => $pi->customer_name,
                        'customer_npwp' => $pi->customer_npwp,
                        'customer_address' => $pi->customer_address,
                        'po_no' => $pi->po_no,
                        'pi_no' => $pi->pi_no,
                        'delivery_note_no' => '',
                        'invoice_date' => now()->toDateString(),
                        'ppn_rate' => (string) $pi->ppn_rate,
                        'signer_name' => $pi->signer_name,
                        'bank_code' => $pi->bank_code,
                        'payment_status' => Invoice::PAYMENT_UNPAID,
                        'paid_at' => '',
                        'items' => $items,
                    ];
                }
            }
        } elseif ($poId > 0) {
            $purchaseOrder = PurchaseOrder::query()->with('items')->find($poId);

            if ($purchaseOrder) {
                $prefill = [
                    'purchase_order_id' => $purchaseOrder->id,
                    'customer_id' => $purchaseOrder->customer_id,
                    'customer_name' => $purchaseOrder->customer_name,
                    'customer_npwp' => $purchaseOrder->customer_npwp,
                    'customer_address' => $purchaseOrder->customer_address,
                    'po_no' => $purchaseOrder->po_no,
                    'delivery_note_no' => '',
                    'invoice_date' => now()->toDateString(),
                    'ppn_rate' => (string) $purchaseOrder->ppn_rate,
                    'signer_name' => $purchaseOrder->signer_name,
                    'items' => $purchaseOrder->items->map(fn ($item) => [
                        'description' => $item->description,
                        'quantity' => (float) $item->quantity,
                        'unit' => $item->unit,
                        'unit_price' => (float) $item->unit_price,
                    ])->all(),
                ];
            } else {
                $referenceError = 'PO rujukan tidak ditemukan.';
            }
        } elseif ($referenceNo !== '') {
            $sourceMovement = StockMovement::query()
                ->where('reference_no', $referenceNo)
                ->with([
                    'item' => fn ($query) => $query->withTrashed(),
                    'customer' => fn ($query) => $query->withTrashed(),
                    'invoiceItem.invoice:id,invoice_no',
                ])
                ->first();

            if (! $sourceMovement) {
                $referenceError = "Referensi {$referenceNo} tidak ditemukan.";
                $sourceMovement = null;
            } elseif ($sourceMovement->type !== StockMovement::TYPE_OUT || $sourceMovement->isCancelled()) {
                $referenceError = "Referensi {$referenceNo} bukan pengiriman aktif dan tidak dapat ditagih.";
                $sourceMovement = null;
            } elseif ($sourceMovement->invoiceItem) {
                $usedInvoiceNo = $sourceMovement->invoiceItem->invoice?->invoice_no ?? 'lain';
                $referenceError = "Referensi {$referenceNo} sudah dipakai pada invoice {$usedInvoiceNo}.";
                $sourceMovement = null;
            } else {
                $item = $sourceMovement->item;
                $customer = $sourceMovement->customer;

                $prefill = [
                    'customer_id' => $sourceMovement->customer_id,
                    'customer_name' => $customer?->name ?? '',
                    'customer_npwp' => $customer?->npwp ?? '',
                    'customer_address' => $customer?->address ?? '',
                    'delivery_note_no' => $sourceMovement->reference_no,
                    'invoice_date' => $sourceMovement->moved_at->toDateString(),
                    'items' => [[
                        'description' => $item?->name ?? 'Barang',
                        'quantity' => (float) $sourceMovement->quantity,
                        'unit' => $item?->unit ?? '',
                        'unit_price' => '',
                        'stock_movement_id' => $sourceMovement->id,
                        'base_quantity' => (float) $sourceMovement->quantity,
                        'base_unit' => $item?->unit ?? '',
                        'conversion_unit' => $item?->secondary_unit,
                        'conversion_factor' => $item?->conversion_factor !== null ? (float) $item?->conversion_factor : null,
                    ]],
                ];
            }
        }

        return view('invoices.create', compact(
            'customers',
            'nextInvoiceNo',
            'availableMovements',
            'sourceMovement',
            'referenceError',
            'prefill',
            'proformaInvoice',
            'piInvoiceType',
            'piError',
        ));
    }

    private function validatePiInvoiceType(ProformaInvoice $pi, string $type): ?string
    {
        if (! in_array($type, [Invoice::TYPE_FULL, Invoice::TYPE_DP, Invoice::TYPE_SETTLEMENT], true)) {
            return 'Jenis invoice dari PI tidak valid.';
        }

        if ($pi->isPelunasanDocument()) {
            $parentNo = $pi->parentPi()->value('pi_no');

            return 'PI Pelunasan adalah dokumen terpisah dan tidak dapat ditagihkan langsung. Buat Invoice dari PI induk'.($parentNo ? ' '.$parentNo : '').'.';
        }

        if ($type === Invoice::TYPE_FULL) {
            if ($pi->invoices()->exists() || $pi->taxInvoices()->exists()) {
                return 'PI ini sudah memiliki dokumen. Gunakan Invoice DP/Pelunasan atau hapus dokumen terkait terlebih dahulu.';
            }

            return null;
        }

        if ($pi->invoices()->where('invoice_type', $type)->exists()) {
            return $type === Invoice::TYPE_DP
                ? 'Invoice DP untuk PI ini sudah dibuat.'
                : 'Invoice Pelunasan untuk PI ini sudah dibuat.';
        }

        if ($type === Invoice::TYPE_DP) {
            if ((float) $pi->dp_percent <= 0) {
                return 'PI ini tidak memiliki DP. Buat Invoice Penuh dari PI.';
            }

            if ($pi->invoices()->where('invoice_type', Invoice::TYPE_FULL)->exists()
                || $pi->invoices()->where('invoice_type', Invoice::TYPE_SETTLEMENT)->exists()) {
                return 'Invoice DP tidak dapat dibuat setelah Invoice Penuh/Pelunasan ada.';
            }
        }

        if ($type === Invoice::TYPE_SETTLEMENT
            && $pi->invoices()->where('invoice_type', Invoice::TYPE_FULL)->exists()) {
            return 'PI ini sudah ditagih penuh, jadi Invoice Pelunasan tidak diperlukan.';
        }

        return null;
    }

    /**
     * Simpan invoice baru.
     */
    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $invoice = $this->invoiceService->create($request->validated());

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->invoice_no} berhasil dibuat.");
    }

    /**
     * Tampilan cetak invoice (siap dicetak atau disimpan sebagai PDF).
     */
    public function show(Invoice $invoice): View
    {
        $invoice->load([
            'items',
            'proformaInvoice',
            'taxInvoices',
            'paymentAllocations.payment',
        ]);

        return view('invoices.show', compact('invoice'));
    }

    /**
     * Form edit invoice.
     */
    public function edit(Invoice $invoice): View
    {
        $invoice->load(['items.stockMovement', 'proformaInvoice']);

        $customers = Customer::query()
            ->orderBy('name')
            ->get(['id', 'name', 'npwp', 'address']);

        $proformaInvoice = $invoice->proformaInvoice;
        $piInvoiceType = $invoice->invoice_type;

        return view('invoices.edit', compact('invoice', 'customers', 'proformaInvoice', 'piInvoiceType'));
    }

    /**
     * Perbarui invoice.
     */
    public function update(UpdateInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $invoice = $this->invoiceService->update($invoice, $request->validated());

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->invoice_no} berhasil diperbarui.");
    }

    /**
     * Hapus invoice.
     */
    public function destroy(Invoice $invoice): RedirectResponse
    {
        $invoiceNo = $invoice->invoice_no;
        $this->invoiceService->delete($invoice);

        return redirect()
            ->route('invoices.index')
            ->with('success', "Invoice {$invoiceNo} berhasil dihapus.");
    }
}
