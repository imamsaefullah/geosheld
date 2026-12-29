<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProformaInvoiceRequest;
use App\Http\Requests\UpdateProformaInvoiceRequest;
use App\Models\Customer;
use App\Models\ProformaInvoice;
use App\Models\PurchaseOrder;
use App\Models\TaxInvoice;
use App\Services\ProformaInvoiceService;
use App\Services\TaxInvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProformaInvoiceController extends Controller
{
    public function __construct(
        private readonly ProformaInvoiceService $proformaInvoiceService,
        private readonly TaxInvoiceService $taxInvoiceService,
    ) {}

    public function create(Request $request): View
    {
        $customers = Customer::query()
            ->orderBy('name')
            ->get(['id', 'name', 'npwp', 'address']);

        $nextPiNo = $this->proformaInvoiceService->previewNextNumber(now());

        $purchaseOrder = null;
        $poId = (int) $request->query('po');

        if ($poId > 0) {
            $purchaseOrder = PurchaseOrder::query()->with('items')->find($poId);
        }

        return view('proforma-invoices.create', compact('customers', 'nextPiNo', 'purchaseOrder'));
    }

    public function store(StoreProformaInvoiceRequest $request): RedirectResponse
    {
        $proformaInvoice = $this->proformaInvoiceService->create($request->validated());

        return redirect()
            ->route('proforma-invoices.show', $proformaInvoice)
            ->with('success', "PI {$proformaInvoice->pi_no} berhasil dibuat.");
    }

    public function show(ProformaInvoice $proformaInvoice): View|RedirectResponse
    {
        if ($proformaInvoice->isPelunasanDocument()) {
            return redirect()->route('proforma-invoices.pelunasan', $proformaInvoice);
        }

        $proformaInvoice->load([
            'items',
            'paymentAllocations.payment',
            'invoices.taxInvoices',
            'invoices.paymentAllocations.payment',
            'taxInvoices.invoice',
            'pelunasanDocument.paymentAllocations.payment',
            'pelunasanDocument.invoices.paymentAllocations.payment',
        ]);

        $availableTaxTypes = $this->taxInvoiceService->availableTypes($proformaInvoice);

        return view('proforma-invoices.show', compact('proformaInvoice', 'availableTaxTypes'));
    }

    public function pelunasan(ProformaInvoice $proformaInvoice): View|RedirectResponse
    {
        if ($proformaInvoice->isPelunasanDocument()) {
            $proformaInvoice->load(['items', 'parentPi']);
            $allocation = $proformaInvoice->allocationFor(TaxInvoice::TYPE_SETTLEMENT);

            return view('proforma-invoices.pelunasan', compact('proformaInvoice', 'allocation'));
        }

        if (! $proformaInvoice->isSplitBilling()) {
            return redirect()
                ->route('proforma-invoices.show', $proformaInvoice)
                ->with('error', 'PI ini tidak memiliki sisa pelunasan, jadi tidak ada dokumen PI Pelunasan.');
        }

        $existing = $proformaInvoice->pelunasanDocument()->first();

        if ($existing) {
            return redirect()->route('proforma-invoices.pelunasan', $existing);
        }

        return redirect()
            ->route('proforma-invoices.show', $proformaInvoice)
            ->with('error', 'Klik tombol "Cetak PI Pelunasan" untuk membuat dokumen PI Pelunasan terlebih dahulu.');
    }

    public function storePelunasan(ProformaInvoice $proformaInvoice): RedirectResponse
    {
        if ($proformaInvoice->isPelunasanDocument() || ! $proformaInvoice->isSplitBilling()) {
            return redirect()
                ->route('proforma-invoices.show', $proformaInvoice->isPelunasanDocument() && $proformaInvoice->parentPi ? $proformaInvoice->parentPi : $proformaInvoice)
                ->with('error', 'PI ini tidak memiliki sisa pelunasan yang dapat dibuatkan PI Pelunasan.');
        }

        $existing = $proformaInvoice->pelunasanDocument()->first();

        if ($existing) {
            return redirect()
                ->route('proforma-invoices.pelunasan', $existing)
                ->with('success', "PI Pelunasan {$existing->pi_no} sudah tersedia.");
        }

        $pelunasan = $this->proformaInvoiceService->createPelunasan($proformaInvoice);

        return redirect()
            ->route('proforma-invoices.pelunasan', $pelunasan)
            ->with('success', "PI Pelunasan {$pelunasan->pi_no} berhasil dibuat.");
    }

    public function edit(ProformaInvoice $proformaInvoice): View|RedirectResponse
    {
        if ($proformaInvoice->hasAnyDocuments()) {
            return redirect()
                ->route('proforma-invoices.show', $proformaInvoice)
                ->with('error', 'PI yang sudah memiliki Invoice, Faktur Pajak, atau PI Pelunasan tidak dapat diubah.');
        }

        $proformaInvoice->load('items');
        $customers = Customer::query()
            ->orderBy('name')
            ->get(['id', 'name', 'npwp', 'address']);
        $nextPiNo = $proformaInvoice->pi_no;

        return view('proforma-invoices.edit', compact('proformaInvoice', 'customers', 'nextPiNo'));
    }

    public function update(UpdateProformaInvoiceRequest $request, ProformaInvoice $proformaInvoice): RedirectResponse
    {
        $proformaInvoice = $this->proformaInvoiceService->update($proformaInvoice, $request->validated());

        if ($proformaInvoice->isPelunasanDocument()) {
            return redirect()
                ->route('proforma-invoices.pelunasan', $proformaInvoice)
                ->with('success', "PI Pelunasan {$proformaInvoice->pi_no} berhasil diperbarui.");
        }

        return redirect()
            ->route('proforma-invoices.show', $proformaInvoice)
            ->with('success', "PI {$proformaInvoice->pi_no} berhasil diperbarui.");
    }

    public function destroy(ProformaInvoice $proformaInvoice): RedirectResponse
    {
        $piNo = $proformaInvoice->pi_no;
        $this->proformaInvoiceService->delete($proformaInvoice);

        return redirect()
            ->route('invoices.index', ['tab' => 'pi'])
            ->with('success', "PI {$piNo} berhasil dihapus.");
    }
}
