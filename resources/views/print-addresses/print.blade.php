<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Cetak Alamat A4 — PT. Sanchuan Packing Indonesia</title>
        <meta name="robots" content="noindex,nofollow">

        <style>
            @page {
                size: A4 portrait;
                margin: 8mm;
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
                font-family: Arial, Helvetica, sans-serif;
                color: #0f172a;
                background: #e2e8f0;
            }

            .toolbar {
                position: sticky;
                top: 0;
                z-index: 10;
                border-bottom: 1px solid #e2e8f0;
                background: #ffffff;
                padding: 12px 20px;
            }

            .toolbar-inner {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                max-width: 900px;
                margin: 0 auto;
            }

            .toolbar-left,
            .toolbar-actions {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 10px;
            }

            .toolbar-title {
                font-size: 14px;
                font-weight: 700;
                color: #0f172a;
            }

            .toolbar-title span {
                font-weight: 500;
                color: #64748b;
            }

            .toolbar-title .toolbar-sender {
                color: #0284c7;
            }

            .btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 7px;
                border: 1px solid #cbd5e1;
                border-radius: 999px;
                padding: 8px 16px;
                font-size: 13px;
                font-weight: 600;
                text-decoration: none;
                cursor: pointer;
                transition: background-color 0.15s ease, border-color 0.15s ease;
            }

            .btn-ghost {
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
            }

            .btn-primary:hover {
                border-color: #0369a1;
                background: #0369a1;
            }

            .sheet {
                display: flex;
                flex-direction: column;
                width: 210mm;
                height: 297mm;
                margin: 18px auto;
                padding: 8mm;
                overflow: hidden;
                background: #ffffff;
                box-shadow: 0 10px 30px rgba(15, 23, 42, 0.12);
                page-break-after: always;
                break-after: page;
            }

            .sheet:last-child {
                page-break-after: auto;
                break-after: auto;
            }

            .labels {
                display: grid;
                flex: 1 1 auto;
                min-height: 0;
                grid-template-columns: repeat(var(--cols), minmax(0, 1fr));
                grid-template-rows: repeat(var(--rows), minmax(0, 1fr));
                gap: 3mm;
            }

            .label {
                display: flex;
                flex-direction: column;
                min-height: 0;
                overflow: hidden;
                padding: 2.6mm 3.2mm;
                border: 0.25mm dashed #94a3b8;
                border-radius: 1.5mm;
                break-inside: avoid;
            }

            .label-caption {
                margin-bottom: 1mm;
                font-size: 5.4pt;
                font-weight: 700;
                line-height: 1;
                letter-spacing: 0.09em;
                text-transform: uppercase;
                color: #94a3b8;
            }

            .label-sender {
                flex: 0 0 auto;
                text-align: left;
            }

            .sender-company {
                font-size: 7.4pt;
                font-weight: 700;
                line-height: 1.25;
                overflow-wrap: anywhere;
            }

            .sender-address {
                margin-top: 0.6mm;
                font-size: 6.4pt;
                line-height: 1.3;
                color: #334155;
                overflow-wrap: anywhere;
            }

            .sender-name {
                margin-top: 0.6mm;
                font-size: 6.8pt;
                font-weight: 700;
                line-height: 1.25;
                overflow-wrap: anywhere;
            }

            .label-divider {
                flex: 0 0 auto;
                margin: 1.6mm 0;
                border-top: 0.2mm dashed #cbd5e1;
            }

            .label-recipient {
                display: flex;
                flex: 1 1 auto;
                flex-direction: column;
                justify-content: center;
                min-height: 0;
                text-align: left;
            }

            .recipient-company {
                font-size: 9.2pt;
                font-weight: 700;
                line-height: 1.25;
                overflow-wrap: anywhere;
            }

            .recipient-address {
                margin-top: 0.9mm;
                font-size: 7.8pt;
                line-height: 1.35;
                color: #1e293b;
                overflow-wrap: anywhere;
            }

            .recipient-contact {
                margin-top: 1.2mm;
                font-size: 8pt;
                font-weight: 700;
                line-height: 1.3;
                color: #0f172a;
                overflow-wrap: anywhere;
            }

            .layout-3x4 .label {
                padding: 2.4mm 2.8mm;
            }

            .layout-3x4 .sender-company {
                font-size: 6.8pt;
            }

            .layout-3x4 .sender-address {
                font-size: 5.9pt;
            }

            .layout-3x4 .sender-name {
                font-size: 6.2pt;
            }

            .layout-3x4 .recipient-company {
                font-size: 8.4pt;
            }

            .layout-3x4 .recipient-address {
                font-size: 7.2pt;
            }

            .layout-3x4 .recipient-contact {
                font-size: 7.4pt;
            }

            .empty-state {
                max-width: 560px;
                margin: 48px auto;
                padding: 32px;
                border: 1px solid #e2e8f0;
                border-radius: 16px;
                background: #ffffff;
                text-align: center;
                color: #475569;
                font-size: 14px;
            }

            @media print {
                body {
                    background: #ffffff;
                }

                .no-print {
                    display: none !important;
                }

                .sheet {
                    width: 194mm;
                    height: 281mm;
                    margin: 0;
                    padding: 0;
                    box-shadow: none;
                }
            }
        </style>
    </head>
    <body>
        <div class="toolbar no-print">
            <div class="toolbar-inner">
                <div class="toolbar-left">
                    <a class="btn btn-ghost" href="{{ route('print-addresses.index') }}">&larr; Kembali</a>
                    <span class="toolbar-title">
                        Cetak Alamat
                        <span>&middot; {{ number_format($addresses->count(), 0, ',', '.') }} alamat &middot; {{ number_format($pages->count(), 0, ',', '.') }} halaman A4</span>
                        @if ($sender)
                            <span class="toolbar-sender">&middot; Pengirim: {{ $sender->company_name }}{{ $sender->attention ? ' ('.$sender->attention.')' : '' }}</span>
                        @endif
                    </span>
                </div>
                <div class="toolbar-actions">
                    <button type="button" class="btn btn-primary" id="print-button">Cetak Sekarang</button>
                </div>
            </div>
        </div>

        @if ($pages->isEmpty())
            <div class="empty-state no-print">
                Tidak ada alamat yang dipilih untuk dicetak.
            </div>
        @else
            @foreach ($pages as $pageIndex => $page)
                <section class="sheet" aria-label="Halaman {{ $pageIndex + 1 }}">
                    <div class="labels layout-{{ $layoutKey }}" style="--cols: {{ $layout['columns'] }}; --rows: {{ $layout['rows'] }};">
                        @foreach ($page as $address)
                            <div class="label">
                                @if ($sender)
                                    <div class="label-sender">
                                        <div class="label-caption">Pengirim</div>
                                        <div class="sender-company">{{ $sender->company_name }}</div>
                                        <div class="sender-address">{{ $sender->address }}</div>
                                        @if ($sender->attention)
                                            <div class="sender-name">{{ $sender->attention }}</div>
                                        @endif
                                    </div>
                                    <div class="label-divider"></div>
                                @endif
                                <div class="label-recipient">
                                    <div class="label-caption">Penerima</div>
                                    <div class="recipient-company">{{ $address->company_name }}</div>
                                    @if ($address->address !== '')
                                        <div class="recipient-address">{{ $address->address }}</div>
                                    @endif
                                    @if ($address->recipient)
                                        <div class="recipient-contact">{{ $address->recipient }}</div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        @endif

        <script>
            (function () {
                const printButton = document.getElementById('print-button');

                if (printButton) {
                    printButton.addEventListener('click', function () {
                        window.print();
                    });
                }
            })();
        </script>
    </body>
</html>
