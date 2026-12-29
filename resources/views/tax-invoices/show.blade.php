<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Faktur Pajak {{ $taxInvoice->tax_invoice_no }} — PT.Sanchuan Packing Indonesia</title>
        <meta name="robots" content="noindex,nofollow">

        @include('proforma-invoices._style')
    </head>
    <body>
        @php
            /** @var \App\Models\TaxInvoice $taxInvoice */
            $pi = $taxInvoice->proformaInvoice;
            $canManage = auth()->user()->canAccessFeature('invoices.manage');
        @endphp

        <div class="invoice-toolbar no-print">
            <div class="toolbar-inner">
                <div class="toolbar-left">
                    <a class="btn btn-ghost" href="{{ route('proforma-invoices.show', $pi) }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 12H5M11 18l-6-6 6-6" />
                        </svg>
                        Kembali ke PI
                    </a>
                    <span class="toolbar-title">Faktur Pajak <span>{{ $taxInvoice->tax_invoice_no }}</span></span>
                </div>
                <div class="toolbar-actions">
                    @if ($canManage)
                        <form method="POST" action="{{ route('tax-invoices.destroy', $taxInvoice) }}" data-confirm="Hapus Faktur Pajak {{ $taxInvoice->tax_invoice_no }}?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>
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

        <div class="invoice-scroll">
            <article class="invoice-sheet" aria-label="Faktur Pajak {{ $taxInvoice->tax_invoice_no }}">
                <header class="invoice-header">
                    <img
                        class="company-header"
                        src="{{ asset('images/invoice-header.jpg') }}"
                        alt="印尼三川包装有限公司 — PT.SANCHUAN PACKING INDONESIA"
                    >
                </header>

                <h1 class="invoice-title">FAKTUR PAJAK</h1>
                <p class="invoice-title-note">{{ $taxInvoice->typeLabel() }} &middot; {{ $taxInvoice->status === 'issued' ? 'Diterbitkan' : ucfirst($taxInvoice->status) }}</p>

                <section class="invoice-meta" aria-label="Data Faktur Pajak">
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
                            <span class="meta-label">NPWP</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $taxInvoice->customer_npwp ?: $pi->customer_npwp ?: '' }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">Tanggal</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $taxInvoice->tax_invoice_date->format('d/m/Y') }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">No. Faktur</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $taxInvoice->tax_invoice_no }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">No. PI</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $pi->pi_no }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">No. Invoice</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $taxInvoice->invoice?->invoice_no ?: '—' }}</span>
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
                        <tr>
                            <td class="cell-no">1</td>
                            <td class="cell-desc">{{ $taxInvoice->typeLabel() }} — PI {{ $pi->pi_no }} ({{ \App\Support\NumberInput::format($taxInvoice->dpp_amount, 2) }} DPP)</td>
                            <td class="cell-qty">1</td>
                            <td class="cell-unit">paket</td>
                            <td>
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($taxInvoice->dpp_amount) }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($taxInvoice->dpp_amount) }}</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                    <tbody>
                        <tr class="summary-row">
                            <td colspan="4" rowspan="3" class="terbilang-cell">
                                <p class="terbilang-label">Terbilang :</p>
                                <p class="terbilang-text">{{ \App\Support\Terbilang::toRupiah($taxInvoice->total_amount) }}</p>
                            </td>
                            <td class="summary-label-cell">DPP PPN</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($taxInvoice->dpp_amount) }}</span>
                                </div>
                            </td>
                        </tr>
                        <tr class="summary-row">
                            <td class="summary-label-cell">{{ $pi->ppnLabel() }}</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($taxInvoice->ppn_amount) }}</span>
                                </div>
                            </td>
                        </tr>
                        <tr class="summary-row">
                            <td class="summary-label-cell">TOTAL</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($taxInvoice->total_amount) }}</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                @if ($taxInvoice->notes)
                    <p class="invoice-notes"><strong>Catatan:</strong> {{ $taxInvoice->notes }}</p>
                @endif

                <footer class="invoice-footer">
                    <div class="bank-info"></div>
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
