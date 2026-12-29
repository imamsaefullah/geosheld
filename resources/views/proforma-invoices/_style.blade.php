<style>
    :root {
        --ink: #000000;
        --paper: #ffffff;
        --line: #000000;
    }

    * { box-sizing: border-box; }

    html, body { margin: 0; padding: 0; }

    body {
        background: #e2e8f0;
        color: var(--ink);
        font-family: "Times New Roman", Times, serif;
        -webkit-font-smoothing: antialiased;
    }

    .no-print { font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }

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

    .toolbar-left, .toolbar-actions {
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
        color: #6d28d9;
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

    .btn svg { width: 16px; height: 16px; flex: none; }

    .btn-ghost { border-color: #cbd5e1; background: #ffffff; color: #334155; }
    .btn-ghost:hover { border-color: #94a3b8; background: #f8fafc; }

    .btn-primary {
        border-color: #7c3aed;
        background: #7c3aed;
        color: #ffffff;
        box-shadow: 0 6px 16px rgba(124, 58, 237, 0.22);
    }
    .btn-primary:hover { border-color: #6d28d9; background: #6d28d9; }

    .btn-sky { border-color: #0284c7; background: #0284c7; color: #ffffff; }
    .btn-sky:hover { border-color: #0369a1; background: #0369a1; }

    .btn-danger { border-color: #fecdd3; background: #ffffff; color: #e11d48; }
    .btn-danger:hover { border-color: #fda4af; background: #fff1f2; }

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

    .no-print-panel {
        width: 210mm;
        max-width: calc(100% - 24px);
        margin: 18px auto 0;
        padding: 16px 18px;
        border: 1px solid #cbd5e1;
        border-radius: 16px;
        background: #ffffff;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
        font-size: 13px;
        color: #334155;
    }

    .panel-title {
        margin: 0 0 10px;
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
    }

    .panel-grid {
        display: grid;
        gap: 12px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    @media (max-width: 760px) {
        .no-print-panel { width: auto; margin: 14px 12px 0; }
        .panel-grid { grid-template-columns: 1fr; }
    }

    .doc-list { margin: 0; padding: 0; list-style: none; }
    .doc-list li {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 6px 10px;
        padding: 8px 0;
        border-top: 1px solid #e2e8f0;
    }
    .doc-list li:first-child { border-top: 0; }
    .doc-list a { color: #6d28d9; font-weight: 600; text-decoration: none; }
    .doc-list a:hover { text-decoration: underline; }
    .doc-meta { color: #64748b; font-size: 12px; }
    .doc-actions { display: flex; flex-wrap: wrap; gap: 6px; }
    .doc-actions .btn { min-height: 30px; padding: 5px 11px; font-size: 12px; }
    .doc-empty { margin: 0; color: #94a3b8; font-size: 12px; }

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

    .invoice-header { display: block; padding: 0; }
    .company-header { display: block; width: 100%; height: auto; margin: 0; }

    .invoice-title {
        margin: 20px 0 6px;
        text-align: center;
        font-size: 27px;
        font-weight: 700;
        line-height: 1.15;
        letter-spacing: 0.6px;
    }

    .invoice-title-note {
        margin: 0 0 16px;
        text-align: center;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.4px;
    }

    .invoice-meta {
        display: grid;
        grid-template-columns: 57% 43%;
        column-gap: 4mm;
        margin-bottom: 16px;
    }

    .meta-left, .meta-right { min-width: 0; }
    .meta-greeting { margin: 0 0 8px; font-weight: 700; }

    .meta-row {
        display: flex;
        align-items: flex-start;
        gap: 4px;
        margin-bottom: 9px;
        font-weight: 700;
        line-height: 1.55;
    }

    .meta-label { flex: none; }
    .meta-left .meta-label { width: 52px; }
    .meta-right .meta-label { width: 75px; }
    .meta-colon { flex: none; width: 8px; }
    .meta-value { min-width: 0; flex: 1; overflow-wrap: anywhere; }
    .meta-address { text-transform: uppercase; line-height: 1.8; }

    .invoice-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        font-size: 12.5px;
    }

    .invoice-table th, .invoice-table td {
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

    .invoice-table tbody td { height: 36px; line-height: 1.35; }
    .cell-no { text-align: center; font-weight: 700; }
    .cell-desc { text-align: left; overflow-wrap: anywhere; }
    .cell-qty { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .cell-unit { text-align: center; white-space: nowrap; }

    .money-cell {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 5px;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .money-cell span:first-child { flex: none; }
    .money-cell span:last-child { text-align: right; }

    .items-total-row td { height: 34px; }
    .items-total-label { text-align: right; font-weight: 700; padding-right: 10px !important; }
    .items-total-row .cell-qty { font-weight: 700; }
    .empty-items-cell { height: 38px !important; text-align: center; color: #475569; font-style: italic; }

    .invoice-table .terbilang-cell {
        height: auto;
        padding: 8px 10px 8px 1px;
        border: 0;
        text-align: left;
        vertical-align: top;
    }

    .terbilang-label { margin: 0 0 22px; font-weight: 700; line-height: 1.35; }
    .terbilang-text { margin: 0; padding: 0 8px 0 27px; font-weight: 700; line-height: 1.65; overflow-wrap: anywhere; }

    .invoice-table .summary-label-cell,
    .invoice-table .summary-value-cell {
        height: 38px;
        padding: 0 6px;
        border: 1px solid var(--line);
        vertical-align: middle;
        font-size: 13.5px;
        font-weight: 700;
    }

    .summary-label-cell { text-align: right; white-space: nowrap; }
    .summary-value-cell .money-cell { font-size: 13.5px; font-weight: 700; }

    .invoice-notes {
        margin: 12px 0 0;
        font-size: 12px;
        line-height: 1.5;
    }

    .invoice-footer {
        display: grid;
        grid-template-columns: 55% 45%;
        align-items: stretch;
        flex: 1 1 auto;
        margin-top: 9mm;
        padding: 0 2px;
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

    .bank-value { overflow-wrap: anywhere; }

    .signature-block {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        min-width: 0;
        padding: 0 8px 0 4px;
        text-align: left;
    }

    .signature-greeting { margin: 56px 0 0; font-weight: 700; font-size: 13px; }
    .signature-name { margin: 90px 0 0; padding-bottom: 1px; font-weight: 700; font-size: 13.5px; line-height: 1.2; }

    .confirm-dialog {
        width: calc(100% - 2rem);
        max-width: 380px;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 0;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.25);
        font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
    }

    .confirm-dialog::backdrop { background: rgba(15, 23, 42, 0.4); }
    .confirm-dialog-inner { padding: 22px; }
    .confirm-dialog h2 { margin: 0; text-align: center; font-size: 16px; color: #0f172a; }
    .confirm-dialog p { margin: 8px 0 0; text-align: center; font-size: 13px; color: #64748b; }
    .confirm-dialog-actions { display: flex; gap: 10px; margin-top: 22px; }
    .confirm-dialog-actions button { flex: 1; border-radius: 999px; padding: 10px 14px; font-size: 13px; font-weight: 600; cursor: pointer; }
    .confirm-cancel { border: 1px solid #cbd5e1; background: #ffffff; color: #334155; }
    .confirm-ok { border: 1px solid #e11d48; background: #e11d48; color: #ffffff; }

    @media print {
        @page { size: A4 portrait; margin: 0; }

        html, body { background: #ffffff !important; }
        .no-print { display: none !important; }

        .invoice-scroll { overflow: visible; padding: 0; }

        .invoice-sheet {
            width: 210mm;
            min-height: 296mm;
            margin: 0;
            padding: 9mm 18mm 17mm;
            box-shadow: none;
        }

        .invoice-table tr,
        .invoice-footer,
        .invoice-header {
            break-inside: avoid;
            page-break-inside: avoid;
        }
    }
</style>
