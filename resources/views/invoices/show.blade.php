<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Invoice {{ $invoice->invoice_no }} — PT.Sanchuan Packing Indonesia</title>
        <meta name="robots" content="noindex,nofollow">

        <style>
            :root {
                --ink: #000000;
                --paper: #ffffff;
                --line: #000000;
            }

            * {
                box-sizing: border-box;
            }

            html,
            body {
                margin: 0;
                padding: 0;
            }

            body {
                background: #e2e8f0;
                color: var(--ink);
                font-family: "Times New Roman", Times, serif;
                -webkit-font-smoothing: antialiased;
            }

            .no-print {
                font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
            }

            .invoice-toolbar {
                position: sticky;
                top: 0;
                z-index: 20;
                border-bottom: 1px solid #cbd5e1;
                background: rgba(255, 255, 255, 0.96);
                backdrop-filter: blur(8px);
            }

            .toolbar-inner {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 10px 16px;
                width: 100%;
                max-width: 1120px;
                margin: 0 auto;
                padding: 12px 16px;
            }

            .toolbar-left,
            .toolbar-actions {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 8px;
            }

            .toolbar-title {
                min-width: 0;
                color: #334155;
                font-size: 13px;
                font-weight: 600;
                overflow-wrap: anywhere;
            }

            .toolbar-title span {
                color: #0369a1;
                font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
                font-size: 12px;
            }

            .btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 7px;
                min-height: 38px;
                border: 1px solid transparent;
                border-radius: 999px;
                padding: 8px 15px;
                font-family: inherit;
                font-size: 13px;
                font-weight: 600;
                line-height: 1.1;
                text-decoration: none;
                cursor: pointer;
                transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
            }

            .btn svg {
                width: 16px;
                height: 16px;
                flex: none;
            }

            .btn-ghost {
                border-color: #cbd5e1;
                background: #ffffff;
                color: #334155;
            }

            .btn-ghost:hover {
                border-color: #94a3b8;
                background: #f8fafc;
            }

            .btn-primary {
                border-color: #0284c7;
                background: #0284c7;
                color: #ffffff;
                box-shadow: 0 6px 16px rgba(2, 132, 199, 0.22);
            }

            .btn-primary:hover {
                border-color: #0369a1;
                background: #0369a1;
            }

            .invoice-flash {
                max-width: 210mm;
                margin: 16px auto 0;
                border: 1px solid #a7f3d0;
                border-radius: 14px;
                background: #ecfdf5;
                padding: 11px 15px;
                color: #065f46;
                font-size: 13px;
                font-weight: 500;
            }

            .invoice-flash span {
                display: block;
            }

            @media (max-width: 639px) {
                .invoice-flash {
                    margin: 12px 12px 0;
                }
            }

            .invoice-scroll {
                width: 100%;
                overflow-x: auto;
                padding: 24px 12px 44px;
                -webkit-overflow-scrolling: touch;
            }

            .invoice-sheet {
                display: flex;
                flex-direction: column;
                width: 210mm;
                min-height: 297mm;
                margin: 0 auto;
                padding: 9mm 18mm 17mm;
                background: var(--paper);
                box-shadow: 0 14px 38px rgba(15, 23, 42, 0.18);
                color: var(--ink);
                font-size: 12.5px;
                line-height: 1.35;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            /* Kop perusahaan: memakai gambar kop resmi (logo + nama + garis ganda) */
            .invoice-header {
                display: block;
                padding: 0;
            }

            .company-header {
                display: block;
                width: 100%;
                height: auto;
                margin: 0;
            }

            .invoice-title {
                margin: 20px 0;
                text-align: center;
                font-size: 27px;
                font-weight: 700;
                line-height: 1.15;
                letter-spacing: 0.6px;
            }

            /* Identitas customer & nomor invoice */
            .invoice-meta {
                display: grid;
                grid-template-columns: 57% 43%;
                column-gap: 4mm;
                margin-bottom: 16px;
            }

            .meta-left,
            .meta-right {
                min-width: 0;
            }

            .meta-greeting {
                margin: 0 0 8px;
                font-weight: 700;
            }

            .meta-row {
                display: flex;
                align-items: flex-start;
                gap: 4px;
                margin-bottom: 9px;
                font-weight: 700;
                line-height: 1.55;
            }

            .meta-label {
                flex: none;
            }

            .meta-left .meta-label {
                width: 52px;
            }

            .meta-right .meta-label {
                width: 75px;
            }

            .meta-colon {
                flex: none;
                width: 8px;
            }

            .meta-value {
                min-width: 0;
                flex: 1;
                overflow-wrap: anywhere;
            }

            .meta-address {
                text-transform: uppercase;
                line-height: 1.95;
            }

            .delivery-note {
                margin: 4px 0 9px;
                font-weight: 700;
            }

            .delivery-note span {
                display: inline-block;
                padding-bottom: 1px;
                border-bottom: 1px solid var(--line);
                line-height: 1.3;
            }

            /* Tabel barang */
            .invoice-table {
                width: 100%;
                border-collapse: collapse;
                table-layout: fixed;
                font-size: 12.5px;
            }

            .invoice-table th,
            .invoice-table td {
                border: 1px solid var(--line);
                padding: 5px 6px;
                vertical-align: middle;
            }

            .invoice-table thead th {
                height: 32px;
                text-align: center;
                font-weight: 700;
                letter-spacing: 0.1px;
            }

            .invoice-table tbody td {
                height: 36px;
                line-height: 1.35;
            }

            .cell-no {
                text-align: center;
                font-weight: 700;
            }

            .cell-desc {
                text-align: left;
                overflow-wrap: anywhere;
            }

            .cell-qty {
                text-align: right;
                font-variant-numeric: tabular-nums;
                white-space: nowrap;
            }

            .cell-unit {
                text-align: center;
                white-space: nowrap;
            }

            .money-cell {
                display: flex;
                align-items: baseline;
                justify-content: space-between;
                gap: 5px;
                font-variant-numeric: tabular-nums;
                white-space: nowrap;
            }

            .money-cell span:first-child {
                flex: none;
            }

            .money-cell span:last-child {
                text-align: right;
            }

            .items-total-row td {
                height: 34px;
            }

            .items-total-label {
                text-align: right;
                font-weight: 700;
                padding-right: 10px !important;
            }

            .items-total-row .cell-qty {
                font-weight: 700;
            }

            .empty-items-cell {
                height: 38px !important;
                text-align: center;
                color: #475569;
                font-style: italic;
            }

            /* Terbilang & ringkasan total: satu kesatuan dengan tabel barang.
               Terbilang memakai colspan=4 rowspan=4, sedangkan rincian total
               dipecah menjadi sel label dan sel nilai (1 per 1, tanpa colspan)
               sehingga garis tengah dan garis antarbaris tampil simetris. */
            .invoice-table .terbilang-cell {
                height: auto;
                padding: 8px 10px 8px 1px;
                border: 0;
                text-align: left;
                vertical-align: top;
            }

            .terbilang-label {
                margin: 0 0 22px;
                font-weight: 700;
                line-height: 1.35;
            }

            .terbilang-text {
                margin: 0;
                padding: 0 8px 0 27px;
                font-weight: 700;
                line-height: 1.65;
                overflow-wrap: anywhere;
            }

            .invoice-table .summary-label-cell,
            .invoice-table .summary-value-cell {
                height: 38px;
                padding: 0 6px;
                border: 1px solid var(--line);
                vertical-align: middle;
                font-size: 13.5px;
                font-weight: 700;
            }

            .summary-label-cell {
                text-align: right;
                white-space: nowrap;
            }

            .summary-value-cell .money-cell {
                font-size: 13.5px;
                font-weight: 700;
            }

            .invoice-subtitle {
                margin: -8px 0 14px;
                text-align: center;
                font-size: 13px;
                font-weight: 700;
                letter-spacing: 0.3px;
            }

            /* Konteks PI untuk Invoice DP / Pelunasan (bukan tabel total) */
            .pi-context {
                margin: 0 0 12px;
                border: 1px solid var(--line);
                padding: 6px 8px;
                font-size: 12px;
                line-height: 1.45;
            }

            .pi-context-title {
                margin: 0 0 3px;
                font-weight: 700;
            }

            .pi-context-grid {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 2px 10px;
                font-weight: 700;
            }

            .pi-context-note {
                margin: 4px 0 0;
            }

            .pi-context-items {
                margin: 4px 0 0;
                padding-left: 17px;
            }

            /* Pembayaran & tanda tangan */
            .invoice-footer {
                display: grid;
                grid-template-columns: 55% 45%;
                align-items: stretch;
                flex: 1 1 auto;
                margin-top: 9mm;
                padding: 0 2px;
            }

            .bank-info {
                padding-top: 0;
            }

            .bank-row {
                display: grid;
                grid-template-columns: 86px 14px minmax(0, 1fr);
                align-items: baseline;
                margin: 0 0 10px;
                font-size: 13.5px;
                font-weight: 700;
                line-height: 1.35;
            }

            .bank-value {
                overflow-wrap: anywhere;
            }

            .signature-block {
                display: flex;
                flex-direction: column;
                align-items: flex-start;
                min-width: 0;
                padding: 0 8px 0 4px;
                text-align: left;
            }

            .signature-greeting {
                /* Sejajar dengan baris BANK pada blok rekening di sebelah kiri. */
                margin: 56px 0 0;
                font-weight: 700;
                font-size: 13px;
            }

            .signature-name {
                margin: 90px 0 0;
                padding-bottom: 1px;
                font-weight: 700;
                font-size: 13.5px;
                line-height: 1.2;
            }

            @media print {
                @page {
                    size: A4 portrait;
                    margin: 0;
                }

                html,
                body {
                    background: #ffffff !important;
                }

                .no-print {
                    display: none !important;
                }

                .invoice-scroll {
                    overflow: visible;
                    padding: 0;
                }

                .invoice-sheet {
                    width: 210mm;
                    min-height: 296mm;
                    margin: 0;
                    padding: 9mm 18mm 17mm;
                    box-shadow: none;
                }

                .invoice-table tr,
                .summary-row,
                .invoice-footer,
                .invoice-header {
                    break-inside: avoid;
                    page-break-inside: avoid;
                }
            }
        </style>
    </head>
    <body>
        <div class="invoice-toolbar no-print">
            <div class="toolbar-inner">
                <div class="toolbar-left">
                    <a class="btn btn-ghost" href="{{ route('invoices.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 12H5M11 18l-6-6 6-6" />
                        </svg>
                        Kembali
                    </a>
                    <span class="toolbar-title">Invoice <span>{{ $invoice->invoice_no }}</span></span>
                </div>
                <div class="toolbar-actions">
                    @if ($invoice->proformaInvoice)
                        <a class="btn btn-ghost" href="{{ route('proforma-invoices.show', $invoice->proformaInvoice) }}">
                            Lihat PI
                        </a>
                    @endif
                    @foreach ($invoice->taxInvoices as $taxInvoice)
                        <a class="btn btn-ghost" href="{{ route('tax-invoices.show', $taxInvoice) }}">
                            FK {{ $taxInvoice->tax_invoice_no }}
                        </a>
                    @endforeach
                    @if (auth()->user()->canAccessFeature('invoices.manage'))
                        <a class="btn btn-ghost" href="{{ route('invoices.edit', $invoice) }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 20h9M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z" />
                            </svg>
                            Edit Invoice
                        </a>
                    @endif
                    @if (auth()->user()->canAccessFeature('payments.manage') && auth()->user()->canAccessFeature('payments.view') && ! $invoice->isPaid())
                        <a class="btn btn-ghost" href="{{ route('payments.create', ['invoice' => $invoice->id]) }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="6" width="20" height="12" rx="2" />
                                <circle cx="12" cy="12" r="2.5" />
                                <path d="M6 12h.01M18 12h.01" />
                            </svg>
                            Catat Pembayaran
                        </a>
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

        @php
            $invoicePaid = $invoice->paidAmount();
            $invoiceRemaining = $invoice->remainingAmount();
            $canViewPayments = auth()->user()->canAccessFeature('payments.view');
            $canManagePayments = auth()->user()->canAccessFeature('payments.manage');
        @endphp
        <div class="no-print" style="max-width:210mm;margin:16px auto 0;padding:0 12px;font-family:system-ui,-apple-system,'Segoe UI',Roboto,Arial,sans-serif;">
            <div style="border:1px solid #e2e8f0;border-radius:16px;background:#ffffff;padding:16px 18px;box-shadow:0 1px 2px rgba(15,23,42,0.05);">
                <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:12px;align-items:center;">
                    <div>
                        <p style="margin:0;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#64748b;">Pembayaran Invoice</p>
                        <p style="margin:4px 0 0;font-size:18px;font-weight:700;color:#0f172a;">{{ $invoice->paymentStatusLabel() }}@if ($invoice->paid_at) <span style="font-size:12px;font-weight:500;color:#64748b;">&middot; Lunas {{ $invoice->paid_at->format('d/m/Y') }}</span>@endif</p>
                        <p style="margin:4px 0 0;font-size:12px;color:#64748b;font-variant-numeric:tabular-nums;">
                            Total Rp {{ \App\Support\NumberInput::rupiah($invoice->total_amount) }}
                            &middot; Dibayar Rp {{ \App\Support\NumberInput::rupiah($invoicePaid) }}
                            &middot; Sisa Rp {{ \App\Support\NumberInput::rupiah($invoiceRemaining) }}
                        </p>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                        @if ($canViewPayments)
                            <a href="{{ route('payments.index', ['q' => $invoice->invoice_no]) }}" style="display:inline-flex;align-items:center;justify-content:center;min-height:34px;border:1px solid #cbd5e1;border-radius:999px;padding:7px 13px;font-size:12px;font-weight:600;color:#334155;text-decoration:none;background:#ffffff;">Lihat di Laporan</a>
                        @endif
                        @if ($canManagePayments && $canViewPayments && $invoiceRemaining > 0.004)
                            <a href="{{ route('payments.create', ['invoice' => $invoice->id]) }}" style="display:inline-flex;align-items:center;justify-content:center;min-height:34px;border:1px solid #059669;border-radius:999px;padding:7px 13px;font-size:12px;font-weight:600;color:#ffffff;text-decoration:none;background:#059669;">Catat Pembayaran</a>
                        @endif
                    </div>
                </div>
                @if ($invoice->paymentAllocations->isEmpty())
                    <p style="margin:10px 0 0;padding-top:10px;border-top:1px solid #f1f5f9;font-size:12px;color:#64748b;">Belum ada pembayaran yang dialokasikan ke invoice ini.</p>
                @else
                    <ul style="list-style:none;margin:12px 0 0;padding:10px 0 0;border-top:1px solid #f1f5f9;display:grid;gap:6px;">
                        @foreach ($invoice->paymentAllocations as $allocation)
                            <li style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;font-size:12px;color:#334155;">
                                <span>
                                    @if ($canViewPayments && $allocation->payment)
                                        <a href="{{ route('payments.show', $allocation->payment) }}" style="color:#0f766e;font-weight:600;text-decoration:none;">{{ $allocation->payment->payment_no }}</a>
                                    @else
                                        <span style="font-weight:600;">{{ $allocation->payment?->payment_no ?? 'Pembayaran' }}</span>
                                    @endif
                                    &middot; {{ $allocation->payment?->payment_date?->format('d/m/Y') }}
                                    &middot; {{ $allocation->payment?->bankLabel() }}
                                    @if ($allocation->payment?->reference_no)
                                        &middot; Ref {{ $allocation->payment->reference_no }}
                                    @endif
                                </span>
                                <span style="font-weight:600;font-variant-numeric:tabular-nums;">Rp {{ \App\Support\NumberInput::rupiah($allocation->amount) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        <div class="invoice-scroll">
            <article class="invoice-sheet" aria-label="Invoice {{ $invoice->invoice_no }}">
                {{-- Kop perusahaan --}}
                <header class="invoice-header">
                    <img
                        class="company-header"
                        src="{{ asset('images/invoice-header.jpg') }}"
                        alt="印尼三川包装有限公司 — PT.SANCHUAN PACKING INDONESIA"
                    >
                </header>

                <h1 class="invoice-title">INVOICE</h1>
                @if ($invoice->invoice_type !== \App\Models\Invoice::TYPE_FULL)
                    <p class="invoice-subtitle">
                        {{ strtoupper($invoice->typeLabel()) }}@if ($invoice->proformaInvoice) &middot; PI {{ $invoice->proformaInvoice->pi_no }}@endif
                    </p>
                @endif

                {{-- Customer & referensi invoice --}}
                <section class="invoice-meta" aria-label="Data customer dan invoice">
                    <div class="meta-left">
                        <p class="meta-greeting">Kepada YTH,</p>
                        <div class="meta-row">
                            <span class="meta-label">Nama</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $invoice->customer_name }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">Alamat</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value meta-address">{!! nl2br(e($invoice->customer_address ?: '-')) !!}</span>
                        </div>
                    </div>

                    <div class="meta-right">
                        <div class="meta-row">
                            <span class="meta-label">Tanggal</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $invoice->invoice_date->format('d/m/Y') }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">NPWP</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $invoice->customer_npwp ?: '' }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">No. Invoice</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $invoice->invoice_no }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">No. PO</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $invoice->po_no ?: '' }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">No. PI</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $invoice->pi_no ?: '' }}</span>
                        </div>
                        @if ($invoice->invoice_type !== \App\Models\Invoice::TYPE_FULL)
                            <div class="meta-row">
                                <span class="meta-label">Jenis</span>
                                <span class="meta-colon">:</span>
                                <span class="meta-value">{{ $invoice->typeLabel() }}</span>
                            </div>
                        @endif
                        <div class="meta-row">
                            <span class="meta-label">Status</span>
                            <span class="meta-colon">:</span>
                            <span class="meta-value">{{ $invoice->paymentStatusLabel() }}@if ($invoice->paid_at) ({{ $invoice->paid_at->format('d/m/Y') }})@endif</span>
                        </div>
                    </div>
                </section>

                <div class="delivery-note">
                    <span>No surat Jalan : {{ $invoice->delivery_note_no ?: '' }}</span>
                </div>

                @if ($invoice->proformaInvoice)
                    @php
                        $piContext = $invoice->proformaInvoice;
                        $piBank = $piContext->bankAccount();
                    @endphp
                    <div class="pi-context">
                        <p class="pi-context-title">
                            Konteks PI {{ $piContext->pi_no }} &middot;
                            Total PI Rp {{ \App\Support\NumberInput::rupiah($piContext->total_amount) }} &middot;
                            DP {{ $piContext->dpPercentLabel() }} Rp {{ \App\Support\NumberInput::rupiah($piContext->dp_amount) }}
                        </p>
                        <div class="pi-context-grid">
                            <span>DPP PPN PI: Rp {{ \App\Support\NumberInput::rupiah($piContext->dpp_amount) }}</span>
                            <span>{{ $piContext->ppnLabel() }}: Rp {{ \App\Support\NumberInput::rupiah($piContext->ppn_amount) }}</span>
                            <span>Sisa Pelunasan {{ $piContext->settlementPercentLabel() }}: Rp {{ \App\Support\NumberInput::rupiah($piContext->settlement_amount) }}</span>
                        </div>
                        @if ($invoice->invoice_type === \App\Models\Invoice::TYPE_DP)
                            <p class="pi-context-note">
                                Invoice ini menagihkan uang muka (DP {{ $piContext->dpPercentLabel() }}) sebesar
                                Rp {{ \App\Support\NumberInput::rupiah($invoice->total_amount) }} dari total PI.
                                Sisa pelunasan Rp {{ \App\Support\NumberInput::rupiah($piContext->settlement_amount) }}
                                ditagihkan pada Invoice Pelunasan.
                            </p>
                        @elseif ($invoice->invoice_type === \App\Models\Invoice::TYPE_SETTLEMENT)
                            <p class="pi-context-note">
                                Invoice pelunasan ini menagihkan sisa {{ $piContext->settlementPercentLabel() }} sebesar
                                Rp {{ \App\Support\NumberInput::rupiah($invoice->total_amount) }},
                                setelah DP {{ $piContext->dpPercentLabel() }} sebesar Rp {{ \App\Support\NumberInput::rupiah($piContext->dp_amount) }}
                                dibayarkan dari total PI Rp {{ \App\Support\NumberInput::rupiah($piContext->total_amount) }}.
                            </p>
                        @endif
                        @if ($piContext->items->isNotEmpty())
                            <ul class="pi-context-items">
                                @foreach ($piContext->items as $piItem)
                                    <li>
                                        {{ $piItem->description }} &mdash;
                                        {{ \App\Support\NumberInput::format($piItem->quantity, 3) }} {{ $piItem->unit }}
                                        &times; Rp {{ \App\Support\NumberInput::rupiah($piItem->unit_price) }}
                                        = Rp {{ \App\Support\NumberInput::rupiah($piItem->line_total) }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($invoice->taxInvoices->isNotEmpty())
                            <p class="pi-context-note">
                                Faktur Pajak:
                                @foreach ($invoice->taxInvoices as $taxInvoice)
                                    {{ $taxInvoice->tax_invoice_no }} ({{ $taxInvoice->typeLabel() }}, {{ $taxInvoice->tax_invoice_date->format('d/m/Y') }})@if (! $loop->last); @endif
                                @endforeach
                            </p>
                        @endif
                        <p class="pi-context-note">
                            Pembayaran ke rekening {{ $piBank['bank'] }} {{ $piBank['account_no'] }} A/N {{ $piBank['account_name'] }}.
                        </p>
                    </div>
                @endif

                {{-- Tabel barang --}}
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
                        @forelse ($invoice->items as $item)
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
                                <td colspan="6" class="empty-items-cell">Belum ada barang pada invoice ini.</td>
                            </tr>
                        @endforelse
                        <tr class="items-total-row">
                            <td></td>
                            <td class="items-total-label">TOTAL</td>
                            <td class="cell-qty">{{ \App\Support\NumberInput::format($invoice->totalQuantity(), 3) }}</td>
                            <td class="cell-unit">{{ $invoice->summaryUnit() }}</td>
                            <td></td>
                            <td></td>
                        </tr>
                    </tbody>
                    <tbody>
                        {{-- Terbilang di kiri; rincian total di kanan memakai sel 1 per 1 tanpa colspan --}}
                        <tr class="summary-row">
                            <td colspan="4" rowspan="4" class="terbilang-cell">
                                <p class="terbilang-label">Terbilang :</p>
                                <p class="terbilang-text">{{ \App\Support\Terbilang::toRupiah($invoice->total_amount) }}</p>
                            </td>
                            <td class="summary-label-cell">SUB TOTAL</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($invoice->subtotal) }}</span>
                                </div>
                            </td>
                        </tr>
                        <tr class="summary-row">
                            <td class="summary-label-cell">DPP PPN</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($invoice->dpp_amount) }}</span>
                                </div>
                            </td>
                        </tr>
                        <tr class="summary-row">
                            <td class="summary-label-cell">{{ $invoice->ppnLabel() }}</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($invoice->ppn_amount) }}</span>
                                </div>
                            </td>
                        </tr>
                        <tr class="summary-row">
                            <td class="summary-label-cell">TOTAL</td>
                            <td class="summary-value-cell">
                                <div class="money-cell">
                                    <span>Rp</span>
                                    <span>{{ \App\Support\NumberInput::rupiah($invoice->total_amount) }}</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                {{-- Pembayaran & tanda tangan --}}
                @php($bank = $invoice->bankAccount())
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
                        <p class="signature-name">{{ $invoice->signer_name ?: 'CHEN DAXI' }}</p>
                    </div>
                </footer>
            </article>
        </div>

        <script>
            (function () {
                const printButton = document.getElementById('print-invoice-button');

                if (printButton) {
                    printButton.addEventListener('click', function () {
                        window.print();
                    });
                }
            })();
        </script>
    </body>
</html>
