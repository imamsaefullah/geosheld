<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaxInvoiceRequest;
use App\Models\ProformaInvoice;
use App\Models\TaxInvoice;
use App\Services\TaxInvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaxInvoiceController extends Controller
{
    public function __construct(private readonly TaxInvoiceService $taxInvoiceService) {}

    public function create(Request $request): View|RedirectResponse
    {
        $piId = (int) $request->query('pi');
        $type = trim((string) $request->query('type', ''));

        $proformaInvoice = ProformaInvoice::query()->with('items')->find($piId);

        if (! $proformaInvoice) {
            return redirect()
                ->route('invoices.index', ['tab' => 'pi'])
                ->with('error', 'PI rujukan tidak ditemukan.');
        }

        $available = collect($this->taxInvoiceService->availableTypes($proformaInvoice));
        $selected = $available->firstWhere('type', $type);

        if (! $selected) {
            return redirect()
                ->route('proforma-invoices.show', $proformaInvoice)
                ->with('error', 'Faktur Pajak untuk tahap ini tidak tersedia atau sudah diterbitkan.');
        }

        return view('tax-invoices.create', [
            'proformaInvoice' => $proformaInvoice,
            'type' => $selected['type'],
            'label' => $selected['label'],
            'allocation' => $selected,
        ]);
    }

    public function store(StoreTaxInvoiceRequest $request): RedirectResponse
    {
        $proformaInvoice = ProformaInvoice::query()->findOrFail((int) $request->validated('proforma_invoice_id'));
        $taxInvoice = $this->taxInvoiceService->create($proformaInvoice, $request->validated());

        return redirect()
            ->route('tax-invoices.show', $taxInvoice)
            ->with('success', 'Faktur Pajak '.$taxInvoice->tax_invoice_no.' berhasil diterbitkan.');
    }

    public function show(TaxInvoice $taxInvoice): View
    {
        $taxInvoice->load(['proformaInvoice', 'invoice']);

        return view('tax-invoices.show', compact('taxInvoice'));
    }

    public function destroy(TaxInvoice $taxInvoice): RedirectResponse
    {
        $taxInvoiceNo = $taxInvoice->tax_invoice_no;
        $proformaInvoice = $taxInvoice->proformaInvoice;
        $this->taxInvoiceService->delete($taxInvoice);

        return redirect()
            ->route('proforma-invoices.show', $proformaInvoice)
            ->with('success', "Faktur Pajak {$taxInvoiceNo} berhasil dihapus.");
    }
}
