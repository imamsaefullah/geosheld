<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>PI Pelunasan {{ $proformaInvoice->pi_no }} — PT.Sanchuan Packing Indonesia</title>
        <meta name="robots" content="noindex,nofollow">

        @include('proforma-invoices._style')
    </head>
    <body>
        @php
            /** @var \App\Models\ProformaInvoice $pi */
            $pi = $proformaInvoice;
            $bank = $pi->bankAccount();
            $parentPi = $pi->parentPi;
            $canManage = auth()->user()->canAccessFeature('invoices.manage');
            $backUrl = $parentPi ? route('proforma-invoices.show', $parentPi) : route('invoices.index', ['tab' => 'pi']);
        @endphp

        <div class="invoice-toolbar no-print">
            <div class="toolbar-inner">
                <div class="toolbar-left">
                    <a class="btn btn-ghost" href="{{ $backUrl }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 12H5M11 18l-6-6 6-6" />
                        </svg>
                        {{ $parentPi ? 'Kembali ke PI Induk' : 'Daftar PI' }}
                    </a>
                    <span class="toolbar-title">PI Pelunasan <span>{{ $pi->pi_no }}</span></span>
                </div>
                <div class="toolbar-actions">
                    @if ($parentPi)
                        <a class="btn btn-ghost" href="{{ route('proforma-invoices.show', $parentPi) }}">Lihat PI Induk</a>
                    @endif
                    @if ($canManage)
                        <a class="btn btn-ghost" href="{{ route('proforma-invoices.edit', $pi) }}">Edit PI Pelunasan</a>
                        <form method="POST" action="{{ route('proforma-invoices.destroy', $pi) }}" data-confirm="Hapus PI Pelunasan {{ $pi->pi_no }}? Data barang di dalam PI juga akan dihapus." style="margin:0;">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-danger" type="submit" data-loading-text="Menghapus...">Hapus</button>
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

        @if (session('error'))
            <div class="invoice-flash no-print" style="border-color:#fecdd3;background:#fff1f2;color:#9f1239;" role="alert">
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <div class="invoice-scroll">
            <article class="invoice-sheet" aria-label="Proforma Invoice Pelunasan {{ $pi->pi_no }}">
                <header class="invoice-header">
                    <img
                        class="company-header"
                        src="{{ asset('images/invoice-header.jpg') }}"
                        alt="印尼三川包装有限公司 — PT.SANCHUAN PACKING INDONESIA"
                    >
                </header>

                <h1 class="invoice-title">PROFORMA INVOICE PELUNASAN</h1>
                <p class="invoice-title-note">
                    No. PI: {{ $pi->pi_no }} &middot; DP {{ $pi->dpPercentLabel() }} &middot; Pelunasan {{ $pi->settlementPercentLabel() }}@if ($parentPi) &middot; PI Induk {{ $parentPi->pi_no }}@endif
                </p>

                <section class="invoice-meta" aria-label="Data customer dan PI pelunasan">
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
                            <td colspan="4" rowspan="6" class="terbilang-cell">
                                <p class="terbilang-label">Terbilang Pelunasan :</p>
                                <p class="terbilang-text">{{ \App\Support\Terbilang::toRupiah($allocation['total_amount']) }}</p>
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
                            <td class="summary-label-cell">TOTAL PI</td>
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
                        <tr class="summary-row">
                            <td class="summary-label-cell">PELUNASAN</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($allocation['total_amount']) }}</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <p class="invoice-notes">
                    <strong>Rincian pelunasan ({{ $pi->settlementPercentLabel() }}):</strong>
                    DPP PPN Rp {{ \App\Support\NumberInput::rupiah($allocation['dpp_amount']) }} &middot;
                    {{ $pi->ppnLabel() }} Rp {{ \App\Support\NumberInput::rupiah($allocation['ppn_amount']) }} &middot;
                    Total Rp {{ \App\Support\NumberInput::rupiah($allocation['total_amount']) }}
                </p>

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
