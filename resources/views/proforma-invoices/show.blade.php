<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Proforma Invoice {{ $proformaInvoice->pi_no }} — PT.Sanchuan Packing Indonesia</title>
        <meta name="robots" content="noindex,nofollow">

        @include('proforma-invoices._style')
    </head>
    <body>
        @php
            /** @var \App\Models\ProformaInvoice $pi */
            $pi = $proformaInvoice;
            $canManage = auth()->user()->canAccessFeature('invoices.manage');
            $hasDpInvoice = $pi->hasInvoiceType(\App\Models\Invoice::TYPE_DP);
            $hasSettlementInvoice = $pi->hasInvoiceType(\App\Models\Invoice::TYPE_SETTLEMENT);
            $hasFullInvoice = $pi->hasInvoiceType(\App\Models\Invoice::TYPE_FULL);
            $hasAnyInvoice = $pi->invoices->isNotEmpty();
            $hasAnyTaxInvoice = $pi->taxInvoices->isNotEmpty();
            $pelunasanChild = $pi->pelunasanDocument;
            $childSummary = $pelunasanChild ? $pelunasanChild->documentSummary() : null;
            $canCreateDp = (float) $pi->dp_percent > 0 && ! $hasDpInvoice && ! $hasSettlementInvoice && ! $hasFullInvoice;
            $canCreateSettlement = ! $hasSettlementInvoice && ! $hasFullInvoice;
            $canCreateFull = ! $hasAnyInvoice && ! $hasAnyTaxInvoice;
            $bank = $pi->bankAccount();
            $piPaid = $pi->paidAmount();
            $piRemaining = $pi->remainingAmount();
            $paymentTargetPi = $pi;
            $paymentTargetRemaining = $pi->targetRemainingAmount();
            if ($paymentTargetRemaining <= 0.004 && $pelunasanChild && $pelunasanChild->targetRemainingAmount() > 0.004) {
                $paymentTargetPi = $pelunasanChild;
                $paymentTargetRemaining = $pelunasanChild->targetRemainingAmount();
            }
            $canViewPayments = auth()->user()->canAccessFeature('payments.view');
            $canManagePayments = auth()->user()->canAccessFeature('payments.manage');
            $piPaymentAllocations = $pi->paymentAllocations;
            $invoicePaymentAllocations = $pi->invoices->flatMap(fn ($invoice) => $invoice->paymentAllocations->map(fn ($allocation) => ['invoice' => $invoice, 'allocation' => $allocation]));
            $childPaymentAllocations = $pelunasanChild ? $pelunasanChild->paymentAllocations : collect();
            $childInvoicePaymentAllocations = $pelunasanChild ? $pelunasanChild->invoices->flatMap(fn ($invoice) => $invoice->paymentAllocations->map(fn ($allocation) => ['invoice' => $invoice, 'allocation' => $allocation])) : collect();
        @endphp

        <div class="invoice-toolbar no-print">
            <div class="toolbar-inner">
                <div class="toolbar-left">
                    <a class="btn btn-ghost" href="{{ route('invoices.index', ['tab' => 'pi']) }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 12H5M11 18l-6-6 6-6" />
                        </svg>
                        Kembali
                    </a>
                    <span class="toolbar-title">Proforma Invoice <span>{{ $pi->pi_no }}</span></span>
                </div>
                <div class="toolbar-actions">
                    @if ($canManage && ! $pi->hasAnyDocuments())
                        <a class="btn btn-ghost" href="{{ route('proforma-invoices.edit', $pi) }}">Edit PI</a>
                    @endif
                    @if ($pi->isSplitBilling())
                        @if ($pelunasanChild)
                            <a class="btn btn-ghost" href="{{ route('proforma-invoices.pelunasan', $pelunasanChild) }}">Cetak PI Pelunasan</a>
                        @elseif ($canManage)
                            <form method="POST" action="{{ route('proforma-invoices.pelunasan.store', $pi) }}" style="margin:0;">
                                @csrf
                                <button class="btn btn-ghost" type="submit" data-loading-text="Membuat...">Cetak PI Pelunasan</button>
                            </form>
                        @endif
                    @endif
                    @if ($canManage && $canCreateDp)
                        <a class="btn btn-sky" href="{{ route('invoices.create', ['pi' => $pi->id, 'type' => \App\Models\Invoice::TYPE_DP]) }}">Buat Invoice DP {{ $pi->dpPercentLabel() }}</a>
                    @endif
                    @if ($canManage && $canCreateSettlement)
                        <a class="btn btn-sky" href="{{ route('invoices.create', ['pi' => $pi->id, 'type' => \App\Models\Invoice::TYPE_SETTLEMENT]) }}">Buat Invoice Pelunasan</a>
                    @endif
                    @if ($canManage && $canCreateFull)
                        <a class="btn btn-ghost" href="{{ route('invoices.create', ['pi' => $pi->id, 'type' => \App\Models\Invoice::TYPE_FULL]) }}">Buat Invoice Penuh</a>
                    @endif
                    @if ($canManagePayments && $canViewPayments && $paymentTargetRemaining > 0.004)
                        <a class="btn btn-ghost" href="{{ route('payments.create', ['pi' => $paymentTargetPi->id]) }}">Catat Pembayaran</a>
                    @endif
                    <button class="btn btn-primary" type="button" id="print-invoice-button">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                            <path d="M6 14h12v7H6z" />
                        </svg>
                        Cetak / Simpan PDF
                    </button>
                </div>
            </div>
        </div>

        @if (session('success'))
            <div class="invoice-flash no-print" role="status">
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="invoice-flash no-print" style="border-color:#fecdd3;background:#fff1f2;color:#9f1239;" role="alert">
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <div class="no-print-panel no-print">
            <h2 class="panel-title">Dokumen Turunan PI</h2>
            <div class="panel-grid">
                <div>
                    <p class="panel-title" style="margin-bottom:4px;">Invoice</p>
                    @if ($pi->invoices->isEmpty())
                        <p class="doc-empty">Belum ada invoice.</p>
                    @else
                        <ul class="doc-list">
                            @foreach ($pi->invoices as $invoice)
                                <li>
                                    <span>
                                        <a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->invoice_no }}</a>
                                        <span class="doc-meta">&middot; {{ $invoice->typeLabel() }} &middot; {{ $invoice->invoice_date->format('d/m/Y') }}</span>
                                    </span>
                                    <span class="doc-meta" style="color:#0f172a;font-weight:600;">
                                        Rp {{ \App\Support\NumberInput::rupiah($invoice->total_amount) }}
                                        &middot; {{ $invoice->paymentStatusLabel() }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div>
                    <p class="panel-title" style="margin-bottom:4px;">Faktur Pajak</p>
                    @if ($pi->taxInvoices->isEmpty())
                        <p class="doc-empty">Belum ada Faktur Pajak.</p>
                    @else
                        <ul class="doc-list">
                            @foreach ($pi->taxInvoices as $taxInvoice)
                                <li>
                                    <span>
                                        <a href="{{ route('tax-invoices.show', $taxInvoice) }}">{{ $taxInvoice->tax_invoice_no }}</a>
                                        <span class="doc-meta">&middot; {{ $taxInvoice->typeLabel() }} &middot; {{ $taxInvoice->tax_invoice_date->format('d/m/Y') }}</span>
                                    </span>
                                    <span class="doc-actions">
                                        <span class="doc-meta" style="color:#0f172a;font-weight:600;">Rp {{ \App\Support\NumberInput::rupiah($taxInvoice->total_amount) }}</span>
                                        @if ($canManage)
                                            <form method="POST" action="{{ route('tax-invoices.destroy', $taxInvoice) }}" data-confirm="Hapus Faktur Pajak {{ $taxInvoice->tax_invoice_no }}?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger">Hapus</button>
                                            </form>
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($canManage && count($availableTaxTypes) > 0)
                        <div class="doc-actions" style="margin-top:10px;">
                            @foreach ($availableTaxTypes as $available)
                                <a class="btn btn-ghost" href="{{ route('tax-invoices.create', ['pi' => $pi->id, 'type' => $available['type']]) }}">
                                    Terbitkan {{ $available['label'] }}
                                </a>
                            @endforeach
                        </div>
                        <p class="doc-meta" style="margin:8px 0 0;">Faktur Pajak dapat diterbitkan dengan atau tanpa Invoice.</p>
                    @endif
                </div>
            </div>

            @if ($pelunasanChild && $childSummary)
                <div style="margin-top:16px;border-top:1px solid #e2e8f0;padding-top:12px;">
                    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
                        <p class="panel-title" style="margin:0;">PI Pelunasan</p>
                        <span class="doc-meta">
                            Status: <strong style="color:#0f172a;">{{ $childSummary['status_label'] }}</strong>
                            &middot; Sisa Rp {{ \App\Support\NumberInput::rupiah($childSummary['remaining']) }}
                        </span>
                    </div>
                    <ul class="doc-list" style="margin-top:6px;">
                        <li>
                            <span>
                                <a href="{{ route('proforma-invoices.pelunasan', $pelunasanChild) }}">{{ $pelunasanChild->pi_no }}</a>
                                <span class="doc-meta">&middot; PI Pelunasan {{ $pelunasanChild->settlementPercentLabel() }} &middot; {{ $pelunasanChild->pi_date->format('d/m/Y') }}</span>
                            </span>
                            <span class="doc-meta" style="color:#0f172a;font-weight:600;">Rp {{ \App\Support\NumberInput::rupiah($childSummary['total']) }}</span>
                        </li>
                    </ul>
                </div>
            @endif

            <div style="margin-top:16px;border-top:1px solid #e2e8f0;padding-top:12px;">
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
                    <p class="panel-title" style="margin:0;">Pembayaran PI</p>
                    <span class="doc-meta">
                        Status: <strong style="color:#0f172a;">{{ $pi->paymentStatusLabel() }}</strong>
                        &middot; Dibayar Rp {{ \App\Support\NumberInput::rupiah($piPaid) }}
                        &middot; Sisa Rp {{ \App\Support\NumberInput::rupiah($piRemaining) }}
                    </span>
                </div>

                @if ($piPaymentAllocations->isEmpty() && $invoicePaymentAllocations->isEmpty() && $childPaymentAllocations->isEmpty() && $childInvoicePaymentAllocations->isEmpty())
                    <p class="doc-empty" style="margin-top:6px;">Belum ada pembayaran untuk PI ini.</p>
                @else
                    <ul class="doc-list" style="margin-top:6px;">
                        @foreach ($piPaymentAllocations as $allocation)
                            <li>
                                <span>
                                    @if ($canViewPayments && $allocation->payment)
                                        <a href="{{ route('payments.show', $allocation->payment) }}">{{ $allocation->payment->payment_no }}</a>
                                    @else
                                        {{ $allocation->payment?->payment_no ?? 'Pembayaran' }}
                                    @endif
                                    <span class="doc-meta">&middot; langsung ke PI &middot; {{ $allocation->payment?->payment_date?->format('d/m/Y') }} &middot; {{ $allocation->payment?->bankLabel() }}</span>
                                </span>
                                <span class="doc-meta" style="color:#0f172a;font-weight:600;">Rp {{ \App\Support\NumberInput::rupiah($allocation->amount) }}</span>
                            </li>
                        @endforeach
                        @foreach ($childPaymentAllocations as $allocation)
                            <li>
                                <span>
                                    @if ($canViewPayments && $allocation->payment)
                                        <a href="{{ route('payments.show', $allocation->payment) }}">{{ $allocation->payment->payment_no }}</a>
                                    @else
                                        {{ $allocation->payment?->payment_no ?? 'Pembayaran' }}
                                    @endif
                                    <span class="doc-meta">&middot; langsung ke PI Pelunasan {{ $pelunasanChild?->pi_no }} &middot; {{ $allocation->payment?->payment_date?->format('d/m/Y') }} &middot; {{ $allocation->payment?->bankLabel() }}</span>
                                </span>
                                <span class="doc-meta" style="color:#0f172a;font-weight:600;">Rp {{ \App\Support\NumberInput::rupiah($allocation->amount) }}</span>
                            </li>
                        @endforeach
                        @foreach ($invoicePaymentAllocations as $entry)
                            @php
                                $relatedInvoice = $entry['invoice'];
                                $relatedAllocation = $entry['allocation'];
                            @endphp
                            <li>
                                <span>
                                    @if ($canViewPayments && $relatedAllocation->payment)
                                        <a href="{{ route('payments.show', $relatedAllocation->payment) }}">{{ $relatedAllocation->payment->payment_no }}</a>
                                    @else
                                        {{ $relatedAllocation->payment?->payment_no ?? 'Pembayaran' }}
                                    @endif
                                    <span class="doc-meta">&middot; untuk <a href="{{ route('invoices.show', $relatedInvoice) }}">{{ $relatedInvoice->invoice_no }}</a> &middot; {{ $relatedAllocation->payment?->payment_date?->format('d/m/Y') }}</span>
                                </span>
                                <span class="doc-meta" style="color:#0f172a;font-weight:600;">Rp {{ \App\Support\NumberInput::rupiah($relatedAllocation->amount) }}</span>
                            </li>
                        @endforeach
                        @foreach ($childInvoicePaymentAllocations as $entry)
                            @php
                                $relatedInvoice = $entry['invoice'];
                                $relatedAllocation = $entry['allocation'];
                            @endphp
                            <li>
                                <span>
                                    @if ($canViewPayments && $relatedAllocation->payment)
                                        <a href="{{ route('payments.show', $relatedAllocation->payment) }}">{{ $relatedAllocation->payment->payment_no }}</a>
                                    @else
                                        {{ $relatedAllocation->payment?->payment_no ?? 'Pembayaran' }}
                                    @endif
                                    <span class="doc-meta">&middot; untuk <a href="{{ route('invoices.show', $relatedInvoice) }}">{{ $relatedInvoice->invoice_no }}</a> &middot; {{ $relatedAllocation->payment?->payment_date?->format('d/m/Y') }}</span>
                                </span>
                                <span class="doc-meta" style="color:#0f172a;font-weight:600;">Rp {{ \App\Support\NumberInput::rupiah($relatedAllocation->amount) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($canManagePayments && $canViewPayments && $paymentTargetRemaining > 0.004)
                    <div class="doc-actions" style="margin-top:10px;">
                        <a class="btn btn-ghost" href="{{ route('payments.create', ['pi' => $paymentTargetPi->id]) }}">Catat Pembayaran untuk PI ini</a>
                        <a class="btn btn-ghost" href="{{ route('payments.index', ['q' => $pi->pi_no]) }}">Lihat di Laporan</a>
                    </div>
                @endif
            </div>
        </div>

        <div class="invoice-scroll">
            <article class="invoice-sheet" aria-label="Proforma Invoice {{ $pi->pi_no }}">
                <header class="invoice-header">
                    <img
                        class="company-header"
                        src="{{ asset('images/invoice-header.jpg') }}"
                        alt="印尼三川包装有限公司 — PT.SANCHUAN PACKING INDONESIA"
                    >
                </header>

                <h1 class="invoice-title">PROFORMA INVOICE</h1>
                <p class="invoice-title-note">
                    DP {{ $pi->dpPercentLabel() }} &middot; Pelunasan {{ $pi->settlementPercentLabel() }} &middot; {{ $pi->taxModeLabel() }}
                </p>

                <section class="invoice-meta" aria-label="Data customer dan PI">
                    <div class="meta-left">
                        <p class="meta-greeting">Kepada YTH,</p>
                        <div class="meta-row">
                            <span class="meta-label">Nama</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $pi->customer_name }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">Alamat</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value meta-address">{!! nl2br(e($pi->customer_address ?: '-')) !!}</span>
                        </div>
                    </div>

                    <div class="meta-right">
                        <div class="meta-row">
                            <span class="meta-label">Tanggal</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $pi->pi_date->format('d/m/Y') }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">NPWP</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $pi->customer_npwp ?: '' }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">No. PI</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $pi->pi_no }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">No. PO</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $pi->po_no ?: '' }}</span>
                        </div>
                    </div>
                </section>

                <table class="invoice-table">
                    <colgroup>
                        <col style="width: 8%">
                        <col style="width: 34%">
                        <col style="width: 10%">
                        <col style="width: 8%">
                        <col style="width: 18%">
                        <col style="width: 22%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th scope="col">NO</th>
                            <th scope="col">JENIS BARANG</th>
                            <th scope="col">QTY</th>
                            <th scope="col">UNIT</th>
                            <th scope="col">HARGA</th>
                            <th scope="col">JUMLAH</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pi->items as $item)
                            <tr>
                                <td class="cell-no">{{ $loop->iteration }}</td>
                                <td class="cell-desc">{{ $item->description }}</td>
                                <td class="cell-qty">{{ \App\Support\NumberInput::format($item->quantity, 3) }}</td>
                                <td class="cell-unit">{{ $item->unit }}</td>
                                <td>
                                    <div class="money-cell">
                                        <span>Rp</span>
                                        <span>{{ \App\Support\NumberInput::rupiah($item->unit_price) }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="money-cell">
                                        <span>Rp</span>
                                        <span>{{ \App\Support\NumberInput::rupiah($item->line_total) }}</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-items-cell">Belum ada barang pada PI ini.</td>
                            </tr>
                        @endforelse
                        <tr class="items-total-row">
                            <td></td>
                            <td class="items-total-label">TOTAL</td>
                            <td class="cell-qty">{{ \App\Support\NumberInput::format($pi->totalQuantity(), 3) }}</td>
                            <td class="cell-unit">{{ $pi->summaryUnit() }}</td>
                            <td></td>
                            <td></td>
                        </tr>
                    </tbody>
                    <tbody>
                        <tr class="summary-row">
                            <td colspan="4" rowspan="5" class="terbilang-cell">
                                <p class="terbilang-label">Terbilang :</p>
                                <p class="terbilang-text">{{ \App\Support\Terbilang::toRupiah($pi->total_amount) }}</p>
                            </td>
                            <td class="summary-label-cell">SUB TOTAL</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($pi->subtotal) }}</span>
                                </div>
                            </td>
                        </tr>
                        <tr class="summary-row">
                            <td class="summary-label-cell">DPP PPN</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($pi->dpp_amount) }}</span>
                                </div>
                            </td>
                        </tr>
                        <tr class="summary-row">
                            <td class="summary-label-cell">{{ $pi->ppnLabel() }}</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($pi->ppn_amount) }}</span>
                                </div>
                            </td>
                        </tr>
                        <tr class="summary-row">
                            <td class="summary-label-cell">TOTAL</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($pi->total_amount) }}</span>
                                </div>
                            </td>
                        </tr>
                        <tr class="summary-row">
                            <td class="summary-label-cell">DP {{ $pi->dpPercentLabel() }}</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($pi->dp_amount) }}</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                @if ($pi->notes)
                    <p class="invoice-notes"><strong>Catatan:</strong> {{ $pi->notes }}</p>
                @endif

                <footer class="invoice-footer">
                    <div class="bank-info">
                        <p class="bank-row">
                            <span class="bank-label">A/C</span>
                            <span class="bank-colon">:</span>
                            <span class="bank-value">{{ $bank['account_no'] }}</span>
                        </p>
                        <p class="bank-row">
                            <span class="bank-label">A/N</span>
                            <span class="bank-colon">:</span>
                            <span class="bank-value">{{ $bank['account_name'] }}</span>
                        </p>
                        <p class="bank-row">
                            <span class="bank-label">BANK</span>
                            <span class="bank-colon">:</span>
                            <span class="bank-value">{{ $bank['bank'] }}</span>
                        </p>
                    </div>

                    <div class="signature-block">
                        <p class="signature-greeting">Hormat Kami,</p>
                        <br>
                        <br>
                        <br>
                        <br>
                        <p class="signature-name">{{ $pi->signer_name ?: 'CHEN DAXI' }}</p>
                    </div>
                </footer>
            </article>
        </div>

        <dialog id="confirm-dialog" class="confirm-dialog" aria-labelledby="confirm-dialog-title">
            <div class="confirm-dialog-inner">
                <h2 id="confirm-dialog-title">Konfirmasi Hapus</h2>
                <p data-confirm-message></p>
                <div class="confirm-dialog-actions">
                    <button type="button" class="confirm-cancel" data-confirm-cancel>Batal</button>
                    <button type="button" class="confirm-ok" data-confirm-ok>Ya, Hapus</button>
                </div>
            </div>
        </dialog>

        <script>
            (function () {
                const printButton = document.getElementById('print-invoice-button');

                if (printButton) {
                    printButton.addEventListener('click', function () {
                        window.print();
                    });
                }

                const confirmDialog = document.getElementById('confirm-dialog');
                let pendingForm = null;

                function closeConfirmDialog() {
                    pendingForm = null;
                    if (confirmDialog && confirmDialog.open) confirmDialog.close();
                }

                if (confirmDialog) {
                    confirmDialog.querySelector('[data-confirm-cancel]').addEventListener('click', closeConfirmDialog);
                    confirmDialog.querySelector('[data-confirm-ok]').addEventListener('click', function () {
                        const form = pendingForm;
                        if (confirmDialog.open) confirmDialog.close();
                        pendingForm = null;
                        if (form) {
                            form.dataset.confirmed = '1';
                            form.requestSubmit();
                        }
                    });
                    confirmDialog.addEventListener('click', function (event) {
                        if (event.target === confirmDialog) closeConfirmDialog();
                    });
                    confirmDialog.addEventListener('cancel', function () {
                        pendingForm = null;
                    });
                }

                document.addEventListener('submit', function (event) {
                    const form = event.target;
                    if (!(form instanceof HTMLFormElement)) return;
                    if (form.dataset.confirm && form.dataset.confirmed !== '1') {
                        event.preventDefault();
                        if (confirmDialog) {
                            pendingForm = form;
                            confirmDialog.querySelector('[data-confirm-message]').textContent = form.dataset.confirm;
                            confirmDialog.showModal();
                        }
                        return;
                    }
                    delete form.dataset.confirmed;
                });
            })();
        </script>
    </body>
</html>
