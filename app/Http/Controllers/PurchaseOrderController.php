<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseOrderRequest;
use App\Http\Requests\UpdatePurchaseOrderRequest;
use App\Models\Customer;
use App\Models\PurchaseOrder;
use App\Services\PurchaseOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function __construct(private readonly PurchaseOrderService $purchaseOrderService) {}

    public function create(): View
    {
        $customers = Customer::query()
            ->orderBy('name')
            ->get(['id', 'name', 'npwp', 'address']);

        $nextPoNo = $this->purchaseOrderService->previewNextNumber(now());

        return view('purchase-orders.create', compact('customers', 'nextPoNo'));
    }

    public function store(StorePurchaseOrderRequest $request): RedirectResponse
    {
        $purchaseOrder = $this->purchaseOrderService->create($request->validated());

        return redirect()
            ->route('purchase-orders.show', $purchaseOrder)
            ->with('success', "PO masuk {$purchaseOrder->po_no} berhasil dicatat.");
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        $purchaseOrder->load([
            'items',
            'proformaInvoices',
            'invoices',
        ]);

        return view('purchase-orders.show', compact('purchaseOrder'));
    }

    public function edit(PurchaseOrder $purchaseOrder): View|RedirectResponse
    {
        if ($purchaseOrder->hasLinkedDocuments()) {
            return redirect()
                ->route('purchase-orders.show', $purchaseOrder)
                ->with('error', 'PO masuk yang sudah memiliki PI atau Invoice tidak dapat diubah.');
        }

        $purchaseOrder->load('items');
        $customers = Customer::query()
            ->orderBy('name')
            ->get(['id', 'name', 'npwp', 'address']);
        $nextPoNo = $purchaseOrder->po_no;

        return view('purchase-orders.edit', compact('purchaseOrder', 'customers', 'nextPoNo'));
    }

    public function update(UpdatePurchaseOrderRequest $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $purchaseOrder = $this->purchaseOrderService->update($purchaseOrder, $request->validated());

        return redirect()
            ->route('purchase-orders.show', $purchaseOrder)
            ->with('success', "PO masuk {$purchaseOrder->po_no} berhasil diperbarui.");
    }

    public function destroy(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $poNo = $purchaseOrder->po_no;
        $this->purchaseOrderService->delete($purchaseOrder);

        return redirect()
            ->route('invoices.index', ['tab' => 'po'])
            ->with('success', "PO masuk {$poNo} berhasil dihapus.");
    }
}
