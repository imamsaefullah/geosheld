<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Rekap PO Masuk {{ $purchaseOrder->po_no }} — PT.Sanchuan Packing Indonesia</title>
        <meta name="robots" content="noindex,nofollow">

        @include('proforma-invoices._style')

        <style>
            .toolbar-title span { color: #047857; }
            .btn-primary {
                border-color: #059669;
                background: #059669;
                box-shadow: 0 6px 16px rgba(5, 150, 105, 0.22);
            }
            .btn-primary:hover { border-color: #047857; background: #047857; }
        </style>
    </head>
    <body>
        @php
            /** @var \App\Models\PurchaseOrder $po */
            $po = $purchaseOrder;
            $canManage = auth()->user()->canAccessFeature('invoices.manage');
            $hasLinkedDocuments = $po->proformaInvoices->isNotEmpty() || $po->invoices->isNotEmpty();
        @endphp

        <div class="invoice-toolbar no-print">
            <div class="toolbar-inner">
                <div class="toolbar-left">
                    <a class="btn btn-ghost" href="{{ route('invoices.index', ['tab' => 'po']) }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 12H5M11 18l-6-6 6-6" />
                        </svg>
                        Kembali
                    </a>
                    <span class="toolbar-title">Rekap PO Masuk <span>{{ $po->po_no }}</span></span>
                </div>
                <div class="toolbar-actions">
                    @if ($canManage && ! $hasLinkedDocuments)
                        <a class="btn btn-ghost" href="{{ route('purchase-orders.edit', $po) }}">Edit PO Masuk</a>
                    @endif
                    @if ($canManage)
                        <a class="btn btn-ghost" href="{{ route('proforma-invoices.create', ['po' => $po->id]) }}">Buat PI dari PO Masuk</a>
                        <a class="btn btn-sky" href="{{ route('invoices.create', ['po' => $po->id]) }}">Buat Invoice dari PO Masuk</a>
                    @endif
                    <button class="btn btn-primary" type="button" id="print-po-button">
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
            <h2 class="panel-title">Tindak Lanjut PO Masuk</h2>
            <div class="panel-grid">
                <div>
                    <p class="panel-title" style="margin-bottom:4px;">Proforma Invoice (PI)</p>
                    @if ($po->proformaInvoices->isEmpty())
                        <p class="doc-empty">Belum ada PI dari PO masuk ini.</p>
                    @else
                        <ul class="doc-list">
                            @foreach ($po->proformaInvoices as $pi)
                                <li>
                                    <span>
                                        <a href="{{ route('proforma-invoices.show', $pi) }}">{{ $pi->pi_no }}</a>
                                        <span class="doc-meta">&middot; {{ $pi->pi_date->format('d/m/Y') }} &middot; DP {{ $pi->dpPercentLabel() }}</span>
                                    </span>
                                    <span class="doc-meta" style="color:#0f172a;font-weight:600;">Rp {{ \App\Support\NumberInput::rupiah($pi->total_amount) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div>
                    <p class="panel-title" style="margin-bottom:4px;">Invoice</p>
                    @if ($po->invoices->isEmpty())
                        <p class="doc-empty">Belum ada Invoice dari PO masuk ini.</p>
                    @else
                        <ul class="doc-list">
                            @foreach ($po->invoices as $invoice)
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

                    @if ($canManage)
                        <div class="doc-actions" style="margin-top:10px;">
                            <a class="btn btn-ghost" href="{{ route('proforma-invoices.create', ['po' => $po->id]) }}">Buat PI dari PO Masuk</a>
                            <a class="btn btn-ghost" href="{{ route('invoices.create', ['po' => $po->id]) }}">Buat Invoice dari PO Masuk</a>
                            @if (! $hasLinkedDocuments)
                                <form method="POST" action="{{ route('purchase-orders.destroy', $po) }}" data-confirm="Hapus PO masuk {{ $po->po_no }}? Data barang di dalam PO juga akan dihapus.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger">Hapus PO Masuk</button>
                                </form>
                            @endif
                        </div>
                        <p class="doc-meta" style="margin:8px 0 0;">
                            @if ($hasLinkedDocuments)
                                PO masuk yang sudah memiliki PI atau Invoice terkunci dan tidak dapat diubah/dihapus.
                            @else
                                PO masuk dapat dijadikan rujukan PI (opsional DP) atau langsung Invoice akhir.
                            @endif
                        </p>
                    @endif
                </div>
            </div>
        </div>

        <div class="invoice-scroll">
            <article class="invoice-sheet" aria-label="Rekap PO Masuk {{ $po->po_no }}">
                <header class="invoice-header">
                    <img
                        class="company-header"
                        src="{{ asset('images/invoice-header.jpg') }}"
                        alt="印尼三川包装有限公司 — PT.SANCHUAN PACKING INDONESIA"
                    >
                </header>

                <h1 class="invoice-title">REKAP PO MASUK</h1>
                <p class="invoice-title-note">No. PO {{ $po->po_no }} &middot; Purchase Order dari Customer</p>

                <section class="invoice-meta" aria-label="Data customer dan PO masuk">
                    <div class="meta-left">
                        <p class="meta-greeting">PO Masuk dari Customer:</p>
                        <div class="meta-row">
                            <span class="meta-label">Nama</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $po->customer_name }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">Alamat</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value meta-address">{!! nl2br(e($po->customer_address ?: '-')) !!}</span>
                        </div>
                    </div>

                    <div class="meta-right">
                        <div class="meta-row">
                            <span class="meta-label">Tanggal</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $po->po_date->format('d/m/Y') }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">NPWP</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $po->customer_npwp ?: '' }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">No. PO</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $po->po_no }}</span>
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
                        @forelse ($po->items as $item)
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
                                <td colspan="6" class="empty-items-cell">Belum ada barang pada PO ini.</td>
                            </tr>
                        @endforelse
                        <tr class="items-total-row">
                            <td></td>
                            <td class="items-total-label">TOTAL</td>
                            <td class="cell-qty">{{ \App\Support\NumberInput::format($po->totalQuantity(), 3) }}</td>
                            <td class="cell-unit">{{ $po->summaryUnit() }}</td>
                            <td></td>
                            <td></td>
                        </tr>
                    </tbody>
                    <tbody>
                        <tr class="summary-row">
                            <td colspan="4" rowspan="4" class="terbilang-cell">
                                <p class="terbilang-label">Terbilang :</p>
                                <p class="terbilang-text">{{ \App\Support\Terbilang::toRupiah($po->total_amount) }}</p>
                            </td>
                            <td class="summary-label-cell">SUB TOTAL</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($po->subtotal) }}</span>
                                </div>
                            </td>
                        </tr>
                        <tr class="summary-row">
                            <td class="summary-label-cell">DPP PPN</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($po->dpp_amount) }}</span>
                                </div>
                            </td>
                        </tr>
                        <tr class="summary-row">
                            <td class="summary-label-cell">{{ $po->ppnLabel() }}</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($po->ppn_amount) }}</span>
                                </div>
                            </td>
                        </tr>
                        <tr class="summary-row">
                            <td class="summary-label-cell">TOTAL</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($po->total_amount) }}</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                @if ($po->notes)
                    <p class="invoice-notes"><strong>Catatan:</strong> {{ $po->notes }}</p>
                @endif

                <footer class="invoice-footer">
                    <div class="bank-info">
                        <p style="margin:0;font-size:12px;line-height:1.6;color:#334155;">
                            Dokumen ini merupakan rekapan Purchase Order (PO) yang masuk dari customer ke PT Sanchuan Packing Indonesia.<br>
                            Mohon periksa kembali spesifikasi barang, jumlah, dan harga sebelum diproses.
                        </p>
                    </div>

                    <div class="signature-block">
                        <p class="signature-greeting">Dibuat Oleh,</p>
                        <br>
                        <br>
                        <br>
                        <br>
                        <p class="signature-name">{{ $po->signer_name ?: 'CHEN DAXI' }}</p>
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
                const printButton = document.getElementById('print-po-button');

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
