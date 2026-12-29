<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentAllocationRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\UpdatePaymentRequest;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\ProformaInvoice;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService) {}

    /**
     * Laporan & daftar pembayaran dengan filter bank, status alokasi, customer, dan tanggal.
     */
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'bank' => trim((string) $request->query('bank', '')),
            'status' => trim((string) $request->query('status', '')),
            'date_from' => trim((string) $request->query('date_from', '')),
            'date_to' => trim((string) $request->query('date_to', '')),
        ];

        if (! array_key_exists($filters['bank'], Payment::BANKS)) {
            $filters['bank'] = '';
        }

        if (! in_array($filters['status'], ['allocated', 'partial', 'unallocated'], true)) {
            $filters['status'] = '';
        }

        $query = Payment::query()
            ->with(['allocations.invoice', 'allocations.proformaInvoice']);

        if ($filters['q'] !== '') {
            $search = $filters['q'];
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('payment_no', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%")
                    ->orWhereHas('allocations.invoice', fn ($invoiceQuery) => $invoiceQuery->where('invoice_no', 'like', "%{$search}%"))
                    ->orWhereHas('allocations.proformaInvoice', fn ($piQuery) => $piQuery->where('pi_no', 'like', "%{$search}%"));
            });
        }

        if ($filters['bank'] !== '') {
            $query->where('bank_code', $filters['bank']);
        }

        if ($filters['date_from'] !== '') {
            $query->whereDate('payment_date', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== '') {
            $query->whereDate('payment_date', '<=', $filters['date_to']);
        }

        $allocatedSubquery = '(select coalesce(sum(payment_allocations.amount), 0) from payment_allocations where payment_allocations.payment_id = payments.id)';

        if ($filters['status'] === 'allocated') {
            $query->whereRaw("{$allocatedSubquery} >= payments.amount - 0.005");
        } elseif ($filters['status'] === 'unallocated') {
            $query->whereRaw("{$allocatedSubquery} <= 0.004");
        } elseif ($filters['status'] === 'partial') {
            $query->whereRaw("{$allocatedSubquery} > 0.004 and {$allocatedSubquery} < payments.amount - 0.005");
        }

        $totalAmount = round((float) (clone $query)->sum('amount'), 2);
        $paymentCount = (clone $query)->count();
        $allocatedAmount = round((float) PaymentAllocation::query()
            ->whereIn('payment_id', (clone $query)->select('payments.id'))
            ->sum('amount'), 2);
        $summary = [
            'count' => $paymentCount,
            'total' => $totalAmount,
            'allocated' => $allocatedAmount,
            'unallocated' => round(max(0, $totalAmount - $allocatedAmount), 2),
        ];

        $payments = $query
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $banks = Payment::BANKS;

        return view('payments.index', compact('payments', 'filters', 'summary', 'banks'));
    }

    /**
     * Form catat pembayaran baru (bisa diprefill dari invoice atau PI).
     */
    public function create(Request $request): View
    {
        $customers = Customer::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $nextPaymentNo = $this->paymentService->previewNextNumber(now());
        $targets = $this->paymentService->allocationTargets();
        $prefill = null;
        $prefillNotice = null;
        $prefillError = null;

        $invoiceId = (int) $request->query('invoice');
        $piId = (int) $request->query('pi');

        if ($invoiceId > 0) {
            $invoice = Invoice::query()->with('paymentAllocations')->find($invoiceId);

            if (! $invoice) {
                $prefillError = 'Invoice rujukan tidak ditemukan.';
            } else {
                $remaining = $invoice->remainingAmount();
                $prefill = [
                    'customer_id' => $invoice->customer_id,
                    'customer_name' => $invoice->customer_name,
                    'bank_code' => array_key_exists((string) $invoice->bank_code, Payment::BANKS) ? $invoice->bank_code : null,
                    'reference_no' => $invoice->invoice_no,
                    'amount' => $remaining > 0.004 ? $remaining : '',
                    'note' => 'Pembayaran Invoice '.$invoice->invoice_no,
                    'allocations' => $remaining > 0.004
                        ? [['target' => 'invoice:'.$invoice->id, 'amount' => $remaining]]
                        : [],
                ];

                if ($remaining <= 0.004) {
                    $prefillNotice = "Invoice {$invoice->invoice_no} sudah lunas. Anda tetap dapat mencatat pembayaran sebagai kredit customer.";
                }
            }
        } elseif ($piId > 0) {
            $pi = ProformaInvoice::query()
                ->with([
                    'paymentAllocations',
                    'invoices.paymentAllocations',
                    'pelunasanDocument.paymentAllocations',
                    'pelunasanDocument.invoices.paymentAllocations',
                    'parentPi.paymentAllocations',
                    'parentPi.invoices.paymentAllocations',
                ])
                ->find($piId);

            if (! $pi) {
                $prefillError = 'PI rujukan tidak ditemukan.';
            } else {
                $targetPi = $pi;
                $remaining = $targetPi->targetRemainingAmount();

                if ($remaining <= 0.004 && $pi->pelunasanDocument && $pi->pelunasanDocument->targetRemainingAmount() > 0.004) {
                    $targetPi = $pi->pelunasanDocument;
                    $remaining = $targetPi->targetRemainingAmount();
                }

                $paymentInvoice = $targetPi->paymentInvoice();

                if ($paymentInvoice) {
                    $invoiceRemaining = $paymentInvoice->remainingAmount();
                    $prefill = [
                        'customer_id' => $paymentInvoice->customer_id,
                        'customer_name' => $paymentInvoice->customer_name,
                        'bank_code' => array_key_exists((string) $paymentInvoice->bank_code, Payment::BANKS) ? $paymentInvoice->bank_code : null,
                        'reference_no' => $paymentInvoice->invoice_no,
                        'amount' => $invoiceRemaining > 0.004 ? $invoiceRemaining : '',
                        'note' => 'Pembayaran Invoice '.$paymentInvoice->invoice_no,
                        'allocations' => $invoiceRemaining > 0.004
                            ? [['target' => 'invoice:'.$paymentInvoice->id, 'amount' => $invoiceRemaining]]
                            : [],
                    ];

                    if ($invoiceRemaining <= 0.004) {
                        $prefillNotice = "Invoice {$paymentInvoice->invoice_no} sudah lunas. Anda tetap dapat mencatat pembayaran sebagai kredit customer.";
                    }
                } else {
                    $prefill = [
                        'customer_id' => $targetPi->customer_id,
                        'customer_name' => $targetPi->customer_name,
                        'bank_code' => array_key_exists((string) $targetPi->bank_code, Payment::BANKS) ? $targetPi->bank_code : null,
                        'reference_no' => $targetPi->pi_no,
                        'amount' => $remaining > 0.004 ? $remaining : '',
                        'note' => 'Pembayaran PI '.$targetPi->pi_no,
                        'allocations' => $remaining > 0.004
                            ? [['target' => 'pi:'.$targetPi->id, 'amount' => $remaining]]
                            : [],
                    ];

                    if ($remaining <= 0.004) {
                        $prefillNotice = "PI {$targetPi->pi_no} sudah lunas. Anda tetap dapat mencatat pembayaran sebagai kredit customer.";
                    }
                }
            }
        }

        return view('payments.create', compact(
            'customers',
            'nextPaymentNo',
            'targets',
            'prefill',
            'prefillNotice',
            'prefillError',
        ));
    }

    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $payment = $this->paymentService->create($request->validated());

        return redirect()
            ->route('payments.show', $payment)
            ->with('success', "Pembayaran {$payment->payment_no} berhasil dicatat.");
    }

    public function show(Payment $payment): View
    {
        $payment->load(['allocations.invoice', 'allocations.proformaInvoice', 'creator', 'customer']);
        $targets = $this->paymentService->allocationTargets();
        $remaining = $payment->remainingAmount();

        return view('payments.show', compact('payment', 'targets', 'remaining'));
    }

    public function edit(Payment $payment): View
    {
        $payment->load(['allocations.invoice', 'allocations.proformaInvoice']);
        $customers = Customer::query()
            ->orderBy('name')
            ->get(['id', 'name']);
        $targets = $this->paymentService->allocationTargets($payment);

        return view('payments.edit', compact('payment', 'customers', 'targets'));
    }

    public function update(UpdatePaymentRequest $request, Payment $payment): RedirectResponse
    {
        $payment = $this->paymentService->update($payment, $request->validated());

        return redirect()
            ->route('payments.show', $payment)
            ->with('success', "Pembayaran {$payment->payment_no} berhasil diperbarui.");
    }

    public function destroy(Payment $payment): RedirectResponse
    {
        $paymentNo = $payment->payment_no;
        $this->paymentService->delete($payment);

        return redirect()
            ->route('payments.index')
            ->with('success', "Pembayaran {$paymentNo} berhasil dihapus dan alokasinya dilepas.");
    }

    public function storeAllocation(StorePaymentAllocationRequest $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validated();
        $allocation = $this->paymentService->addAllocation($payment, (string) $validated['target'], $validated['amount']);

        return redirect()
            ->route('payments.show', $payment)
            ->with('success', 'Alokasi ke '.$allocation->targetLabel().' berhasil ditambahkan.');
    }

    public function destroyAllocation(Payment $payment, PaymentAllocation $allocation): RedirectResponse
    {
        if ((int) $allocation->payment_id !== (int) $payment->id) {
            abort(404);
        }

        $label = $allocation->load(['invoice', 'proformaInvoice'])->targetLabel();
        $this->paymentService->deleteAllocation($allocation);

        return redirect()
            ->route('payments.show', $payment)
            ->with('success', "Alokasi ke {$label} berhasil dilepas.");
    }
}
